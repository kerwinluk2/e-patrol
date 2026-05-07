import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../lib/api'
import { queueOfflineOperation, cachePatrolInstance, getCachedPatrolInstance } from '../lib/db'

export const usePatrolStore = defineStore('patrol', () => {
  const routes = ref([])
  const currentInstance = ref(null)
  const isOnline = ref(navigator.onLine)

  window.addEventListener('online', () => { isOnline.value = true })
  window.addEventListener('offline', () => { isOnline.value = false })

  async function fetchRoutes() {
    try {
      const { data } = await api.get('/patrol-routes')
      routes.value = data
      return data
    } catch (e) {
      console.warn('Offline - using cached routes')
      const { getCachedRoutes } = await import('../lib/db')
      return await getCachedRoutes()
    }
  }

  async function startPatrol(routeId) {
    try {
      const { data } = await api.post('/patrol-instances', { route_id: routeId })
      currentInstance.value = data
      await cachePatrolInstance(data)
      return data
    } catch (e) {
      // Queue for offline
      const op = { type: 'start_patrol', route_id: routeId, status: 'pending' }
      await queueOfflineOperation(op)
      throw new Error('Offline - patrol start queued')
    }
  }

  async function getPatrolInstance(id) {
    try {
      const { data } = await api.get(`/patrol-instances/${id}`)
      currentInstance.value = data
      await cachePatrolInstance(data)
      return data
    } catch (e) {
      return await getCachedPatrolInstance(id)
    }
  }

  async function verifyCheckpoint(instanceId, pointId, payload = {}) {
    try {
      const { data } = await api.post('/checkpoints/verify', {
        patrol_instance_id: instanceId,
        patrol_point_id: pointId,
        ...payload
      })
      if (currentInstance.value?.id === instanceId) {
        currentInstance.value = data.patrol_instance || currentInstance.value
      }
      return data
    } catch (e) {
      await queueOfflineOperation({
        type: 'verify_checkpoint',
        patrol_instance_id: instanceId,
        patrol_point_id: pointId,
        ...payload
      })
      if (currentInstance.value?.id === instanceId) {
         const cp = currentInstance.value.checkpoints.find(c => c.patrol_point_id === pointId)
         if (cp) {
             cp.status = 'ON_TIME'
             cp.checkin_time = new Date().toISOString()
         }
         await cachePatrolInstance(currentInstance.value)
      }
      throw new Error('Offline - checkpoint queued')
    }
  }

  async function skipPoint(instanceId, pointId, reasonCode, reasonText) {
    try {
      const { data } = await api.post(`/patrol-points/${pointId}/skip`, {
        patrol_instance_id: instanceId,
        skip_reason_code: reasonCode,
        skip_reason_text: reasonText
      })
      if (currentInstance.value?.id === instanceId) {
        currentInstance.value = data.patrol_instance || currentInstance.value
      }
      return data
    } catch (e) {
      await queueOfflineOperation({
        type: 'skip_point',
        patrol_instance_id: instanceId,
        patrol_point_id: pointId,
        skip_reason_code: reasonCode,
        skip_reason_text: reasonText
      })
      if (currentInstance.value?.id === instanceId) {
         const cp = currentInstance.value.checkpoints.find(c => c.patrol_point_id === pointId)
         if (cp) {
             cp.status = 'SKIPPED_WITH_REASON'
             cp.skip_reason_code = reasonCode
             cp.checkin_time = new Date().toISOString()
         }
         await cachePatrolInstance(currentInstance.value)
      }
      throw new Error('Offline - skip queued')
    }
  }

  return { routes, currentInstance, isOnline, fetchRoutes, startPatrol, getPatrolInstance, verifyCheckpoint, skipPoint }
})