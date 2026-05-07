<script setup>
import { onMounted } from 'vue'
import { RouterView } from 'vue-router'
import OfflineIndicator from './features/offline/OfflineIndicator.vue'
import SyncStatus from './features/offline/SyncStatus.vue'
import { useSyncStore } from './stores/sync'

const syncStore = useSyncStore()

onMounted(async () => {
  if (navigator.onLine) {
    await syncStore.syncPending()
  }
  window.addEventListener('online', () => syncStore.syncPending())
})
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <OfflineIndicator />
    <SyncStatus />
    <RouterView />
  </div>
</template>