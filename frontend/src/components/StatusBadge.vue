<script setup>
defineProps({ status: { type: String, required: true } })
const tones = {
  Atrasada: 'danger',
  'Com falta': 'danger',
  Concluída: 'success',
  Suficiente: 'success',
  'Em andamento': 'info',
}
</script>

<template>
  <span class="badge" :class="tones[status]">{{ status }}</span>
</template>
