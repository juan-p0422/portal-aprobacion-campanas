import { useState } from 'react'
import { request } from '../api'

export default function TwoFactorChallenge({ onAuthenticated, onCancel }) {
  const [code, setCode] = useState('')
  const [recovery, setRecovery] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  async function verify(event) {
    event.preventDefault()
    if (busy) return
    setBusy(true)
    setError('')
    try {
      const user = await request('/api/two-factor-challenge', {
        method: 'POST', body: JSON.stringify({ [recovery ? 'recovery_code' : 'code']: code }),
      })
      onAuthenticated(user)
    } catch (failure) {
      setError(failure.status === 422 ? 'Código incorrecto o ya utilizado. Intenta de nuevo.' : failure.message)
    } finally {
      setCode('')
      setBusy(false)
    }
  }

  async function cancel() {
    if (busy) return
    setBusy(true)
    try {
      await request('/api/login/cancel', { method: 'POST' })
      onCancel()
    } catch (failure) {
      setError(failure.message)
    } finally {
      setBusy(false)
    }
  }

  return (
    <section>
      <h3>Verifica tu segundo factor</h3>
      <p>La contraseña fue aceptada. Falta verificar tu identidad para entrar.</p>
      {error && <p role="alert">{error}</p>}
      <form onSubmit={verify}>
        <fieldset disabled={busy}>
          <label>{recovery ? 'Código de recuperación' : 'Código de la app autenticadora'}
            <input type="password" autoComplete="off" required value={code}
              inputMode={recovery ? 'text' : 'numeric'} pattern={recovery ? undefined : '[0-9]{6}'}
              onChange={(event) => setCode(event.target.value)} />
          </label>
          <button type="submit">{busy ? 'Verificando…' : 'Verificar'}</button>
          <button type="button" className="secondary" onClick={() => { setRecovery(!recovery); setCode(''); setError('') }}>
            {recovery ? 'Usar app autenticadora' : 'Usar código de recuperación'}
          </button>
          <button type="button" className="secondary" onClick={cancel}>Cancelar acceso</button>
        </fieldset>
      </form>
    </section>
  )
}
