import { useEffect, useState } from 'react'
import './App.css'
import AuthPortal from './components/AuthPortal'
import { request } from './api'

function App() {
  const [status, setStatus] = useState('loading')
  const [message, setMessage] = useState('Consultando la API y la base de datos…')

  useEffect(() => {
    const controller = new AbortController()

    async function checkConnection() {
      try {
        const data = await request('/api/health', {
          signal: controller.signal,
        })
        if (data.status !== 'ok' || data.database !== 'connected') {
          throw new Error('La API devolvió una respuesta inesperada.')
        }
        setMessage(data.message)
        setStatus('success')
      } catch (error) {
        if (controller.signal.aborted) return
        setMessage(error.message || 'No se pudo consultar la API.')
        setStatus('error')
      }
    }

    checkConnection()
    return () => controller.abort()
  }, [])

  return (
    <main className="app-shell">
      <header className="site-header">
        <span className="brand-mark" aria-hidden="true">C</span>
        <div>
          <p className="eyebrow">Gestión y revisión</p>
          <h1>Portal de Campañas</h1>
        </div>
      </header>
      {status === 'error' && (
        <section className="connection" role="alert">
          <div><strong>No se pudo comprobar la conexión</strong><p>{message}</p></div>
          <button className="secondary" onClick={() => window.location.reload()}>Reintentar</button>
        </section>
      )}
      <AuthPortal />
      <footer className="site-footer">Portal de Aprobación de Campañas</footer>
    </main>
  )
}

export default App
