async function request(path, options = {}) {
  let response
  try {
    response = await fetch(`/api${path}`, {
      ...options,
      headers: { Accept: 'application/json', ...options.headers },
    })
  } catch {
    throw new Error('Não foi possível conectar à API.')
  }

  const data = await response.json().catch(() => null)
  if (!response.ok || !data) {
    const validation = Object.values(data?.errors ?? {})
      .flat()
      .join(' ')
    throw Object.assign(
      new Error(validation || data?.message || 'A API não pôde atender à solicitação.'),
      { status: response.status },
    )
  }
  return data
}

function write(path, method, data) {
  return request(path, {
    method,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
}

export const getPlanning = () => request('/planning')
export const saveOrder = (id, body) =>
  id ? write(`/production-orders/${id}`, 'PUT', body) : write('/production-orders', 'POST', body)
export const createRequest = (body) => write('/customer-orders', 'POST', body)
export const getSchedule = (month, signal) =>
  request(`/production-schedule?month=${encodeURIComponent(month)}`, { signal })
export const saveSequence = (previous_order_ids, order_ids, date, production_line_id) =>
  write('/production-sequence', 'PUT', {
    previous_order_ids,
    order_ids,
    date,
    production_line_id,
  })
