<script setup>
import { onMounted, ref, watchEffect } from 'vue'
import { usePlanningStore } from '@/stores/planning'

const store = usePlanningStore()
const tabs = [
  ['/', 'Visão geral'],
  ['/pedidos', 'Pedidos'],
  ['/produtos', 'Produtos'],
  ['/necessidades', 'Necessidades'],
  ['/ordens', 'Ordens'],
  ['/programacao', 'Programação'],
  ['/linhas', 'Linhas'],
]
onMounted(() => store.load())

// sem escolha salva, segue o tema do sistema
const dark = ref(
  localStorage.theme
    ? localStorage.theme === 'dark'
    : matchMedia('(prefers-color-scheme: dark)').matches,
)
watchEffect(() => (document.documentElement.dataset.theme = dark.value ? 'dark' : 'light'))
function toggleTheme() {
  dark.value = !dark.value
  localStorage.theme = dark.value ? 'dark' : 'light'
}
</script>

<template>
  <header class="topbar">
    <div class="topbar-inner">
      <RouterLink class="brand" to="/">
        <span class="brand-icon" aria-hidden="true">
          <svg
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.6"
          >
            <circle cx="5" cy="16" r="3.5" />
            <circle cx="19" cy="16" r="3.5" />
            <path
              d="M5 16l4-7 4 7H5m8 0 4-9h-3m3 0 2 9M7 9h4"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
        </span>
        <span>Bicyclo <span class="brand-company">· Vai de Bicy</span></span>
      </RouterLink>
      <nav aria-label="Navegação principal">
        <RouterLink v-for="[path, label] in tabs" :key="path" :to="path">{{ label }}</RouterLink>
      </nav>
      <button type="button" class="theme-toggle" :aria-pressed="dark" @click="toggleTheme">
        Modo escuro
      </button>
    </div>
  </header>
  <main id="conteudo" class="page">
    <p v-if="store.loading && !store.data" role="status" class="panel empty">
      Carregando planejamento…
    </p>
    <div v-if="store.error" role="alert" class="panel error retry">
      <span>{{ store.error }}</span>
      <button type="button" :disabled="store.loading" @click="store.load()">
        Tentar novamente
      </button>
    </div>
    <RouterView v-if="store.data" />
  </main>
</template>
