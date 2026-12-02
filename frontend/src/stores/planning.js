import { defineStore } from 'pinia'
import { createRequest, getPlanning, saveOrder, saveSequence } from '@/services/planning'

export const usePlanningStore = defineStore('planning', {
  state: () => ({ data: null, loading: false, error: '', saving: false }),
  getters: {
    openOrders: ({ data }) => data?.production_orders.filter((order) => order.open) ?? [],
    shortages: ({ data }) => data?.materials.filter((material) => material.shortage > 0) ?? [],
    belowMinimum: ({ data }) => data?.materials.filter((material) => material.below_minimum) ?? [],
    materialAlerts: ({ data }) =>
      data?.materials.filter((material) => material.shortage > 0 || material.below_minimum) ?? [],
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
        const result = await action()
        await this.load()
        return result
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
    createRequest(values) {
      return this.change(() => createRequest(values))
    },
    reorder(previous, next, date, lineId) {
      return this.change(() => saveSequence(previous, next, date, lineId))
    },
  },
})
