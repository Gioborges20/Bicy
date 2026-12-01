<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import OrderForm from '@/components/OrderForm.vue'
import { formatDate } from '@/components/format'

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
          <th>Produto</th>
          <th>Quantidade</th>
          <th>Recurso</th>
          <th>Prazo</th>
          <th>Progresso</th>
          <th>Situação</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="order in orders" :key="order.id" @click="form = { order }">
          <td>
            <button type="button" class="text-button" @click="form = { order }">
              {{ order.code }}
            </button>
          </td>
          <td>{{ order.product.name }}</td>
          <td>{{ order.planned_quantity }}</td>
          <td>{{ order.resource.name }}</td>
          <td>{{ formatDate(order.due_date) }}</td>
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
          <td><StatusBadge :status="order.status" /></td>
        </tr>
        <tr v-if="!orders.length">
          <td colspan="7" class="empty">Nenhuma ordem encontrada.</td>
        </tr>
      </tbody>
    </PlanningTable>
  </section>
  <OrderForm v-if="form" v-bind="form" @close="close" />
</template>
