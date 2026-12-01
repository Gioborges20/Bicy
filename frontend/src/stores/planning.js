import { defineStore } from 'pinia'
import { getPlanning, saveOrder, saveSequence } from '@/services/planning'

export const usePlanningStore = defineStore('planning', {
  state: () => ({ data: null, loading: false, error: '', saving: false }),
  getters: {
    openOrders: ({ data }) =>
      data?.production_orders.filter((order) => order.remaining_quantity > 0) ?? [],
    shortages: ({ data }) => data?.materials.filter((material) => material.shortage > 0) ?? [],
  },
  actions: {
    async load() {
      this.loading = true
      this.error = ''
      try {
        this.data = await getPlanning()
      } catch (error) {
        this.error = error.message
      } finally {
        this.loading = false
      }
    },
    async change(action) {
      this.saving = true
      try {
        await action()
        await this.load()
      } catch (error) {
        if (error.status === 409) await this.load()
        throw error
      } finally {
        this.saving = false
      }
    },
    saveOrder(id, values) {
      return this.change(() => saveOrder(id, values))
    },
    reorder(previous, next, date) {
      return this.change(() => saveSequence(previous, next, date))
    },
  },
})
