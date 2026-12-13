import { statusLabels } from '../campaignLabels'

export default function StatusBadge({ status }) {
  return <span className={`badge badge-${status}`}>{statusLabels[status]}</span>
}
