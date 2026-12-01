export function formatDate(value) {
  return value ? value.split('-').reverse().join('/') : '—'
}

export function daysBetween(first, last) {
  return Math.round((Date.parse(last) - Date.parse(first)) / 86400000)
}
