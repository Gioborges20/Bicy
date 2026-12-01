<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import WarningList from '@/components/WarningList.vue'
import OrderForm from '@/components/OrderForm.vue'
import { formatDate, priorityLabels, routeText } from '@/components/format'

const store = usePlanningStore()
const route = useRoute()
const router = useRouter()
const status = ref('')
const form = ref(null)
const statuses = ['Planejada', 'Liberada', 'Em andamento', 'Atrasada', 'Concluída', 'Cancelada']
const orders = computed(() =>
  store.data.production_orders.filter((order) => !status.value || order.status === status.value),
)

watch(
  () => [route.query.ordem, route.query.pedido],
  ([id, customer]) => {
    if (id) {
      const existing = store.data.production_orders.find((order) => order.id === Number(id))
      if (existing) form.value = { order: existing }
    } else if (customer) {
      form.value = { initialCustomer: Number(customer) }
    }
  },
  { immediate: true },
)

function close() {
  form.value = null
  if (route.query.ordem || route.query.pedido) router.replace({ query: {} })
}
</script>

<template>
  <div class="page-heading">
    <h1>Ordens de produção</h1>
    <button type="button" @click="form = {}">Nova ordem</button>
  </div>
  <section class="panel">
    <div class="panel-heading">
      <h2>Ordens</h2>
      <label class="inline-filter"
        >Situação
        <select v-model="status">
          <option value="">Todas</option>
          <option v-for="item in statuses" :key="item">{{ item }}</option>
        </select>
      </label>
    </div>
    <PlanningTable label="Ordens de produção">
      <thead>
        <tr>
          <th>Ordem</th>
          <th>Produto e recursos</th>
          <th>Quantidade</th>
          <th>Prioridade</th>
          <th>Período previsto</th>
          <th>Entrega do pedido</th>
          <th>Progresso</th>
          <th>Situação e avisos</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="order in orders" :key="order.id" @click="form = { order }">
          <td>
            <button type="button" class="text-button" @click.stop="form = { order }">
              {{ order.code }}
            </button>
          </td>
          <td class="wide-cell">
            {{ order.product.name }}
            <small class="muted delay">{{ routeText(order) }}</small>
          </td>
          <td>{{ order.planned_quantity }}</td>
          <td><StatusBadge :status="priorityLabels[order.priority]" /></td>
          <td>{{ formatDate(order.planned_start) }} – {{ formatDate(order.planned_end) }}</td>
          <td :class="{ shortage: order.late_forecast }">
            {{ order.customer_order_code ? formatDate(order.due_date) : 'Para estoque' }}
          </td>
          <td class="progress-cell">
            <div class="progress-label">
              <span
                >{{ order.produced_quantity }} produzidas ·
                {{ order.remaining_quantity }} restantes</span
              ><strong>{{ order.progress }}%</strong>
            </div>
            <progress
              :aria-label="`Progresso de ${order.code}`"
              :value="order.progress"
              max="100"
            />
          </td>
          <td class="wide-cell">
            <StatusBadge :status="order.status" />
            <small v-if="order.completed_at" class="muted delay"
              >em {{ formatDate(order.completed_at) }}</small
            >
            <WarningList :warnings="order.warnings" />
          </td>
        </tr>
        <tr v-if="!orders.length">
          <td colspan="8" class="empty">Nenhuma ordem encontrada.</td>
        </tr>
      </tbody>
    </PlanningTable>
  </section>
  <OrderForm v-if="form" v-bind="form" @close="close" />
</template>
