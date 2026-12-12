import { useState } from 'react'
import { actionLabels, statusLabels } from '../campaignLabels'

export default function CampaignDetail({ campaign, user, busy, onEdit, onAction, onRefresh }) {
  const [comment, setComment] = useState('')
  const [error, setError] = useState('')
  const editable = user.role === 'agency' && campaign.agency_id === user.id
    && ['draft', 'changes_requested'].includes(campaign.status)
  const reviewable = user.role === 'client' && campaign.client_id === user.id
    && campaign.status === 'in_review'

  async function requestChanges(event) {
    event.preventDefault()
    if (busy) return
    if (!comment.trim()) {
      setError('Escribe un comentario para solicitar cambios.')
      return
    }
    setError('')
    if (await onAction('request-changes', { comment: comment.trim() })) setComment('')
  }

  return (
    <article className="card">
      <div className="toolbar">
        <h3>{campaign.title}</h3>
        <button className="secondary" disabled={busy} onClick={onRefresh}>Actualizar detalle</button>
      </div>
      <p className="badge">{statusLabels[campaign.status]}</p>
      <p className="description">{campaign.description}</p>
      <p>Cliente: {campaign.client.name} · Agencia: {campaign.agency.name}</p>
      {campaign.status === 'approved' && <p>Campaña aprobada y cerrada.</p>}
      {editable && <div className="toolbar">
        <button disabled={busy} onClick={onEdit}>Editar campaña</button>
        <button disabled={busy} onClick={() => onAction('submit')}>
          {busy ? 'Guardando…' : campaign.status === 'changes_requested' ? 'Reenviar a revisión' : 'Enviar a revisión'}
        </button>
      </div>}
      {reviewable && (
        <section>
          <h4>Decisión del cliente</h4>
          <button disabled={busy} onClick={() => onAction('approve')}>{busy ? 'Guardando…' : 'Aprobar campaña'}</button>
          <form onSubmit={requestChanges}>
            <fieldset disabled={busy}>
              <label>Comentario de cambios
                <textarea maxLength={5000} rows={3} value={comment}
                  onChange={(event) => setComment(event.target.value)} aria-invalid={Boolean(error)} />
              </label>
              {error && <p role="alert">{error}</p>}
              <button type="submit">{busy ? 'Guardando…' : 'Solicitar cambios'}</button>
            </fieldset>
          </form>
        </section>
      )}
      <h4>Historial</h4>
      {campaign.histories.length === 0 ? <p>Aún no hay eventos.</p> : (
        <ol className="history">
          {campaign.histories.map((entry) => (
            <li key={entry.id}>
              <strong>{actionLabels[entry.action] || entry.action}</strong> · {entry.user.name}
              <time dateTime={entry.created_at}>{new Date(entry.created_at).toLocaleString('es-MX')}</time>
              {entry.from_status && entry.to_status && <p>{statusLabels[entry.from_status]} → {statusLabels[entry.to_status]}</p>}
              {entry.comment && <p>{entry.comment}</p>}
            </li>
          ))}
        </ol>
      )}
    </article>
  )
}
