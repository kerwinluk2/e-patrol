import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../lib/api'
import { getPendingOperations, clearPendingOperation } from '../lib/db'

export const useSyncStore = defineStore('sync', () => {
  const pendingOps = ref([])
  const isSyncing = ref(false)
  const lastSyncAt = ref(localStorage.getItem('lastSyncAt') ? new Date(localStorage.getItem('lastSyncAt')) : null)

  const hasPendingSync = computed(() => pendingOps.value.length > 0)

  async function loadPendingOps() {
    pendingOps.value = await getPendingOperations()
  }

  async function syncPending() {
    if (isSyncing.value || !navigator.onLine) return
    isSyncing.value = true

    try {
      await loadPendingOps()
      for (const op of pendingOps.value) {
        try {
          if (op.type === 'start_patrol') {
            await api.post('/patrol-instances', { route_id: op.route_id })
          } else if (op.type === 'verify_checkpoint') {
            await api.post('/checkpoints/verify', {
              patrol_instance_id: op.patrol_instance_id,
              patrol_point_id: op.patrol_point_id,
              nfc_uid: op.nfc_uid,
              qr_token: op.qr_token
            })
          } else if (op.type === 'skip_point') {
            await api.post(`/patrol-points/${op.patrol_point_id}/skip`, {
              patrol_instance_id: op.patrol_instance_id,
              skip_reason_code: op.skip_reason_code,
              skip_reason_text: op.skip_reason_text
            })
          }
          await clearPendingOperation(op.id)
        } catch (e) {
          console.error('Sync failed for op', op.id, e)
        }
      }
      lastSyncAt.value = new Date()
      localStorage.setItem('lastSyncAt', lastSyncAt.value.toISOString())
    } finally {
      isSyncing.value = false
      await loadPendingOps()
    }
  }

  return { pendingOps, isSyncing, lastSyncAt, hasPendingSync, loadPendingOps, syncPending }
})