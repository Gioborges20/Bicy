<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { usePlanningStore } from '@/stores/planning'
import { getSchedule } from '@/services/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { daysBetween, formatDate, priorityLabels, routeText } from '@/components/format'

const store = usePlanningStore()
const selectedDate = ref(store.data.date)
// Vazio = todas as linhas. A tela Linhas abre a programação já filtrada.
const requestedLine = Number(useRoute().query.linha)
const lineId = ref(store.data.production_lines.find(({ id }) => id === requestedLine)?.id ?? '')
const mode = ref('calendar')
const schedule = ref([])
const loading = ref(false)
const error = ref('')
const moveError = ref('')
const refresh = ref(0)
const month = computed(() => selectedDate.value.slice(0, 7))
const monthFormat = new Intl.DateTimeFormat('pt-BR', {
  month: 'long',
  year: 'numeric',
  timeZone: 'UTC',
})
const weekdays = [
  ['Seg', 'Segunda-feira'],
  ['Ter', 'Terça-feira'],
  ['Qua', 'Quarta-feira'],
  ['Qui', 'Quinta-feira'],
  ['Sex', 'Sexta-feira'],
  ['Sáb', 'Sábado'],
  ['Dom', 'Domingo'],
]
const monthStart = computed(() => new Date(`${month.value}-01T00:00:00Z`))
const monthDays = computed(() => {
  const end = new Date(monthStart.value)
  end.setUTCMonth(end.getUTCMonth() + 1, 0)
  return Array.from({ length: end.getUTCDate() }, (_, index) => {
    const number = index + 1
    const date = `${month.value}-${String(number).padStart(2, '0')}`
    return { date, number, count: ordersFor(date).length }
  })
})
const dailyOrders = computed(() => ordersFor(selectedDate.value))

watch(
  [month, refresh],
  async ([value], _, onCleanup) => {
    const abort = new AbortController()
    onCleanup(() => abort.abort())
    loading.value = true
    error.value = ''
    schedule.value = []
    try {
      const response = await getSchedule(value, abort.signal)
      if (!abort.signal.aborted) schedule.value = response.production_orders
    } catch (failure) {
      if (!abort.signal.aborted) error.value = failure.message
    } finally {
      if (!abort.signal.aborted) loading.value = false
    }
  },
  { immediate: true },
)

function ordersFor(date) {
  return schedule.value.filter(
    (order) =>
      order.planned_start <= date &&
      date <= order.planned_end &&
      (!lineId.value || order.product.production_line_id === lineId.value),
  )
}

function chooseDate(date) {
  if (!date) return
  selectedDate.value = date
  moveError.value = ''
}

function shiftMonth(amount) {
  const target = new Date(monthStart.value)
  target.setUTCMonth(target.getUTCMonth() + amount)
  chooseDate(target.toISOString().slice(0, 10))
}

async function move(index, direction) {
  if (loading.value || store.saving) return
  const date = selectedDate.value
  const line = lineId.value
  const previous = dailyOrders.value.map(({ id }) => id)
  const destination = index + direction
  if (destination < 0 || destination >= previous.length) return

  const next = [...previous]
  next[index] = previous[destination]
  next[destination] = previous[index]
  moveError.value = ''
  try {
    await store.reorder(previous, next, date, line || undefined)
  } catch (failure) {
    if (date === selectedDate.value && line === lineId.value) {
      moveError.value =
        failure.status === 409
          ? 'A programação mudou. Confira a sequência atualizada antes de tentar novamente.'
          : failure.message
    }
  } finally {
    refresh.value++
  }
}
</script>

<template>
  <div class="page-heading">
    <h1>Programação</h1>
    <div class="schedule-modes" role="group" aria-label="Visualização da programação">
      <button
        type="button"
        :class="{ secondary: mode !== 'calendar' }"
        :aria-pressed="mode === 'calendar'"
        @click="mode = 'calendar'"
      >
        Calendário
      </button>
      <button
        type="button"
        :class="{ secondary: mode !== 'list' }"
        :aria-pressed="mode === 'list'"
        @click="mode = 'list'"
      >
        Lista
      </button>
    </div>
  </div>

  <div class="schedule-toolbar">
    <label
      >Data da programação
      <input type="date" :value="selectedDate" @change="chooseDate($event.target.value)" />
    </label>
    <button type="button" class="secondary" @click="chooseDate(store.data.date)">Hoje</button>
    <label
      >Linha de produção
      <select v-model="lineId" @change="moveError = ''">
        <option value="">Todas as linhas</option>
        <option v-for="line in store.data.production_lines" :key="line.id" :value="line.id">
          {{ line.name }}
        </option>
      </select>
    </label>
  </div>

  <section
    v-if="mode === 'calendar'"
    class="panel schedule-calendar"
    aria-label="Calendário de produção"
  >
    <div class="panel-heading">
      <h2 class="month-name">{{ monthFormat.format(monthStart) }}</h2>
      <div class="queue-buttons">
        <button
          type="button"
          class="secondary icon-button"
          aria-label="Mês anterior"
          @click="shiftMonth(-1)"
        >
          ‹
        </button>
        <button
          type="button"
          class="secondary icon-button"
          aria-label="Próximo mês"
          @click="shiftMonth(1)"
        >
          ›
        </button>
      </div>
    </div>
    <div class="calendar-grid">
      <span
        v-for="[short, full] in weekdays"
        :key="short"
        class="calendar-weekday"
        :aria-label="full"
        >{{ short }}</span
      >
      <button
        v-for="day in monthDays"
        :key="day.date"
        type="button"
        class="calendar-day"
        :class="{ 'calendar-selected': day.date === selectedDate }"
        :aria-pressed="day.date === selectedDate"
        :aria-current="day.date === store.data.date ? 'date' : undefined"
        :aria-label="
          formatDate(day.date) +
          (loading || error ? '' : `, ${day.count} ${day.count === 1 ? 'ordem' : 'ordens'}`)
        "
        :style="
          day.number === 1 ? { gridColumnStart: ((monthStart.getUTCDay() + 6) % 7) + 1 } : undefined
        "
        @click="chooseDate(day.date)"
      >
        <span>{{ day.number }}</span>
        <small v-if="day.count" class="calendar-count"
          >{{ day.count }} <span>{{ day.count === 1 ? 'ordem' : 'ordens' }}</span></small
        >
      </button>
    </div>
  </section>

  <section class="panel" :aria-busy="loading">
    <div class="panel-heading">
      <h2>Ordens de {{ formatDate(selectedDate) }}</h2>
      <span v-if="!loading && !error" class="muted"
        >{{ dailyOrders.length }} {{ dailyOrders.length === 1 ? 'ordem' : 'ordens' }}</span
      >
    </div>
    <p v-if="loading" class="empty" role="status">Carregando programação…</p>
    <div v-else-if="error" class="error retry" role="alert">
      <span>{{ error }}</span>
      <button type="button" @click="refresh++">Tentar novamente</button>
    </div>
    <template v-else>
      <p v-if="moveError" class="error schedule-error" role="alert">{{ moveError }}</p>
      <PlanningTable v-if="dailyOrders.length" label="Ordens programadas no dia">
        <thead>
          <tr>
            <th>Ordem</th>
            <th>Produto</th>
            <th>Recursos</th>
            <th>Prioridade</th>
            <th>Período previsto</th>
            <th>Prazo do pedido</th>
            <th>Situação</th>
            <th>Sequência</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(order, index) in dailyOrders" :key="order.id">
            <td>
              <RouterLink :to="{ path: '/ordens', query: { ordem: order.id } }">{{
                order.code
              }}</RouterLink>
            </td>
            <td>{{ order.product.name }}</td>
            <td class="wide-cell">{{ routeText(order) }}</td>
            <td><StatusBadge :status="priorityLabels[order.priority]" /></td>
            <td>{{ formatDate(order.planned_start) }} – {{ formatDate(order.planned_end) }}</td>
            <td>
              {{ formatDate(order.due_date) }}
              <small v-if="order.late_forecast" class="shortage delay">
                Término {{ daysBetween(order.due_date, order.planned_end) }}
                {{ daysBetween(order.due_date, order.planned_end) === 1 ? 'dia' : 'dias' }} após o
                prazo
              </small>
            </td>
            <td><StatusBadge :status="order.status" /></td>
            <td>
              <div class="queue-buttons">
                <button
                  type="button"
                  class="secondary icon-button"
                  :aria-label="'Subir ' + order.code"
                  :disabled="index === 0 || store.saving"
                  @click="move(index, -1)"
                >
                  ↑
                </button>
                <button
                  type="button"
                  class="secondary icon-button"
                  :aria-label="'Descer ' + order.code"
                  :disabled="index === dailyOrders.length - 1 || store.saving"
                  @click="move(index, 1)"
                >
                  ↓
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </PlanningTable>
      <p v-else class="empty">Nenhuma ordem em aberto programada para este dia.</p>
    </template>
  </section>
</template>
