<script setup>
import { computed, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import { daysBetween, formatDate } from '@/components/format'

const store = usePlanningStore()
const error = ref('')
const timeline = computed(() => {
  const dates = store.openOrders
    .flatMap(({ due_date, planned_start, planned_end }) => [due_date, planned_start, planned_end])
    .sort()
  const first = dates[0] ?? store.data.date
  const last = dates.at(-1) ?? first
  return { first, last, days: daysBetween(first, last) + 1 }
})

function percentage(date, offset = 0) {
  return (100 * (daysBetween(timeline.value.first, date) + offset)) / timeline.value.days
}

async function move(index, direction) {
  const previous = store.openOrders.map(({ id }) => id)
  const destination = index + direction
  if (destination < 0 || destination >= previous.length) return
  const next = [...previous]
  next[index] = previous[destination]
  next[destination] = previous[index]
  error.value = ''
  try {
    await store.reorder(previous, next)
  } catch (failure) {
    error.value =
      failure.status === 409
        ? 'A fila mudou. Confira a sequência atualizada antes de tentar novamente.'
        : failure.message
  }
}
</script>

<template>
  <div class="page-heading"><h1>Programação</h1></div>
  <section class="panel">
    <div class="panel-heading">
      <h2>Fila de produção</h2>
      <div class="legend">
        <span><i class="legend-bar" /> Período previsto</span
        ><span><i class="legend-due" /> Prazo do pedido</span>
      </div>
    </div>
    <p v-if="error" class="error schedule-error" role="alert">{{ error }}</p>
    <div
      v-if="store.openOrders.length"
      class="table-wrap"
      tabindex="0"
      role="region"
      aria-label="Linha do tempo das ordens"
    >
      <div class="timeline">
        <div class="timeline-row timeline-heading">
          <span>Ordem</span>
          <div class="timeline-dates">
            <span>{{ formatDate(timeline.first) }}</span
            ><span v-if="timeline.last !== timeline.first">{{ formatDate(timeline.last) }}</span>
          </div>
          <span>Sequência</span>
        </div>
        <div v-for="(order, index) in store.openOrders" :key="order.id" class="timeline-row">
          <div class="timeline-order">
            <RouterLink :to="{ path: '/ordens', query: { ordem: order.id } }">{{
              order.code
            }}</RouterLink>
            <span>{{ order.product.name }}</span>
            <small class="muted">{{ order.resource.name }}</small>
          </div>
          <div>
            <div class="timeline-track" aria-hidden="true">
              <span
                class="timeline-bar"
                :class="{ overdue: order.planned_end > order.due_date }"
                :style="{
                  left: percentage(order.planned_start) + '%',
                  width: percentage(order.planned_end, 1) - percentage(order.planned_start) + '%',
                }"
              />
              <span
                class="timeline-marker"
                :style="{ left: percentage(order.due_date, 0.5) + '%' }"
              />
            </div>
            <small class="muted"
              >{{ formatDate(order.planned_start) }} – {{ formatDate(order.planned_end) }} · Prazo
              {{ formatDate(order.due_date) }}</small
            >
            <small v-if="order.planned_end > order.due_date" class="shortage delay">
              Término {{ daysBetween(order.due_date, order.planned_end) }}
              {{ daysBetween(order.due_date, order.planned_end) === 1 ? 'dia' : 'dias' }} após o
              prazo
            </small>
          </div>
          <div class="queue-buttons">
            <button
              class="secondary icon-button"
              type="button"
              :aria-label="`Subir ${order.code}`"
              :disabled="index === 0 || store.saving"
              @click="move(index, -1)"
            >
              ↑
            </button>
            <button
              class="secondary icon-button"
              type="button"
              :aria-label="`Descer ${order.code}`"
              :disabled="index === store.openOrders.length - 1 || store.saving"
              @click="move(index, 1)"
            >
              ↓
            </button>
          </div>
        </div>
      </div>
    </div>
    <p v-else class="empty">Nenhuma ordem em aberto.</p>
  </section>
</template>
