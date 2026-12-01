<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningDialog from '@/components/PlanningDialog.vue'

const props = defineProps({
  order: { type: Object, default: null },
  initialCustomer: { type: Number, default: null },
})
const emit = defineEmits(['close'])
const store = usePlanningStore()
const STOCK = 'stock'
const fields = reactive({
  customer_order_id: props.initialCustomer ?? '',
  product_id: '',
  planned_quantity: '',
  production_resource_id: props.order?.production_resource_id ?? '',
  planned_start: props.order?.planned_start ?? store.data.date,
  planned_end: props.order?.planned_end ?? store.data.date,
  produced_quantity: props.order?.produced_quantity ?? 0,
  conclude: false,
})
const closed = computed(() => props.order !== null && !props.order.open)
const forStock = computed(() => fields.customer_order_id === STOCK)
const selected = computed(() =>
  store.data.customer_orders.find(({ id }) => id === fields.customer_order_id),
)
const product = computed(() =>
  forStock.value
    ? store.data.products.find(({ id }) => id === fields.product_id)
    : selected.value?.product,
)

// Sugere o saldo do pedido ainda sem ordem em aberto, respeitando o lote mínimo.
watch(
  product,
  (value) => {
    if (!value) return
    const planned = store.openOrders
      .filter((order) => order.customer_order_id === selected.value?.id)
      .reduce((total, order) => total + order.remaining_quantity, 0)
    const missing = selected.value ? selected.value.remaining_quantity - planned : 0
    fields.planned_quantity = Math.max(missing, value.min_lot)
  },
  { immediate: true },
)

const error = ref('')
const conflict = ref(false)

async function submit() {
  error.value = ''
  const { customer_order_id, product_id, planned_quantity, produced_quantity, conclude, ...plan } =
    fields
  const values = props.order
    ? { ...plan, produced_quantity, conclude, version: props.order.version }
    : {
        ...plan,
        planned_quantity,
        ...(forStock.value ? { product_id } : { customer_order_id }),
      }

  try {
    await store.saveOrder(props.order?.id, values)
    emit('close')
  } catch (failure) {
    conflict.value = failure.status === 409
    error.value = conflict.value
      ? 'Esta ordem mudou. Feche e reabra a edição para consultar os valores atuais.'
      : failure.message
  }
}
</script>

<template>
  <PlanningDialog
    :title="order ? `${closed ? 'Consultar' : 'Editar'} ${order.code}` : 'Nova ordem'"
    title-id="order-title"
    @close="emit('close')"
  >
    <form class="form-body" @submit.prevent="submit">
      <template v-if="!order">
        <label
          >Pedido
          <select v-model="fields.customer_order_id" required>
            <option disabled value="">Selecione um pedido</option>
            <option value="stock">Ordem para estoque (sem pedido)</option>
            <option v-for="item in store.data.customer_orders" :key="item.id" :value="item.id">
              {{ item.code }} · {{ item.customer }}
            </option>
          </select>
        </label>
        <label v-if="forStock"
          >Produto
          <select v-model="fields.product_id" required>
            <option disabled value="">Selecione um produto</option>
            <option v-for="item in store.data.products" :key="item.id" :value="item.id">
              {{ item.name }}
            </option>
          </select>
        </label>
        <label v-if="product"
          >Quantidade planejada (lote mínimo: {{ product.min_lot }})
          <input
            v-model.number="fields.planned_quantity"
            type="number"
            :min="product.min_lot"
            step="1"
            required
          />
        </label>
      </template>
      <div v-if="order || product" class="form-summary">
        <div>
          <span>Produto</span><strong>{{ order?.product.name ?? product.name }}</strong>
        </div>
        <div v-if="order">
          <span>Quantidade planejada</span><strong>{{ order.planned_quantity }}</strong>
        </div>
      </div>
      <p v-if="order?.notes" class="muted">Observação: {{ order.notes }}</p>
      <label
        >Recurso
        <select v-model="fields.production_resource_id" :disabled="closed" required>
          <option disabled value="">Selecione um recurso</option>
          <option v-for="resource in store.data.resources" :key="resource.id" :value="resource.id">
            {{ resource.name }}
          </option>
        </select>
      </label>
      <div class="form-grid">
        <label
          >Início previsto<input
            v-model="fields.planned_start"
            type="date"
            :disabled="closed"
            required
        /></label>
        <label
          >Término previsto<input
            v-model="fields.planned_end"
            type="date"
            :min="fields.planned_start"
            :disabled="closed"
            required
        /></label>
      </div>
      <label v-if="order"
        >Quantidade produzida
        <input
          v-model.number="fields.produced_quantity"
          type="number"
          min="0"
          step="1"
          :disabled="closed"
          required
        />
      </label>
      <label v-if="order && !closed" class="inline-filter">
        <input v-model="fields.conclude" type="checkbox" />
        Concluir ordem (não permite novas alterações)
      </label>
      <p v-if="error" role="alert" class="error">{{ error }}</p>
      <div class="form-actions">
        <button class="secondary" type="button" @click="emit('close')">Cancelar</button>
        <button
          v-if="!closed"
          type="submit"
          :disabled="store.saving || conflict || (!order && !product)"
        >
          {{ store.saving ? 'Salvando…' : 'Salvar ordem' }}
        </button>
      </div>
    </form>
  </PlanningDialog>
</template>
