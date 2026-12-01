<script setup>
import { computed } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import WarningList from '@/components/WarningList.vue'
import {
  formatDate,
  productionProgress,
  resourceStatusLabels,
  routeText,
} from '@/components/format'

const store = usePlanningStore()
const statuses = ['Planejada', 'Liberada', 'Em andamento', 'Atrasada', 'Concluída', 'Cancelada']

const lines = computed(() => {
  const result = store.data.production_lines.map((line) => {
    const products = store.data.products.filter((product) => product.production_line_id === line.id)
    const orders = store.data.production_orders.filter(
      (order) => order.product.production_line_id === line.id,
    )
    const queue = orders.filter((order) => order.open)
    // Roteiro dos produtos, mais os recursos trocados nas ordens em aberto.
    const resourceIds = new Set(
      [
        ...products.flatMap((product) => product.route),
        ...queue.flatMap((order) => order.steps),
      ].map((step) => step.resource_id),
    )
    return {
      ...line,
      products,
      queue,
      resourceIds,
      totals: statuses.map((status) => [
        status,
        orders.filter((order) => order.status === status).length,
      ]),
      lateForecast: queue.filter((order) => order.late_forecast).length,
      progress: productionProgress(queue),
    }
  })

  return result.map((line) => ({
    ...line,
    resources: store.data.resources
      .filter((resource) => line.resourceIds.has(resource.id))
      .map((resource) => ({
        ...resource,
        shared: result.some((other) => other.id !== line.id && other.resourceIds.has(resource.id)),
      })),
  }))
})
</script>

<template>
  <div class="page-heading">
    <h1>Linhas de produção</h1>
  </div>

  <section v-for="line in lines" :key="line.id" class="panel section-gap">
    <div class="panel-heading">
      <div>
        <h2>{{ line.code }} · {{ line.name }}</h2>
        <p class="muted">{{ line.products.map((product) => product.name).join(', ') }}</p>
      </div>
      <RouterLink :to="{ path: '/programacao', query: { linha: line.id } }"
        >Programar linha</RouterLink
      >
    </div>
    <div class="summary-body">
      <ul class="totals" :aria-label="`Ordens por situação: ${line.name}`">
        <li v-for="[status, total] in line.totals" :key="status">
          <StatusBadge :status="status" /> <strong>{{ total }}</strong>
        </li>
        <li>
          Previsão após a entrega <strong>{{ line.lateForecast }}</strong>
        </li>
      </ul>
      <ul class="totals" :aria-label="`Recursos: ${line.name}`">
        <li v-for="resource in line.resources" :key="resource.id">
          {{ resource.name }}
          <span v-if="resource.shared" class="muted">(compartilhado)</span>
          <StatusBadge
            v-if="resource.status !== 'disponivel'"
            :status="resourceStatusLabels[resource.status]"
          />
        </li>
      </ul>
      <div class="progress-label">
        <span
          >Ordens em aberto: {{ line.progress.produced }} de {{ line.progress.planned }} unidades
          produzidas</span
        ><strong>{{ line.progress.percent }}%</strong>
      </div>
      <progress :aria-label="`Progresso: ${line.name}`" :value="line.progress.percent" max="100" />
    </div>
    <PlanningTable :label="`Fila: ${line.name}`">
      <thead>
        <tr>
          <th>Seq.</th>
          <th>Ordem</th>
          <th>Produto e recursos</th>
          <th>Período previsto</th>
          <th>Entrega do pedido</th>
          <th>Progresso</th>
          <th>Situação e avisos</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(order, index) in line.queue" :key="order.id">
          <td>{{ index + 1 }}</td>
          <td>
            <RouterLink :to="{ path: '/ordens', query: { ordem: order.id } }">{{
              order.code
            }}</RouterLink>
          </td>
          <td class="wide-cell">
            {{ order.product.name }}
            <small class="muted delay">{{ routeText(order) }}</small>
          </td>
          <td>{{ formatDate(order.planned_start) }} – {{ formatDate(order.planned_end) }}</td>
          <td :class="{ shortage: order.late_forecast }">
            {{ order.customer_order_code ? formatDate(order.due_date) : 'Para estoque' }}
          </td>
          <td>{{ order.progress }}%</td>
          <td class="wide-cell">
            <StatusBadge :status="order.status" />
            <WarningList :warnings="order.warnings" />
          </td>
        </tr>
        <tr v-if="!line.queue.length">
          <td colspan="7" class="empty">Nenhuma ordem em aberto nesta linha.</td>
        </tr>
      </tbody>
    </PlanningTable>
  </section>
  <p v-if="!lines.length" class="panel empty">Nenhuma linha cadastrada.</p>
</template>
