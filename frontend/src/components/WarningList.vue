<script setup>
defineProps({ warnings: { type: Array, required: true } })
</script>

<template>
  <ul v-if="warnings.length" class="warnings">
    <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
  </ul>
</template>
