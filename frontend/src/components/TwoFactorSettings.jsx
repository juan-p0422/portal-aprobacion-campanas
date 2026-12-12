import { useState } from 'react'
import { request } from '../api'

export default function TwoFactorSettings({ user, onUser, busy, setBusy }) {
  const [open, setOpen] = useState(false)
  const [unlocked, setUnlocked] = useState(false)
  const [password, setPassword] = useState('')
  const [code, setCode] = useState('')
  const [svg, setSvg] = useState('')
  const [codes, setCodes] = useState([])
  const [message, setMessage] = useState('')

  function hide() {
    setOpen(false)
    setUnlocked(false)
    setPassword('')
    setCode('')
    setSvg('')
    setCodes([])
    setMessage('')
  }

  async function perform(action) {
    if (busy) return
    setBusy(true)
    setMessage('')
    try {
      await action()
    } catch (failure) {
      setSvg('')
      setCodes([])
      if (failure.status === 423) setUnlocked(false)
      if ([401, 419].includes(failure.status)) onUser(null)
      setMessage(failure.status === 422 ? 'La contraseña o el código no son válidos.' : failure.message)
    } finally {
      setPassword('')
      setCode('')
      setBusy(false)
    }
  }

  function confirmPassword(event) {
    event.preventDefault()
    perform(async () => {
      await request('/api/confirm-password', { method: 'POST', body: JSON.stringify({ password }) })
      setUnlocked(true)
    })
  }

  function update(path, method, body) {
    perform(async () => {
      const updated = await request(path, { method, body: body ? JSON.stringify(body) : undefined })
      setSvg('')
      setCodes([])
      onUser(updated)
      setMessage('Configuración actualizada.')
    })
  }

  return (
    <section className="security-panel">
      <h3>Seguridad de la agencia</h3>
      <p>Segundo factor: {user.two_factor_enabled ? 'activo' : user.two_factor_setup_pending ? 'pendiente de confirmar' : 'inactivo'}.</p>
      {user.two_factor_enabled && !user.two_factor_verified ? (
        <p role="alert">Cierra sesión y vuelve a entrar para verificar el segundo factor.</p>
      ) : (
        <>
          <button className="secondary" disabled={busy} onClick={() => open ? hide() : setOpen(true)}>
            {open ? 'Cerrar y ocultar información' : 'Configurar segundo factor'}
          </button>
          {open && <>
            <p>Usa una app autenticadora. No compartas el QR ni los códigos y evita capturas de esta pantalla.</p>
            {message && <p role="status">{message}</p>}
            {!unlocked ? (
              <form onSubmit={confirmPassword}>
                <fieldset disabled={busy}>
                  <label>Confirma tu contraseña
                    <input type="password" autoComplete="current-password" required value={password}
                      onChange={(event) => setPassword(event.target.value)} />
                  </label>
                  <button>Continuar</button>
                </fieldset>
              </form>
            ) : (
              <fieldset disabled={busy}>
                {!user.two_factor_enabled && !user.two_factor_setup_pending &&
                  <button onClick={() => update('/api/two-factor', 'POST')}>Activar segundo factor</button>}
                {user.two_factor_setup_pending && <>
                  <button onClick={() => perform(async () => setSvg((await request('/api/two-factor/qr-code')).svg))}>Mostrar QR privado</button>
                  {svg && <>
                    <img className="two-factor-qr" src={`data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`} alt="QR privado para configurar tu autenticador" />
                    <button className="secondary" onClick={() => setSvg('')}>Ocultar QR</button>
                  </>}
                  <form onSubmit={(event) => { event.preventDefault(); update('/api/two-factor/confirm', 'POST', { code }) }}>
                    <label>Código de la app para confirmar la activación
                      <input type="password" inputMode="numeric" autoComplete="off" required pattern="[0-9]{6}"
                        value={code} onChange={(event) => setCode(event.target.value)} />
                    </label>
                    <button>Confirmar activación</button>
                  </form>
                </>}
                {user.two_factor_enabled && <>
                  <p>Guarda los códigos de recuperación en un lugar privado. Cada uno sirve una sola vez.</p>
                  <button onClick={() => perform(async () => setCodes(await request('/api/two-factor/recovery-codes')))}>Mostrar códigos de recuperación</button>
                  <button className="secondary" onClick={() => perform(async () => setCodes(await request('/api/two-factor/recovery-codes', { method: 'POST' })))}>Reemplazar códigos (invalida los anteriores)</button>
                  {codes.length > 0 && <>
                    <ul className="recovery-codes">{codes.map((item, index) => <li key={index}><code>{item}</code></li>)}</ul>
                    <button className="secondary" onClick={() => setCodes([])}>Ocultar códigos</button>
                  </>}
                </>}
                {(user.two_factor_enabled || user.two_factor_setup_pending) &&
                  <button className="secondary" onClick={() => update('/api/two-factor', 'DELETE')}>
                    {user.two_factor_enabled ? 'Desactivar segundo factor' : 'Cancelar activación'}
                  </button>}
              </fieldset>
            )}
          </>}
        </>
      )}
      {busy && <p role="status">Procesando…</p>}
    </section>
  )
}
