import { createRouter, createWebHistory } from 'vue-router'
import OverviewView from '@/views/OverviewView.vue'
import OrdersView from '@/views/OrdersView.vue'
import RequirementsView from '@/views/RequirementsView.vue'
import ProductionView from '@/views/ProductionView.vue'
import ScheduleView from '@/views/ScheduleView.vue'
import ProductsView from '@/views/ProductsView.vue'
import LinesView from '@/views/LinesView.vue'

export default createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', component: OverviewView },
    { path: '/pedidos', component: OrdersView },
    { path: '/produtos', component: ProductsView },
    { path: '/necessidades', component: RequirementsView },
    { path: '/ordens', component: ProductionView },
    { path: '/programacao', component: ScheduleView },
    { path: '/linhas', component: LinesView },
  ],
})
