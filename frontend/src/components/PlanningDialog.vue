<script setup>
import { onMounted, ref } from 'vue'

defineProps({ title: { type: String, required: true }, titleId: { type: String, required: true } })
defineEmits(['close'])
const dialog = ref(null)
onMounted(() => dialog.value.showModal())
</script>

<template>
  <dialog ref="dialog" :aria-labelledby="titleId" @close="$emit('close')">
    <div class="dialog-heading">
      <h2 :id="titleId">{{ title }}</h2>
      <button
        type="button"
        class="icon-button secondary"
        aria-label="Fechar"
        @click="dialog.close()"
      >
        ×
      </button>
    </div>
    <slot />
  </dialog>
</template>
