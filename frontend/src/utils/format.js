export function resolvePosterUrl(posterUrl) {
  if (!posterUrl) return ''

  const rawApiBase =
    import.meta.env.VITE_API_BASE_URL ||
    import.meta.env.VITE_API_URL ||
    ''
  const backendOrigin = rawApiBase.replace(/\/api\/?$/, '')

  try {
    const parsed = new URL(posterUrl, window.location.origin)
    
    const isRelative = !/^https?:\/\//i.test(posterUrl)
    const isLocalhost = ['localhost', '127.0.0.1'].includes(parsed.hostname)

    if ((isRelative || isLocalhost) && backendOrigin) {
      return `${backendOrigin}${parsed.pathname}${parsed.search}`
    }

    return posterUrl
  } catch {
    return posterUrl
  }
}

export function formatEventCode(id) {
  return `SV-EVT-2026-${String(id || 0).padStart(4, '0')}`
}

export function formatDateId(isoString, options = { day: 'numeric', month: 'long', year: 'numeric' }) {
  if (!isoString) return '-'
  const d = new Date(isoString)
  if (Number.isNaN(d.getTime())) return '-'
  return d.toLocaleDateString('id-ID', options)
}

export function formatDateRange(startIso, endIso) {
  if (!startIso) return '-'
  const start = new Date(startIso)
  if (Number.isNaN(start.getTime())) return '-'
  if (!endIso) return formatDateId(startIso)

  const end = new Date(endIso)
  if (Number.isNaN(end.getTime())) return formatDateId(startIso)

  const sameDay =
    start.getFullYear() === end.getFullYear() &&
    start.getMonth() === end.getMonth() &&
    start.getDate() === end.getDate()

  if (sameDay) {
    return formatDateId(startIso)
  }

  const sameMonthYear =
    start.getFullYear() === end.getFullYear() && start.getMonth() === end.getMonth()

  if (sameMonthYear) {
    return `${start.getDate()} - ${end.getDate()} ${end.toLocaleDateString('id-ID', {
      month: 'long',
      year: 'numeric',
    })}`
  }

  return `${formatDateId(startIso, { day: 'numeric', month: 'short' })} - ${formatDateId(endIso, {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })}`
}

export function formatTimeRange(startIso, endIso) {
  if (!startIso) return '-'
  const start = new Date(startIso)
  if (Number.isNaN(start.getTime())) return '-'
  const fmt = (d) =>
    `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`

  if (!endIso) return `${fmt(start)} WIB`
  const end = new Date(endIso)
  if (Number.isNaN(end.getTime())) return `${fmt(start)} WIB`
  return `${fmt(start)} - ${fmt(end)} WIB`
}

export function formatTimeOnly(isoString) {
  if (!isoString) return ''
  const d = new Date(isoString)
  if (Number.isNaN(d.getTime())) return ''
  return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
}

export function toLocalDateInput(isoString) {
  if (!isoString) return ''
  const d = new Date(isoString)
  if (Number.isNaN(d.getTime())) return ''
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

export function toLocalDateTimeInput(isoString) {
  if (!isoString) return ''
  const d = new Date(isoString)
  if (Number.isNaN(d.getTime())) return ''
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  const hh = String(d.getHours()).padStart(2, '0')
  const mm = String(d.getMinutes()).padStart(2, '0')
  return `${y}-${m}-${day}T${hh}:${mm}`
}

export function toApiDateTime(dateTimeLocalValue) {
  if (!dateTimeLocalValue) return ''
  // Convert "YYYY-MM-DDTHH:mm" -> "YYYY-MM-DD HH:mm:00"
  const normalized = dateTimeLocalValue.replace('T', ' ')
  return normalized.length === 16 ? `${normalized}:00` : normalized
}
