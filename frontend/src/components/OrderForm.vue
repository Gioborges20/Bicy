<script setup>
import { computed, reactive, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningDialog from '@/components/PlanningDialog.vue'

const props = defineProps({
  order: { type: Object, default: null },
  initialCustomer: { type: Number, default: null },
})
const emit = defineEmits(['close'])
const store = usePlanningStore()
const available = computed(() =>
  store.data.customer_orders.filter((order) => !order.production_order_id),
)
const fields = reactive({
  customer_order_id: props.initialCustomer ?? '',
  production_resource_id: props.order?.production_resource_id ?? '',
  planned_start: props.order?.planned_start ?? store.data.date,
  planned_end: props.order?.planned_end ?? store.data.date,
  produced_quantity: props.order?.produced_quantity ?? 0,
})
const selected = computed(() => available.value.find(({ id }) => id === fields.customer_order_id))
const error = ref('')
const conflict = ref(false)

async function submit() {
  error.value = ''
  const { customer_order_id, produced_quantity, ...plan } = fields
  const values = props.order
    ? { ...plan, produced_quantity, version: props.order.version }
    : { ...plan, customer_order_id }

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
    :title="order ? `Editar ${order.code}` : 'Nova ordem'"
    title-id="order-title"
    @close="emit('close')"
  >
    <form class="form-body" @submit.prevent="submit">
      <label v-if="!order"
        >Pedido
        <select v-model="fields.customer_order_id" required>
          <option disabled value="">Selecione um pedido</option>
          <option v-for="item in available" :key="item.id" :value="item.id">
            {{ item.code }} · {{ item.customer }}
          </option>
        </select>
      </label>
      <p v-if="!order && !available.length" class="muted">
        Nenhum pedido disponível para planejar.
      </p>
      <div v-if="order || selected" class="form-summary">
        <div>
          <span>Produto</span><strong>{{ (order || selected).product.name }}</strong>
        </div>
        <div>
          <span>Quantidade planejada</span
          ><strong>{{ order?.planned_quantity ?? selected?.quantity }}</strong>
        </div>
      </div>
      <label
        >Recurso
        <select v-model="fields.production_resource_id" required>
          <option disabled value="">Selecione um recurso</option>
          <option v-for="resource in store.data.resources" :key="resource.id" :value="resource.id">
            {{ resource.name }}
          </option>
        </select>
      </label>
      <div class="form-grid">
        <label>Início previsto<input v-model="fields.planned_start" type="date" required /></label>
        <label
          >Término previsto<input
            v-model="fields.planned_end"
            type="date"
            :min="fields.planned_start"
            required
        /></label>
      </div>
      <label v-if="order"
        >Quantidade produzida
        <input
          v-model.number="fields.produced_quantity"
          type="number"
          min="0"
          :max="order.planned_quantity"
          step="1"
          required
        />
      </label>
      <p v-if="error" role="alert" class="error">{{ error }}</p>
      <div class="form-actions">
        <button class="secondary" type="button" @click="emit('close')">Cancelar</button>
        <button type="submit" :disabled="store.saving || conflict || (!order && !selected)">
          {{ store.saving ? 'Salvando…' : 'Salvar ordem' }}
        </button>
      </div>
    </form>
  </PlanningDialog>
</template>
