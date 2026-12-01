<script setup>
import { computed, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import PlanningDialog from '@/components/PlanningDialog.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatNumber } from '@/components/format'

const store = usePlanningStore()
const showList = ref(false)
const copyMessage = ref('')
const shoppingList = computed(() =>
  store.shortages
    .map(
      (item) =>
        `${item.name} — ${formatNumber(item.shortage)} ${item.unit}` +
        (item.lead_time_days === null ? '' : ` (reposição em ${item.lead_time_days} dias)`),
    )
    .join('\n'),
)

function openList() {
  copyMessage.value = ''
  showList.value = true
}

async function copyList() {
  try {
    await navigator.clipboard.writeText(shoppingList.value)
    copyMessage.value = 'Lista copiada.'
  } catch {
    copyMessage.value = 'Selecione o texto da lista para copiar manualmente.'
  }
}
</script>

<template>
  <div class="page-heading">
    <h1>Necessidades e estoque</h1>
    <button type="button" @click="openList">Gerar lista de compras</button>
  </div>
  <div class="metrics">
    <div class="panel metric">
      <span>Materiais analisados</span><strong>{{ store.data.materials.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Materiais com falta</span><strong>{{ store.shortages.length }}</strong>
    </div>
    <div class="panel metric">
      <span>Abaixo do estoque mínimo</span><strong>{{ store.belowMinimum.length }}</strong>
    </div>
  </div>
  <section class="panel">
    <div class="panel-heading">
      <div>
        <h2>Necessidades de materiais</h2>
        <p class="muted">
          A necessidade soma ordens planejadas e saldos de pedidos ainda sem ordem, já com a perda.
          Ordens liberadas e em produção estão na coluna Reservado.
        </p>
      </div>
    </div>
    <PlanningTable label="Necessidades de materiais">
      <thead>
        <tr>
          <th>Material</th>
          <th>Un.</th>
          <th>Necessidade</th>
          <th>Disponível</th>
          <th>Reservado</th>
          <th>Saldo livre</th>
          <th>Mínimo</th>
          <th>Falta</th>
          <th>Situação</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="material in store.data.materials" :key="material.id">
          <td>{{ material.name }}</td>
          <td>{{ material.unit }}</td>
          <td>{{ formatNumber(material.required_quantity) }}</td>
          <td>{{ formatNumber(material.stock_quantity) }}</td>
          <td>{{ formatNumber(material.reserved_quantity) }}</td>
          <td>{{ formatNumber(material.free_quantity) }}</td>
          <td>{{ formatNumber(material.minimum_stock) }}</td>
          <td :class="{ shortage: material.shortage }">{{ formatNumber(material.shortage) }}</td>
          <td>
            <StatusBadge :status="material.status" />
            <StatusBadge
              v-if="material.shortage && material.below_minimum"
              status="Abaixo do mínimo"
            />
          </td>
        </tr>
        <tr v-if="!store.data.materials.length">
          <td colspan="9" class="empty">Nenhum material cadastrado.</td>
        </tr>
      </tbody>
    </PlanningTable>
  </section>
  <PlanningDialog
    v-if="showList"
    title="Lista de compras"
    title-id="shopping-title"
    @close="showList = false"
  >
    <div v-if="store.shortages.length" class="form-body">
      <label
        >Materiais e quantidades em falta<textarea :value="shoppingList" rows="7" readonly />
      </label>
      <p v-if="copyMessage" role="status">{{ copyMessage }}</p>
      <div class="form-actions"><button type="button" @click="copyList">Copiar lista</button></div>
    </div>
    <p v-else class="empty">Nenhum material em falta.</p>
  </PlanningDialog>
</template>
