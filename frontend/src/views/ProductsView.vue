<script setup>
import { computed, ref } from 'vue'
import { usePlanningStore } from '@/stores/planning'
import ProductStructure from '@/components/ProductStructure.vue'

const store = usePlanningStore()
const selected = ref(null)
const product = computed(
  () => store.data.products.find(({ id }) => id === selected.value) ?? store.data.products[0],
)
</script>

<template>
  <div class="page-heading">
    <h1>Produtos</h1>
    <label class="inline-filter"
      >Produto
      <select :value="product?.id" @change="selected = Number($event.target.value)">
        <option v-for="item in store.data.products" :key="item.id" :value="item.id">
          {{ item.code }} · {{ item.name }}
        </option>
      </select>
    </label>
  </div>
  <section v-if="product" class="panel">
    <div class="panel-heading">
      <div>
        <h2>Estrutura e roteiro</h2>
        <p class="muted">
          {{ product.name }} · unidade {{ product.unit }} · lote mínimo {{ product.min_lot }}
          <span v-if="!product.active"> · fora de linha</span>
        </p>
      </div>
    </div>
    <ProductStructure :product-id="product.id" />
  </section>
  <p v-else class="panel empty">Nenhum produto cadastrado.</p>
</template>
