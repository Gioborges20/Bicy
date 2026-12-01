<script setup>
import { computed } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDate } from '@/components/format'

const store = usePlanningStore()
const deadlines = computed(() =>
  [...store.openOrders].sort((a, b) =>
    (a.due_date ?? a.planned_end).localeCompare(b.due_date ?? b.planned_end),
  ),
)
</script>

<template>
  <div class="page-heading">
    <h1>Visão geral</h1>
    <span class="muted">{{ formatDate(store.data.date) }}</span>
  </div>
  <div class="metrics">
    <div class="panel metric">
      <span>Pedidos pendentes</span><strong>{{ store.data.customer_orders.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Ordens atrasadas</span
      ><strong>{{ store.openOrders.filter((order) => order.status === 'Atrasada').length }}</strong>
    </div>
    <div class="panel metric">
      <span>Materiais com falta</span><strong>{{ store.shortages.length }}</strong>
    </div>
  </div>
  <div class="overview-grid">
    <section class="panel">
      <div class="panel-heading">
        <h2>Prazos das ordens em aberto</h2>
        <RouterLink to="/ordens">Ver ordens</RouterLink>
      </div>
      <PlanningTable label="Prazos das ordens em aberto">
        <thead>
          <tr>
            <th>Ordem</th>
            <th>Produto</th>
            <th>Prazo</th>
            <th>Situação</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="order in deadlines" :key="order.id">
            <td>
              <RouterLink :to="{ path: '/ordens', query: { ordem: order.id } }">{{
                order.code
              }}</RouterLink>
            </td>
            <td>{{ order.product.name }}</td>
            <td>{{ formatDate(order.due_date) }}</td>
            <td><StatusBadge :status="order.status" /></td>
          </tr>
          <tr v-if="!deadlines.length">
            <td colspan="4" class="empty">Nenhuma ordem em aberto.</td>
          </tr>
        </tbody>
      </PlanningTable>
    </section>
    <section class="panel">
      <div class="panel-heading">
        <h2>Materiais em falta</h2>
        <RouterLink to="/necessidades">Ver necessidades</RouterLink>
      </div>
      <PlanningTable label="Materiais em falta">
        <thead>
          <tr>
            <th>Material</th>
            <th>Falta</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="material in store.shortages" :key="material.id">
            <td>{{ material.name }}</td>
            <td class="shortage">{{ material.shortage }}</td>
          </tr>
          <tr v-if="!store.shortages.length">
            <td colspan="2" class="empty">Nenhum material em falta.</td>
          </tr>
        </tbody>
      </PlanningTable>
    </section>
  </div>
</template>
