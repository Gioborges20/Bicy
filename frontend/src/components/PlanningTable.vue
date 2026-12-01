<script setup>
defineProps({ label: { type: String, required: true } })
</script>

<template>
  <div class="table-wrap" tabindex="0" role="region" :aria-label="label">
    <table :aria-label="label">
      <slot />
    </table>
  </div>
</template>
