export async function request(path, options = {}) {
  const headers = { Accept: 'application/json', ...options.headers }
  if (options.body) headers['Content-Type'] = 'application/json'
  if (options.method && options.method !== 'GET') {
    const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='))
    if (cookie) headers['X-XSRF-TOKEN'] = decodeURIComponent(cookie.slice('XSRF-TOKEN='.length))
  }

  let response
  try {
    response = await fetch(path, { cache: 'no-store', ...options, headers, credentials: 'include' })
  } catch (error) {
    if (error.name === 'AbortError') throw error
    throw new Error('No se pudo conectar con el servidor. Comprueba Laravel y Vite.')
  }
  const data = response.status === 204 ? null : await response.json().catch(() => null)
  if (!response.ok) {
    const messages = {
      401: 'La sesión terminó. Inicia sesión de nuevo.',
      403: 'No tienes permiso para realizar esta acción.',
      419: 'La sesión expiró. Inicia sesión de nuevo.',
      422: 'Revisa los campos del formulario.',
    }
    const error = new Error(messages[response.status] || data?.message || 'No se pudo completar la petición.')
    error.status = response.status
    error.errors = data?.errors || {}
    throw error
  }
  if (response.status !== 204 && data === null) throw new Error('El servidor no devolvió JSON válido.')
  return data
}

export async function login(email, password) {
  await request('/sanctum/csrf-cookie')
  return request('/api/login', { method: 'POST', body: JSON.stringify({ email, password }) })
}
