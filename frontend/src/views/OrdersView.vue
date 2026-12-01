<script setup>
import { computed, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import { formatDate } from '@/components/format'

const store = usePlanningStore()
const selected = ref(null)
const orders = computed(() => store.data.customer_orders)
const order = computed(
  () => orders.value.find(({ id }) => id === selected.value) ?? orders.value[0],
)
</script>

<template>
  <div class="page-heading"><h1>Pedidos</h1></div>
  <div class="orders-grid">
    <section class="panel">
      <div class="panel-heading"><h2>Pedidos com saldo pendente</h2></div>
      <PlanningTable label="Pedidos pendentes">
        <thead>
          <tr>
            <th>Pedido</th>
            <th>Cliente</th>
            <th>Produto</th>
            <th>Quantidade</th>
            <th>Prazo</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="item in orders"
            :key="item.id"
            :class="{ selected: item.id === order?.id }"
            @click="selected = item.id"
          >
            <td>
              <button
                type="button"
                class="text-button"
                :aria-pressed="item.id === order?.id"
                @click="selected = item.id"
              >
                {{ item.code }}
              </button>
            </td>
            <td>{{ item.customer }}</td>
            <td>{{ item.product.name }}</td>
            <td>{{ item.remaining_quantity }} de {{ item.quantity }}</td>
            <td>{{ formatDate(item.due_date) }}</td>
          </tr>
          <tr v-if="!orders.length">
            <td colspan="5" class="empty">Nenhum pedido pendente.</td>
          </tr>
        </tbody>
      </PlanningTable>
    </section>
    <section v-if="order" class="panel">
      <div class="panel-heading">
        <div>
          <h2>Estrutura do produto</h2>
          <p class="muted">{{ order.product.name }}</p>
        </div>
      </div>
      <PlanningTable label="Materiais por bicicleta">
        <thead>
          <tr>
            <th>Material</th>
            <th>Por bicicleta</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="material in order.product.materials" :key="material.id">
            <td>{{ material.name }}</td>
            <td>{{ material.quantity_per_unit }}</td>
          </tr>
          <tr v-if="!order.product.materials.length">
            <td colspan="2" class="empty">Nenhum material cadastrado.</td>
          </tr>
        </tbody>
      </PlanningTable>
      <div class="panel-footer">
        <RouterLink
          v-for="linked in order.production_orders"
          :key="linked.id"
          class="button secondary"
          :to="{ path: '/ordens', query: { ordem: linked.id } }"
          >Consultar {{ linked.code }}</RouterLink
        >
        <RouterLink class="button" :to="{ path: '/ordens', query: { pedido: order.id } }"
          >Nova ordem para o pedido</RouterLink
        >
      </div>
    </section>
  </div>
</template>
