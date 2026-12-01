<script setup>
defineProps({ status: { type: String, required: true } })
const tones = {
  Atrasada: 'danger',
  'Com falta': 'danger',
  'Falta de material': 'danger',
  'Em manutenção': 'danger',
  Inativo: 'danger',
  'Abaixo do mínimo': 'warning',
  Alta: 'warning',
  Concluída: 'success',
  Suficiente: 'success',
  Atendível: 'success',
  Atendido: 'success',
  Disponível: 'success',
  'Em andamento': 'info',
  'Em produção': 'info',
  Liberada: 'info',
  'Material reservado': 'info',
}
</script>

<template>
  <span class="badge" :class="tones[status]">{{ status }}</span>
</template>
