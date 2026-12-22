export function pad2(n) {
  return String(n ?? 0).padStart(2, '0')
}

export function pad3(n) {
  return String(n ?? 0).padStart(3, '0')
}

export function counterLabel(id) {
  if (Number(id) === 3) return 'Cash Counter'
  if (Number(id) === 1 || Number(id) === 2) return `Counter ${id}`
  return '—'
}

export function priorityLabel(type, note) {
  const t = String(type || '').toUpperCase()
  if (t === 'PWD') return 'PWD'
  if (t === 'SENIOR') return 'Senior Citizen'
  if (t === 'PREGNANT') return 'Pregnant'
  if (t === 'OTHER') return note ? String(note) : 'Other'
  return t || 'Priority'
}

// Accepts "2026-12-22 09:05:00", "2026-12-22T09:05:00" or "2026-12-22T09:05:00.123"
export function fmtTime(value) {
  if (!value) return '—'
  const m = String(value).match(/(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/)
  if (!m) return String(value)
  let h = Number(m[4])
  const ampm = h >= 12 ? 'PM' : 'AM'
  h = h % 12
  if (h === 0) h = 12
  return `${String(h).padStart(2, '0')}:${m[5]} ${ampm}`
}

// Parses server timestamps like "2026-12-22T17:05:00.123456" (Asia/Manila local time).
export function parseLocalStamp(value) {
  if (!value) return NaN
  const m = String(value).match(/(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::(\d{2}))?/)
  if (!m) return NaN
  return new Date(
    Number(m[1]), Number(m[2]) - 1, Number(m[3]),
    Number(m[4]), Number(m[5]), Number(m[6] || 0),
  ).getTime()
}

export function todayISO() {
  const d = new Date()
  const p = (x) => String(x).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
}

export function monthISO() {
  const d = new Date()
  const p = (x) => String(x).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}`
}

export function nowStamp() {
  const d = new Date()
  const p = (x) => String(x).padStart(2, '0')
  return `${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`
}
