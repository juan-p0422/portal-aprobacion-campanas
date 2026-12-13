import { useState } from 'react'
import { actionLabels, statusLabels } from '../campaignLabels'
import StatusBadge from './StatusBadge'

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
    <article className="card campaign-detail">
      <section className="detail-section">
        <div className="toolbar">
          <div className="section-heading">
            <p className="eyebrow">Detalle de campaña</p>
            <h3>{campaign.title}</h3>
          </div>
          <button className="secondary" disabled={busy} onClick={onRefresh}>Actualizar detalle</button>
        </div>
        <StatusBadge status={campaign.status} />
        <p className="description">{campaign.description}</p>
        <dl className="campaign-meta">
          <div><dt>Cliente</dt><dd>{campaign.client.name}</dd></div>
          <div><dt>Agencia</dt><dd>{campaign.agency.name}</dd></div>
        </dl>
      </section>
      <section className="detail-section campaign-actions" aria-label="Acciones disponibles">
        <h4>Acciones disponibles</h4>
        {campaign.status === 'approved' && <p>Campaña aprobada y cerrada.</p>}
        {editable && <div className="toolbar">
          <button className="secondary" disabled={busy} onClick={onEdit}>Editar campaña</button>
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
                <label htmlFor="change-comment">Comentario de cambios</label>
                <textarea id="change-comment" maxLength={5000} rows={3} value={comment}
                  onChange={(event) => setComment(event.target.value)} aria-invalid={Boolean(error)}
                  aria-describedby={error ? 'change-comment-error' : undefined} />
                {error && <p id="change-comment-error" role="alert">{error}</p>}
                <button type="submit" className="secondary">{busy ? 'Guardando…' : 'Solicitar cambios'}</button>
              </fieldset>
            </form>
          </section>
        )}
        {!editable && !reviewable && campaign.status !== 'approved' && (
          <p className="muted">No hay acciones disponibles para tu cuenta en este estado.</p>
        )}
      </section>
      <section className="detail-section">
        <h4>Historial</h4>
        {campaign.histories.length === 0 ? <p>Aún no hay eventos.</p> : (
          <ol className="history">
            {campaign.histories.map((entry) => (
              <li key={entry.id}>
                <div className="history-heading">
                  <strong>{actionLabels[entry.action] || entry.action}</strong>
                  <span className="muted">{entry.user.name}</span>
                </div>
                <time dateTime={entry.created_at}>{new Date(entry.created_at).toLocaleString('es-MX')}</time>
                {entry.from_status && entry.to_status && (
                  <p className="history-transition">{statusLabels[entry.from_status]} → {statusLabels[entry.to_status]}</p>
                )}
                {entry.comment && <p className="history-comment">{entry.comment}</p>}
              </li>
            ))}
          </ol>
        )}
      </section>
    </article>
  )
}
