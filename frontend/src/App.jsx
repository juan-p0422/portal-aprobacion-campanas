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

  const titles = {
    loading: 'Comprobando conexión',
    success: 'Conexión exitosa',
    error: 'Error de conexión',
  }

  return (
    <main>
      <p className="eyebrow">Portal local · Sesión y permisos</p>
      <h1>Portal de Aprobación de Campañas</h1>
      <section className={`connection ${status}`} aria-live="polite" aria-busy={status === 'loading'}>
        <h2>{titles[status]}</h2>
        <p>{message}</p>
      </section>
      <p>React → Laravel → MySQL / MariaDB</p>
      <button onClick={() => window.location.reload()}>Volver a comprobar</button>
      <AuthPortal />
    </main>
  )
}

export default App
