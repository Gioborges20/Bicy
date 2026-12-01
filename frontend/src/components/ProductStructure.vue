<script setup>
import { computed } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import PlanningTable from '@/components/PlanningTable.vue'
import { formatNumber, materialTypeLabels } from '@/components/format'

const props = defineProps({ productId: { type: Number, required: true } })
const store = usePlanningStore()
const product = computed(() => store.data.products.find(({ id }) => id === props.productId))

function resourceName(id) {
  return store.data.resources.find((resource) => resource.id === id)?.name ?? '—'
}
</script>

<template>
  <template v-if="product">
    <PlanningTable :label="`Materiais de ${product.name}`">
      <thead>
        <tr>
          <th>Material</th>
          <th>Tipo</th>
          <th>Por {{ product.unit }}</th>
          <th>Perda</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="material in product.materials" :key="material.id">
          <td>{{ material.name }}</td>
          <td>{{ materialTypeLabels[material.type] }}</td>
          <td>{{ formatNumber(material.quantity_per_unit) }} {{ material.unit }}</td>
          <td>{{ formatNumber(material.loss_percent) }}%</td>
        </tr>
        <tr v-if="!product.materials.length">
          <td colspan="4" class="empty">Nenhum material cadastrado.</td>
        </tr>
      </tbody>
    </PlanningTable>
    <PlanningTable :label="`Roteiro de ${product.name}`">
      <thead>
        <tr>
          <th>Etapa</th>
          <th>Recurso</th>
          <th>Minutos por {{ product.unit }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="step in product.route" :key="step.sequence">
          <td>{{ step.sequence }}</td>
          <td>{{ resourceName(step.resource_id) }}</td>
          <td>{{ formatNumber(step.unit_time_min) }}</td>
        </tr>
        <tr v-if="!product.route.length">
          <td colspan="3" class="empty">Nenhum roteiro cadastrado.</td>
        </tr>
      </tbody>
    </PlanningTable>
  </template>
</template>
