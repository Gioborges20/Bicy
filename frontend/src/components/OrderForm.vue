<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningDialog from '@/components/PlanningDialog.vue'
import WarningList from '@/components/WarningList.vue'
import { formatDate, priorityLabels, resourceStatusLabels } from '@/components/format'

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
  priority: props.order?.priority ?? 'normal',
  step_resource_ids: props.order?.steps.map((step) => step.resource_id) ?? [],
  planned_start: props.order?.planned_start ?? store.data.date,
  planned_end: props.order?.planned_end ?? store.data.date,
  produced_quantity: props.order?.produced_quantity ?? 0,
  notes: props.order?.notes ?? '',
  action: '',
  completed_at: store.data.date,
})
const closed = computed(() => props.order !== null && !props.order.open)
const openRequests = computed(() => store.data.customer_orders.filter((order) => order.open))
const activeProducts = computed(() => store.data.products.filter((item) => item.active))
const forStock = computed(() => fields.customer_order_id === STOCK)
const selected = computed(() =>
  openRequests.value.find(({ id }) => id === fields.customer_order_id),
)
const product = computed(() => {
  const id = forStock.value ? fields.product_id : selected.value?.product.id
  return store.data.products.find((item) => item.id === id)
})
const steps = computed(() => props.order?.steps ?? product.value?.route ?? [])
const canRelease = computed(
  () => props.order?.stored_status === 'planejada' && fields.produced_quantity === 0,
)

// Ao escolher o pedido ou o produto, sugere quantidade, prioridade e os recursos do roteiro.
watch(
  () => [product.value?.id, selected.value?.id],
  () => {
    if (props.order || !product.value) return
    fields.planned_quantity = Math.max(
      selected.value?.unplanned_quantity ?? 0,
      product.value.min_lot,
    )
    fields.priority = selected.value?.priority ?? 'normal'
    fields.step_resource_ids = product.value.route.map((step) => step.resource_id)
  },
  { immediate: true },
)

const error = ref('')
const conflict = ref(false)

async function submit() {
  error.value = ''
  const plan = {
    priority: fields.priority,
    step_resource_ids: fields.step_resource_ids,
    planned_start: fields.planned_start,
    planned_end: fields.planned_end,
  }
  if (!plan.step_resource_ids.length) delete plan.step_resource_ids

  const values = props.order
    ? {
        ...plan,
        produced_quantity: fields.produced_quantity,
        notes: fields.notes || null,
        action: fields.action || null,
        completed_at: fields.action === 'conclude' ? fields.completed_at : null,
        version: props.order.version,
      }
    : {
        ...plan,
        planned_quantity: fields.planned_quantity,
        ...(forStock.value
          ? { product_id: fields.product_id }
          : { customer_order_id: fields.customer_order_id }),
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
            <option v-for="item in openRequests" :key="item.id" :value="item.id">
              {{ item.code }} · {{ item.customer }}
            </option>
          </select>
        </label>
        <label v-if="forStock"
          >Produto
          <select v-model="fields.product_id" required>
            <option disabled value="">Selecione um produto</option>
            <option v-for="item in activeProducts" :key="item.id" :value="item.id">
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
        <div v-if="order">
          <span>Pedido</span
          ><strong>{{
            order.customer_order_code
              ? `${order.customer_order_code} · entrega ${formatDate(order.due_date)}`
              : 'Para estoque'
          }}</strong>
        </div>
        <div v-if="order">
          <span>Situação</span><strong>{{ order.status }}</strong>
        </div>
        <div v-if="order?.completed_at">
          <span>Concluída em</span><strong>{{ formatDate(order.completed_at) }}</strong>
        </div>
      </div>
      <WarningList v-if="order" :warnings="order.warnings" />
      <label
        >Prioridade
        <select v-model="fields.priority" :disabled="closed">
          <option v-for="(label, value) in priorityLabels" :key="value" :value="value">
            {{ label }}
          </option>
        </select>
      </label>
      <label v-for="(step, index) in steps" :key="step.sequence"
        >Recurso da etapa {{ step.sequence }}
        <select v-model="fields.step_resource_ids[index]" :disabled="closed" required>
          <option v-for="resource in store.data.resources" :key="resource.id" :value="resource.id">
            {{ resource.name
            }}{{
              resource.status === 'disponivel'
                ? ''
                : ` (${resourceStatusLabels[resource.status].toLowerCase()})`
            }}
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
      <template v-if="order">
        <label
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
        <label
          >Observação
          <textarea v-model="fields.notes" rows="2" maxlength="500" :disabled="closed" />
        </label>
      </template>
      <template v-if="order && !closed">
        <label
          >Ação
          <select v-model="fields.action">
            <option value="">Apenas salvar</option>
            <option v-if="canRelease" value="release">Liberar ordem (reserva o material)</option>
            <option value="conclude">Concluir ordem</option>
            <option value="cancel">Cancelar ordem</option>
          </select>
        </label>
        <label v-if="fields.action === 'conclude'"
          >Data de conclusão
          <input
            v-model="fields.completed_at"
            type="date"
            :min="order.issued_at"
            :max="store.data.date"
            required
          />
        </label>
        <p v-if="fields.action === 'conclude' || fields.action === 'cancel'" class="muted">
          Depois disso a ordem não pode mais ser alterada.
        </p>
      </template>
      <p v-if="error" role="alert" class="error">{{ error }}</p>
      <div class="form-actions">
        <button class="secondary" type="button" @click="emit('close')">Fechar</button>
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
