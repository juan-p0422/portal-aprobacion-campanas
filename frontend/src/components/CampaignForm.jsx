import { useEffect, useState } from 'react'
import { request } from '../api'

export default function CampaignForm({ campaign, busy, setBusy, onSaved, onCancel, setSession }) {
  const [title, setTitle] = useState(campaign?.title || '')
  const [description, setDescription] = useState(campaign?.description || '')
  const [clientId, setClientId] = useState(String(campaign?.client_id || ''))
  const [clients, setClients] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [errors, setErrors] = useState({})
  const canChooseClient = !campaign || (campaign.status === 'draft' && !campaign.submitted_at)

  useEffect(() => {
    const controller = new AbortController()
    request('/api/clients', { signal: controller.signal })
      .then(setClients)
      .catch((failure) => {
        if (controller.signal.aborted) return
        setError(failure.message)
        if ([401, 419].includes(failure.status)) setSession({ user: null, message: failure.message })
      })
      .finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [setSession])

  async function save(event) {
    event.preventDefault()
    if (busy || loading) return
    setError('')
    setErrors({})
    setBusy(true)
    const body = { title: title.trim(), description: description.trim() }
    if (canChooseClient) body.client_id = Number(clientId)
    try {
      const saved = await request(campaign ? `/api/campaigns/${campaign.id}` : '/api/campaigns', {
        method: campaign ? 'PATCH' : 'POST', body: JSON.stringify(body),
      })
      onSaved(saved, !campaign)
    } catch (failure) {
      setError(failure.message)
      setErrors(failure.errors || {})
      if ([401, 419].includes(failure.status)) setSession({ user: null, message: failure.message })
    } finally {
      setBusy(false)
    }
  }

  return (
    <section className="card campaign-form">
      <h3>{campaign ? 'Editar campaña' : 'Nueva campaña'}</h3>
      <p className="muted">Prepara el contenido y revisa el cliente asignado antes de enviarlo.</p>
      {error && <p role="alert">{error}</p>}
      {loading && <p role="status">Cargando clientes…</p>}
      <form onSubmit={save}>
        <fieldset disabled={busy || loading}>
          <label>Título
            <input required maxLength={255} value={title} onChange={(event) => setTitle(event.target.value)}
              aria-invalid={Boolean(errors.title)} aria-describedby={errors.title ? 'title-error' : undefined} />
          </label>
          {errors.title && <p id="title-error" role="alert">{errors.title[0]}</p>}
          <label>Descripción
            <textarea required maxLength={10000} rows={5} value={description}
              onChange={(event) => setDescription(event.target.value)} aria-invalid={Boolean(errors.description)}
              aria-describedby={errors.description ? 'description-error' : undefined} />
          </label>
          {errors.description && <p id="description-error" role="alert">{errors.description[0]}</p>}
          <label>Cliente asignado
            <select required disabled={!canChooseClient} value={clientId}
              onChange={(event) => setClientId(event.target.value)} aria-invalid={Boolean(errors.client_id)}>
              <option value="">Selecciona un cliente</option>
              {clients.map((client) => <option key={client.id} value={client.id}>{client.name}</option>)}
            </select>
          </label>
          {!canChooseClient && <p>El cliente se conserva después del primer envío.</p>}
          {errors.client_id && <p role="alert">{errors.client_id[0]}</p>}
          {!loading && clients.length === 0 && <p>No hay clientes disponibles para asignar.</p>}
          <div className="toolbar">
            <button type="submit" disabled={clients.length === 0}>{busy ? 'Guardando…' : 'Guardar campaña'}</button>
            <button type="button" className="secondary" onClick={onCancel}>Cancelar</button>
          </div>
        </fieldset>
      </form>
    </section>
  )
}
