<script setup>
import { computed } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import WarningList from '@/components/WarningList.vue'
import { formatDate, formatNumber, priorityLabels, resourceStatusLabels } from '@/components/format'

const store = usePlanningStore()
const statuses = ['Planejada', 'Liberada', 'Em andamento', 'Atrasada', 'Concluída', 'Cancelada']
const totals = computed(() =>
  statuses.map((status) => [
    status,
    store.data.production_orders.filter((order) => order.status === status).length,
  ]),
)
const pending = computed(() =>
  store.data.customer_orders.filter((order) => order.status === 'pendente'),
)
const withoutOrder = computed(() =>
  pending.value.filter((order) => !order.production_orders.length),
)
const late = computed(() => store.openOrders.filter((order) => order.status === 'Atrasada'))
const lateForecast = computed(() => store.openOrders.filter((order) => order.late_forecast))
const stopped = computed(() =>
  store.data.resources.filter((resource) => resource.status !== 'disponivel'),
)
const progress = computed(() => {
  const planned = store.openOrders.reduce((sum, order) => sum + order.planned_quantity, 0)
  // O excedente de uma ordem não compensa o que falta em outra.
  const produced = store.openOrders.reduce(
    (sum, order) => sum + Math.min(order.produced_quantity, order.planned_quantity),
    0,
  )
  return { planned, produced, percent: planned ? Math.floor((produced * 100) / planned) : 0 }
})
</script>

<template>
  <div class="page-heading">
    <h1>Visão geral</h1>
    <span class="muted">{{ formatDate(store.data.date) }}</span>
  </div>
  <div class="metrics">
    <div class="panel metric">
      <span>Pedidos pendentes</span><strong>{{ pending.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Ordens atrasadas</span><strong>{{ late.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Previsão após a entrega</span><strong>{{ lateForecast.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Materiais com falta</span><strong>{{ store.shortages.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Abaixo do estoque mínimo</span><strong>{{ store.belowMinimum.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Recursos parados</span><strong>{{ stopped.length }}</strong>
    </div>
  </div>

  <section class="panel section-gap">
    <div class="panel-heading"><h2>Andamento da produção</h2></div>
    <div class="summary-body">
      <ul class="totals" aria-label="Ordens por situação">
        <li v-for="[status, total] in totals" :key="status">
          <StatusBadge :status="status" /> <strong>{{ total }}</strong>
        </li>
      </ul>
      <div class="progress-label">
        <span
          >Ordens em aberto: {{ progress.produced }} de {{ progress.planned }} unidades
          produzidas</span
        ><strong>{{ progress.percent }}%</strong>
      </div>
      <progress aria-label="Progresso das ordens em aberto" :value="progress.percent" max="100" />
    </div>
  </section>

  <section class="panel section-gap">
    <div class="panel-heading">
      <h2>Programação das ordens em aberto</h2>
      <RouterLink to="/ordens">Ver ordens</RouterLink>
    </div>
    <PlanningTable label="Programação das ordens em aberto">
      <thead>
        <tr>
          <th>Seq.</th>
          <th>Ordem</th>
          <th>Produto</th>
          <th>Prioridade</th>
          <th>Período previsto</th>
          <th>Entrega do pedido</th>
          <th>Progresso</th>
          <th>Situação e avisos</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(order, index) in store.openOrders" :key="order.id">
          <td>{{ index + 1 }}</td>
          <td>
            <RouterLink :to="{ path: '/ordens', query: { ordem: order.id } }">{{
              order.code
            }}</RouterLink>
          </td>
          <td>{{ order.product.name }}</td>
          <td><StatusBadge :status="priorityLabels[order.priority]" /></td>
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
        <tr v-if="!store.openOrders.length">
          <td colspan="8" class="empty">Nenhuma ordem em aberto.</td>
        </tr>
      </tbody>
    </PlanningTable>
  </section>

  <div class="overview-grid">
    <section class="panel">
      <div class="panel-heading">
        <h2>Pedidos pendentes sem ordem</h2>
        <RouterLink to="/pedidos">Ver pedidos</RouterLink>
      </div>
      <PlanningTable label="Pedidos pendentes sem ordem">
        <thead>
          <tr>
            <th>Pedido</th>
            <th>Cliente</th>
            <th>Entrega</th>
            <th>Atendimento</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="request in withoutOrder" :key="request.id">
            <td>{{ request.code }}</td>
            <td>{{ request.customer }}</td>
            <td>{{ formatDate(request.due_date) }}</td>
            <td><StatusBadge :status="request.availability.status" /></td>
          </tr>
          <tr v-if="!withoutOrder.length">
            <td colspan="4" class="empty">Todos os pedidos pendentes têm ordem.</td>
          </tr>
        </tbody>
      </PlanningTable>
    </section>
    <section class="panel">
      <div class="panel-heading">
        <h2>Materiais que exigem atenção</h2>
        <RouterLink to="/necessidades">Ver necessidades</RouterLink>
      </div>
      <PlanningTable label="Materiais que exigem atenção">
        <thead>
          <tr>
            <th>Material</th>
            <th>Situação</th>
            <th>Falta</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="material in store.materialAlerts" :key="material.id">
            <td>{{ material.name }}</td>
            <td><StatusBadge :status="material.status" /></td>
            <td :class="{ shortage: material.shortage }">
              {{ formatNumber(material.shortage) }} {{ material.unit }}
            </td>
          </tr>
          <tr v-if="!store.materialAlerts.length">
            <td colspan="3" class="empty">Nenhum material exige atenção.</td>
          </tr>
        </tbody>
      </PlanningTable>
      <ul v-if="stopped.length" class="panel-footer totals" aria-label="Recursos parados">
        <li v-for="resource in stopped" :key="resource.id">
          {{ resource.name }} <StatusBadge :status="resourceStatusLabels[resource.status]" />
        </li>
      </ul>
    </section>
  </div>
</template>
