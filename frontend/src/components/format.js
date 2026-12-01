export function formatDate(value) {
  return value ? value.split('-').reverse().join('/') : '—'
}

export function daysBetween(first, last) {
  return Math.round((Date.parse(last) - Date.parse(first)) / 86400000)
}

export const priorityLabels = { alta: 'Alta', normal: 'Normal', baixa: 'Baixa' }

export const requestStatusLabels = {
  pendente: 'Pendente',
  em_producao: 'Em produção',
  atendido: 'Atendido',
  cancelado: 'Cancelado',
}

export const materialTypeLabels = {
  materia_prima: 'Matéria-prima',
  componente: 'Componente',
  embalagem: 'Embalagem',
}

export const resourceTypeLabels = {
  maquina: 'Máquina',
  posto_manual: 'Posto manual',
  equipe: 'Equipe',
}

export const resourceStatusLabels = {
  disponivel: 'Disponível',
  manutencao: 'Em manutenção',
  inativo: 'Inativo',
}

export function formatNumber(value) {
  return Number(value).toLocaleString('pt-BR', { maximumFractionDigits: 3 })
}

export function routeText(order) {
  return order.steps.map((step) => step.resource_name).join(' → ') || '—'
}

export function productionProgress(orders) {
  const planned = orders.reduce((sum, order) => sum + order.planned_quantity, 0)
  // O excedente de uma ordem não compensa o que falta em outra.
  const produced = orders.reduce(
    (sum, order) => sum + Math.min(order.produced_quantity, order.planned_quantity),
    0,
  )
  return { planned, produced, percent: planned ? Math.floor((produced * 100) / planned) : 0 }
}
