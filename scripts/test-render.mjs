import assert from 'node:assert/strict'
import { execFileSync } from 'node:child_process'

const port = Number(process.env.APP_PORT || 18082)
assert.ok(Number.isInteger(port) && port > 0 && port < 65536, 'APP_PORT inválido')
const base = `http://127.0.0.1:${port}`
const password = process.env.SMOKE_PASSWORD
assert.ok(password && password.length >= 32, 'Falta SMOKE_PASSWORD en el entorno privado de pruebas')

// Antes de escribir, vincula el puerto HTTP al contenedor y confirma la base real de ese servicio.
const compose = ['compose', '-f', 'compose.render-test.yaml', '--env-file', '.env.render-test']
const published = execFileSync('docker', [...compose, 'port', 'app', '10000'], { encoding: 'utf8' }).trim()
assert.equal(published, `127.0.0.1:${port}`, 'El puerto debe pertenecer al ensayo aislado')
const guard = `require 'vendor/autoload.php'; $app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
try {
  $db = Illuminate\\Support\\Facades\\DB::connection();
  $actual = $db->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS account');
  $safe = $db->getDriverName() === 'mysql' && config('database.connections.mysql.host') === 'database'
    && $actual->db === 'portal_campanas_render_testing' && str_starts_with($actual->account, 'render_test_app@');
  if (!$safe) { exit(1); }
  echo 'render-test';
} catch (Throwable $error) { exit(1); }`
const checked = execFileSync('docker', [...compose, 'exec', '-T', 'app', 'php', '-r', guard], { encoding: 'utf8' })
assert.equal(checked, 'render-test', 'Solo se permite la base exclusiva de pruebas')

function client() {
  const cookies = new Map()
  return async function request(path, { method = 'GET', body, accept = 'application/json', csrf = true } = {}) {
    const headers = { Accept: accept, Origin: base, Referer: `${base}/campanas` }
    if (cookies.size) headers.Cookie = [...cookies].map(([key, value]) => `${key}=${value}`).join('; ')
    if (body) headers['Content-Type'] = 'application/json'
    if (csrf && method !== 'GET' && cookies.has('XSRF-TOKEN')) {
      headers['X-XSRF-TOKEN'] = decodeURIComponent(cookies.get('XSRF-TOKEN'))
    }
    const response = await fetch(base + path, { method, headers, body: body ? JSON.stringify(body) : undefined })
    for (const header of response.headers.getSetCookie()) {
      const pair = header.split(';')[0]
      const separator = pair.indexOf('=')
      cookies.set(pair.slice(0, separator), pair.slice(separator + 1))
    }
    const text = await response.text()
    let data = null
    try { data = JSON.parse(text) } catch { /* Las rutas React y los errores HTML no son JSON. */ }
    return { status: response.status, data, text }
  }
}

async function login(request, email) {
  assert.equal((await request('/sanctum/csrf-cookie')).status, 204, 'Cookie CSRF')
  const result = await request('/api/login', { method: 'POST', body: { email, password } })
  assert.equal(result.status, 200, 'Login del fixture')
  assert.ok(result.data?.id, 'El login devuelve usuario autenticado')
}

const anonymous = client()
assert.equal((await anonymous('/up')).status, 200, 'Salud del proceso')
assert.equal((await anonymous('/api/health')).data?.database, 'connected', 'Conexión real a DB')
for (const path of ['/', '/campanas', '/campanas/pendientes']) {
  const page = await anonymous(path, { accept: 'text/html' })
  assert.equal(page.status, 200, 'Recarga directa de la SPA')
  assert.ok(page.text.includes('<div id="root"></div>'), 'HTML de React')
  const asset = page.text.match(/src="(\/assets\/[^"]+\.js)"/)?.[1]
  assert.ok(asset, 'Bundle compilado')
  assert.equal((await anonymous(asset)).status, 200, 'Bundle accesible desde ruta profunda')
}
assert.equal((await anonymous('/api/no-existe', { accept: 'text/html' })).status, 404, 'API no cae en SPA')
assert.equal((await anonymous('/assets/no-existe.js', { accept: 'text/html' })).status, 404, 'Asset ausente sigue siendo 404')
assert.ok([403, 404].includes((await anonymous('/.env', { accept: 'text/html' })).status), 'Entorno no accesible')
assert.equal((await anonymous('/api/campaigns')).status, 401, 'Invitado bloqueado')
assert.equal((await anonymous('/api/login', { method: 'POST', body: { email: 'agency@render.example.test', password }, csrf: false })).status, 419, 'CSRF requerido')

const agency = client()
const aurora = client()
const nube = client()
await login(agency, 'agency@render.example.test')
await login(aurora, 'aurora@render.example.test')
await login(nube, 'nube@render.example.test')
const clients = (await agency('/api/clients')).data
const auroraId = clients.find(item => item.name === 'Cliente Render Aurora')?.id
assert.ok(auroraId, 'Cliente ficticio disponible')
let result = await agency('/api/campaigns', { method: 'POST', body: {
  title: `Ensayo Render ${Date.now()}`, description: 'Contenido ficticio', client_id: auroraId,
} })
assert.equal(result.status, 201, 'Alta')
const path = `/api/campaigns/${result.data.id}`
assert.equal(result.data.status, 'draft', 'Borrador inicial')
assert.equal((await aurora(path)).status, 403, 'Cliente no consulta borrador')
result = await agency(`${path}/submit`, { method: 'POST' })
assert.equal(result.data?.status, 'in_review', 'Envío')
const filtered = await aurora('/api/campaigns?status=in_review')
assert.ok(filtered.data?.data.some(item => item.id === result.data.id), 'Listado filtrado del Cliente')
assert.equal((await nube(path)).status, 403, 'Cliente ajeno bloqueado en detalle')
assert.equal((await nube(`${path}/approve`, { method: 'POST' })).status, 403, 'Cliente ajeno no aprueba')
assert.equal((await aurora(`${path}/request-changes`, { method: 'POST', body: { comment: ' ' } })).status, 422, 'Comentario obligatorio')
assert.equal((await aurora(`${path}/request-changes`, { method: 'POST', body: { comment: 'Ajustar el titular ficticio.' } })).data?.status, 'changes_requested', 'Solicitud de cambios')
assert.equal((await agency(path, { method: 'PATCH', body: { description: 'Contenido ficticio corregido' } })).status, 200, 'Edición')
assert.equal((await agency(`${path}/submit`, { method: 'POST' })).data?.status, 'in_review', 'Reenvío')
result = await aurora(`${path}/approve`, { method: 'POST' })
assert.equal(result.data?.status, 'approved', 'Aprobación')
assert.equal(result.data.histories.length, 6, 'Historial completo')
assert.equal((await aurora(`${path}/approve`, { method: 'POST' })).status, 409, 'Aprobación repetida rechazada')
assert.equal((await agency(path, { method: 'PATCH', body: { title: 'Cambio cerrado' } })).status, 409, 'Aprobada no editable')
result = await aurora(path)
assert.equal(result.data.histories.filter(item => item.action === 'approved').length, 1, 'Aprobación única')
assert.equal((await agency('/api/logout', { method: 'POST' })).status, 204, 'Logout')
assert.equal((await agency('/api/user')).status, 401, 'Sesión cerrada')
console.log('OK: salud, DB, recargas SPA, assets, CSRF, sesiones, permisos y flujo completo con aprobación única.')
