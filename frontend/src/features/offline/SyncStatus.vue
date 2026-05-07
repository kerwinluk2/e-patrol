<script setup>
import { onMounted } from 'vue'
import { useSyncStore } from '../../stores/sync'

const syncStore = useSyncStore()

onMounted(async () => {
  await syncStore.loadPendingOps()
})
</script>

<template>
  <div v-if="syncStore.hasPendingSync"
    class="fixed bottom-4 right-4 bg-blue-600 text-white rounded-lg shadow-lg p-4 max-w-xs z-50">
    <div class="flex items-center gap-2 mb-2">
      <span class="animate-pulse">🔄</span>
      <span class="font-medium">{{ syncStore.pendingOps.length }} pending sync(s)</span>
    </div>
    <div class="text-xs text-blue-100">
      {{ syncStore.lastSyncAt ? `Last sync: ${syncStore.lastSyncAt.toLocaleTimeString()}` : 'Never synced' }}
    </div>
    <button
      v-if="navigator.onLine && !syncStore.isSyncing"
      @click="syncStore.syncPending"
      class="mt-2 w-full bg-blue-500 hover:bg-blue-400 text-white text-xs py-1 px-2 rounded">
      Sync Now
    </button>
  </div>
</template>