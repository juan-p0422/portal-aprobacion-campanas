import { useEffect, useState } from 'react'
import { login, request } from '../api'
import CampaignList from './CampaignList'
import TwoFactorChallenge from './TwoFactorChallenge'
import TwoFactorSettings from './TwoFactorSettings'

export default function AuthPortal() {
  const [session, setSession] = useState({ user: null, message: '' })
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [challenge, setChallenge] = useState(false)
  const user = session.user
  const onAuthenticated = (authenticated) => {
    setChallenge(false)
    setSession({ user: authenticated, message: '' })
  }

  useEffect(() => {
    const controller = new AbortController()
    request('/api/user', { signal: controller.signal })
      .then((authenticated) => setSession({ user: authenticated, message: '' }))
      .catch((failure) => {
        if (!controller.signal.aborted && failure.status !== 401) {
          setSession({ user: null, message: failure.message })
        }
      })
      .finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [])

  async function signIn(event) {
    event.preventDefault()
    if (loading) return
    setLoading(true)
    setSession({ user: null, message: '' })
    try {
      const result = await login(email, password)
      if (result.two_factor) setChallenge(true)
      else onAuthenticated(result)
    } catch (failure) {
      setSession({ user: null, message: failure.status === 422 ? 'Correo o contraseña incorrectos.' : failure.message })
    } finally {
      setPassword('')
      setLoading(false)
    }
  }

  async function signOut() {
    if (loading || busy) return
    setLoading(true)
    try {
      await request('/api/logout', { method: 'POST' })
      setSession({ user: null, message: '' })
    } catch (failure) {
      setSession({ user: [401, 419].includes(failure.status) ? null : user, message: failure.message })
    } finally {
      setLoading(false)
    }
  }

  return (
    <section className={user ? 'portal' : 'portal auth-card'} aria-busy={loading}>
      <h2>{user ? 'Tu espacio de trabajo' : 'Iniciar sesión'}</h2>
      {!user && <p className="intro">Accede para preparar, revisar y aprobar tus campañas.</p>}
      {session.message && <p role="alert">{session.message}</p>}
      {loading && <p role="status">Consultando sesión…</p>}
      {user ? (
        <>
          <div className="session-bar">
            <p><strong>{user.name}</strong><span className="role-label">{user.role === 'agency' ? 'Agencia' : 'Cliente'}</span></p>
            <button className="secondary" onClick={signOut} disabled={loading || busy}>Cerrar sesión</button>
          </div>
          {user.role === 'agency' && <TwoFactorSettings key={user.id} user={user}
            onUser={onAuthenticated} busy={busy} setBusy={setBusy} />}
          {user.two_factor_verified ? (
            <CampaignList key={user.id} user={user} busy={busy}
              setBusy={setBusy} setSession={setSession} />
          ) : <p role="alert">Completa la configuración de seguridad para acceder a las campañas.</p>}
        </>
      ) : (
        challenge ? <TwoFactorChallenge onAuthenticated={onAuthenticated} onCancel={() => setChallenge(false)} /> : <form onSubmit={signIn}>
          <fieldset disabled={loading}>
            <label>Correo
              <input type="email" autoComplete="username" required value={email}
                onChange={(event) => setEmail(event.target.value)} />
            </label>
            <label>Contraseña
              <input type="password" autoComplete="current-password" required value={password}
                onChange={(event) => setPassword(event.target.value)} />
            </label>
            <button type="submit">{loading ? 'Entrando…' : 'Iniciar sesión'}</button>
          </fieldset>
        </form>
      )}
    </section>
  )
}
