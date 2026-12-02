<script setup>
import { computed, reactive, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningDialog from '@/components/PlanningDialog.vue'
import { priorityLabels } from '@/components/format'

const emit = defineEmits(['close', 'created'])
const store = usePlanningStore()

const fields = reactive({
  customer: '',
  product_id: '',
  quantity: '',
  due_date: store.data.date,
  priority: 'normal',
})
const activeProducts = computed(() => store.data.products.filter((item) => item.active))
const error = ref('')

async function submit() {
  error.value = ''
  try {
    const { data } = await store.createRequest({ ...fields, customer: fields.customer.trim() })
    emit('created', data.id)
    emit('close')
  } catch (failure) {
    error.value = failure.message
  }
}
</script>

<template>
  <PlanningDialog title="Novo pedido" title-id="request-title" @close="emit('close')">
    <form class="form-body" @submit.prevent="submit">
      <label
        >Cliente
        <input v-model="fields.customer" type="text" maxlength="120" required autofocus />
      </label>
      <label
        >Produto
        <select v-model="fields.product_id" required>
          <option disabled value="">Selecione um produto</option>
          <option v-for="item in activeProducts" :key="item.id" :value="item.id">
            {{ item.code }} · {{ item.name }}
          </option>
        </select>
      </label>
      <div class="form-grid">
        <label
          >Quantidade
          <input v-model.number="fields.quantity" type="number" min="1" step="1" required />
        </label>
        <label
          >Data de entrega
          <input v-model="fields.due_date" type="date" :min="store.data.date" required />
        </label>
      </div>
      <label
        >Prioridade
        <select v-model="fields.priority">
          <option v-for="(label, value) in priorityLabels" :key="value" :value="value">
            {{ label }}
          </option>
        </select>
      </label>
      <p class="muted">
        O pedido entra como pendente, com data de hoje. Depois de salvo, a tela mostra se o estoque
        atende.
      </p>
      <p v-if="error" role="alert" class="error">{{ error }}</p>
      <div class="form-actions">
        <button class="secondary" type="button" @click="emit('close')">Fechar</button>
        <button type="submit" :disabled="store.saving">
          {{ store.saving ? 'Salvando…' : 'Salvar pedido' }}
        </button>
      </div>
    </form>
  </PlanningDialog>
</template>
