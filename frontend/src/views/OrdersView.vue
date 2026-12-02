<script setup>
import { computed, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import ProductStructure from '@/components/ProductStructure.vue'
import RequestForm from '@/components/RequestForm.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDate, priorityLabels, requestStatusLabels } from '@/components/format'

const store = usePlanningStore()
const status = ref('pendente')
const selected = ref(null)
const creating = ref(false)

// O pedido novo é pendente: mostra a lista de pendentes já com ele selecionado.
function showCreated(id) {
  status.value = 'pendente'
  selected.value = id
}
const orders = computed(() =>
  store.data.customer_orders.filter((order) => !status.value || order.status === status.value),
)
const order = computed(
  () => orders.value.find(({ id }) => id === selected.value) ?? orders.value[0],
)
</script>

<template>
  <div class="page-heading">
    <h1>Pedidos</h1>
    <div class="page-actions">
      <label class="inline-filter"
        >Situação
        <select v-model="status">
          <option v-for="(label, value) in requestStatusLabels" :key="value" :value="value">
            {{ label }}
          </option>
          <option value="">Todas</option>
        </select>
      </label>
      <button type="button" @click="creating = true">Novo pedido</button>
    </div>
  </div>
  <section class="panel section-gap">
    <PlanningTable label="Pedidos">
      <thead>
        <tr>
          <th>Pedido</th>
          <th>Cliente</th>
          <th>Produto</th>
          <th>Quantidade</th>
          <th>Saldo</th>
          <th>Entrega</th>
          <th>Prioridade</th>
          <th>Situação</th>
          <th>Atendimento</th>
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
          <td>{{ item.quantity }}</td>
          <td>{{ item.open ? item.remaining_quantity : '—' }}</td>
          <td>{{ formatDate(item.due_date) }}</td>
          <td><StatusBadge :status="priorityLabels[item.priority]" /></td>
          <td><StatusBadge :status="requestStatusLabels[item.status]" /></td>
          <td>
            <template v-if="item.availability">
              <StatusBadge :status="item.availability.status" />
              <small v-if="item.availability.missing.length" class="shortage delay">
                {{ item.availability.missing.join(', ') }}
              </small>
            </template>
            <span v-else>—</span>
          </td>
        </tr>
        <tr v-if="!orders.length">
          <td colspan="9" class="empty">Nenhum pedido nesta situação.</td>
        </tr>
      </tbody>
    </PlanningTable>
    <p class="panel-footer muted">
      O atendimento avalia cada pedido isoladamente contra o saldo livre do estoque.
    </p>
  </section>
  <section v-if="order" class="panel">
    <div class="panel-heading">
      <div>
        <h2>Estrutura do produto · {{ order.code }}</h2>
        <p class="muted">{{ order.product.name }}</p>
      </div>
    </div>
    <ProductStructure :product-id="order.product.id" />
    <div v-if="order.production_orders.length || order.open" class="panel-footer">
      <RouterLink
        v-for="linked in order.production_orders"
        :key="linked.id"
        class="button secondary"
        :to="{ path: '/ordens', query: { ordem: linked.id } }"
        >Consultar {{ linked.code }}</RouterLink
      >
      <RouterLink
        v-if="order.open"
        class="button"
        :to="{ path: '/ordens', query: { pedido: order.id } }"
        >Nova ordem para o pedido</RouterLink
      >
    </div>
  </section>
  <RequestForm v-if="creating" @created="showCreated" @close="creating = false" />
</template>
