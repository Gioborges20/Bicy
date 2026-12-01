<script setup>
import { computed, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import PlanningDialog from '@/components/PlanningDialog.vue'
import StatusBadge from '@/components/StatusBadge.vue'

const store = usePlanningStore()
const showList = ref(false)
const copyMessage = ref('')
const shoppingList = computed(() =>
  store.shortages.map((item) => `${item.name} — ${item.shortage}`).join('\n'),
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
    <h1>Necessidades</h1>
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
      <span>Materiais suficientes</span
      ><strong>{{ store.data.materials.length - store.shortages.length }}</strong>
    </div>
  </div>
  <section class="panel">
    <div class="panel-heading"><h2>Necessidades de materiais</h2></div>
    <PlanningTable label="Necessidades de materiais">
      <thead>
        <tr>
          <th>Material</th>
          <th>Quantidade necessária</th>
          <th>Saldo em estoque</th>
          <th>Falta</th>
          <th>Situação</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="material in store.data.materials" :key="material.id">
          <td>{{ material.name }}</td>
          <td>{{ material.required_quantity }}</td>
          <td>{{ material.stock_quantity }}</td>
          <td :class="{ shortage: material.shortage }">{{ material.shortage }}</td>
          <td><StatusBadge :status="material.status" /></td>
        </tr>
        <tr v-if="!store.data.materials.length">
          <td colspan="5" class="empty">Nenhum material cadastrado.</td>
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
