<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import { usePatrolStore } from '../../stores/patrol'
import api from '../../lib/api'

const auth = useAuthStore()
const patrol = usePatrolStore()
const router = useRouter()
const routes = ref([])
const loading = ref(true)

onMounted(async () => {
  try {
    routes.value = await patrol.fetchRoutes()
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

async function startPatrol(route) {
  if (!navigator.onLine) {
    alert('Cannot start patrol while offline')
    return
  }
  try {
    const instance = await patrol.startPatrol(route.id)
    router.push(`/patrol/${instance.id}/execute`)
  } catch (e) {
    alert(e.message)
  }
}

function getStatusColor(status) {
  const map = {
    NOT_STARTED: 'bg-gray-100 text-gray-600',
    IN_PROGRESS: 'bg-yellow-100 text-yellow-700',
    COMPLETED_OK: 'bg-green-100 text-green-700',
    COMPLETED_LATE: 'bg-orange-100 text-orange-700',
    FAILED_SEQUENCE: 'bg-red-100 text-red-700',
    FAILED_MISSED_POINT: 'bg-red-100 text-red-700'
  }
  return map[status] || 'bg-gray-100 text-gray-600'
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="bg-blue-800 text-white px-4 py-4 shadow-lg">
      <div class="max-w-2xl mx-auto flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold">🛡️ e-Patrol</h1>
          <p class="text-blue-200 text-sm">{{ auth.user?.tenant?.name }}</p>
        </div>
        <div class="flex items-center gap-3">
          <span class="text-sm">{{ auth.user?.name }}</span>
          <button @click="auth.logout(); router.push('/login')"
            class="text-sm bg-blue-700 hover:bg-blue-600 px-3 py-1 rounded">Logout</button>
        </div>
      </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-800">Patrol Routes</h2>
        <div class="flex gap-2">
          <button v-if="auth.isSupervisor" @click="router.push('/reports')"
            class="text-sm bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 rounded">
            📊 Reports
          </button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-12 text-gray-500">Loading routes...</div>

      <div v-else-if="routes.length === 0" class="text-center py-12">
        <p class="text-gray-500 mb-4">No patrol routes configured.</p>
        <p class="text-sm text-gray-400">Contact your administrator to set up routes.</p>
      </div>

      <div v-else class="space-y-3">
        <div v-for="route in routes" :key="route.id"
          class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
          <div class="flex items-start justify-between">
            <div>
              <h3 class="font-semibold text-gray-800">{{ route.name }}</h3>
              <div class="flex gap-2 mt-1">
                <span class="text-xs px-2 py-0.5 rounded"
                  :class="route.sequence_mode === 'MANDATORY' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700'">
                  {{ route.sequence_mode }}
                </span>
                <span class="text-xs text-gray-500">{{ route.in_time_minutes }}min window</span>
                <span class="text-xs text-gray-500">{{ route.patrol_points?.length || 0 }} points</span>
              </div>
            </div>
            <button @click="startPatrol(route)"
              class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
              Start Patrol
            </button>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>