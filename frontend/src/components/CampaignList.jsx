import { useEffect, useState } from 'react'
import { request } from '../api'
import { statusLabels } from '../campaignLabels'
import CampaignDetail from './CampaignDetail'
import CampaignForm from './CampaignForm'
import StatusBadge from './StatusBadge'

export default function CampaignList({ user, busy, setBusy, setSession }) {
  const [page, setPage] = useState(1)
  const [filter, setFilter] = useState('')
  const [revision, setRevision] = useState(0)
  const [result, setResult] = useState(null)
  const [detail, setDetail] = useState(null)
  const [form, setForm] = useState(null)
  const [loading, setLoading] = useState(true)
  const [detailLoading, setDetailLoading] = useState(false)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const working = busy || detailLoading

  useEffect(() => {
    const controller = new AbortController()
    const query = new URLSearchParams({ page: String(page) })
    if (filter) query.set('status', filter)
    request(`/api/campaigns?${query}`, { signal: controller.signal })
      .then(setResult)
      .catch((failure) => {
        if (controller.signal.aborted) return
        setError(failure.message)
        if ([401, 419].includes(failure.status)) setSession({ user: null, message: failure.message })
      })
      .finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [page, filter, revision, setSession])

  function startListLoad() {
    setLoading(true)
    setResult(null)
    setError('')
  }

  function reloadList() {
    startListLoad()
    setRevision((current) => current + 1)
  }

  function changePage(nextPage) {
    startListLoad()
    setPage(nextPage)
    setDetail(null)
  }

  async function showCampaign(id) {
    if (working) return
    setDetailLoading(true)
    setError('')
    setNotice('')
    setForm(null)
    try {
      setDetail(await request(`/api/campaigns/${id}`))
    } catch (failure) {
      setDetail(null)
      setError(failure.message)
      if ([401, 419].includes(failure.status)) setSession({ user: null, message: failure.message })
    } finally {
      setDetailLoading(false)
    }
  }

  function saved(campaign, created) {
    setForm(null)
    setDetail(campaign)
    setPage(1)
    if (created) setFilter('draft')
    reloadList()
    setNotice('Campaña guardada. El historial está actualizado.')
  }

  async function runAction(action, body) {
    if (busy || !detail) return false
    setBusy(true)
    setError('')
    setNotice('')
    try {
      const updated = await request(`/api/campaigns/${detail.id}/${action}`, {
        method: 'POST', ...(body ? { body: JSON.stringify(body) } : {}),
      })
      setDetail(updated)
      setPage(1)
      reloadList()
      setNotice('Acción guardada. El historial está actualizado.')
      return true
    } catch (failure) {
      setError(failure.message)
      if ([401, 419].includes(failure.status)) setSession({ user: null, message: failure.message })
      return false
    } finally {
      setBusy(false)
    }
  }

  function changeFilter(value) {
    startListLoad()
    setFilter(value)
    setPage(1)
    setDetail(null)
    setForm(null)
    setNotice('')
  }

  return (
    <section className="campaign-workspace" aria-busy={busy || loading || detailLoading}>
      <div className="toolbar">
        <div className="section-heading"><h3>Mis campañas</h3><p>Consulta el avance y continúa con el siguiente paso.</p></div>
        {user.role === 'agency' && <button disabled={working || Boolean(form)} onClick={() => { setForm({ campaign: null }); setNotice('') }}>Nueva campaña</button>}
      </div>
      <div className="toolbar filter-bar">
        <label>Filtrar por estado
          <select disabled={working || Boolean(form)} value={filter} onChange={(event) => changeFilter(event.target.value)}>
            <option value="">Todos los estados</option>
            {Object.entries(statusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
          </select>
        </label>
        <button className="secondary" disabled={working} onClick={reloadList}>Actualizar listado</button>
      </div>
      {error && <p role="alert">{error}</p>}
      {notice && <p role="status" className="success-message">{notice}</p>}
      {loading ? <p role="status">Cargando campañas…</p> : result && (
        <>
          {result.data.length === 0 && <p className="empty-state">No hay campañas para este estado.</p>}
          <ul className="campaigns">
            {result.data.map((campaign) => (
              <li key={campaign.id} className={detail?.id === campaign.id ? 'selected' : ''}>
                <button className="campaign-link" aria-pressed={detail?.id === campaign.id} disabled={working || Boolean(form)} onClick={() => showCampaign(campaign.id)}>{campaign.title}</button>
                <StatusBadge status={campaign.status} />
              </li>
            ))}
          </ul>
          <nav className="toolbar pagination" aria-label="Páginas de campañas">
            <button className="secondary" disabled={working || page === 1 || Boolean(form)} onClick={() => changePage(page - 1)}>Anterior</button>
            <span>Página {page} de {result.last_page}</span>
            <button className="secondary" disabled={working || page >= result.last_page || Boolean(form)} onClick={() => changePage(page + 1)}>Siguiente</button>
          </nav>
        </>
      )}
      {detailLoading && <p role="status">Cargando detalle…</p>}
      {form ? <CampaignForm key={form.campaign?.id || 'new'} campaign={form.campaign}
        busy={busy} setBusy={setBusy} setSession={setSession} onSaved={saved} onCancel={() => setForm(null)} />
        : detail && !detailLoading && <CampaignDetail key={detail.id} campaign={detail} user={user} busy={working}
          onEdit={() => { setForm({ campaign: detail }); setNotice('') }} onAction={runAction}
          onRefresh={() => showCampaign(detail.id)} />}
    </section>
  )
}
