<script setup>
import { ref, onMounted } from 'vue'
import api from '../../lib/api'

const summary = ref(null)
const routes = ref([])
const analytics = ref(null)
const loading = ref(true)
const activeTab = ref('summary')

onMounted(async () => {
  try {
    const [routesRes, analyticsRes] = await Promise.all([
      api.get('/reports/routes'),
      api.get('/reports/analytics')
    ])
    routes.value = routesRes.data
    analytics.value = analyticsRes.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

function getRateClass(rate) {
  if (rate > 20) return 'text-red-600'
  if (rate > 5) return 'text-yellow-600'
  return 'text-green-600'
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="bg-blue-800 text-white px-4 py-3 shadow-lg">
      <div class="max-w-2xl mx-auto flex items-center gap-3">
        <button @click="$router.push('/patrol')" class="text-white/80 hover:text-white">← Back</button>
        <h1 class="font-semibold flex-1">📊 Patrol Reports</h1>
      </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-6">
      <div v-if="loading" class="text-center py-12 text-gray-500">Loading reports...</div>

      <template v-else-if="analytics">
        <!-- Analytics Summary -->
        <div class="mb-6">
          <h2 class="text-sm font-semibold text-gray-600 uppercase mb-3">Performance Summary</h2>
          <div class="grid grid-cols-2 gap-3">
            <div class="bg-white rounded-xl p-4 border border-gray-200">
              <p class="text-2xl font-bold text-blue-600">{{ analytics.summary.total_patrols }}</p>
              <p class="text-xs text-gray-500 mt-1">Total Patrols</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-200">
              <p class="text-2xl font-bold" :class="getRateClass(analytics.summary.on_time_rate)">
                {{ analytics.summary.on_time_rate }}%
              </p>
              <p class="text-xs text-gray-500 mt-1">On-Time Rate</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-200">
              <p class="text-2xl font-bold text-orange-600">{{ analytics.summary.late_rate }}%</p>
              <p class="text-xs text-gray-500 mt-1">Late Rate</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-200">
              <p class="text-2xl font-bold text-red-600">{{ analytics.summary.failure_rate }}%</p>
              <p class="text-xs text-gray-500 mt-1">Failure Rate</p>
            </div>
          </div>
        </div>

        <!-- Route Performance -->
        <div>
          <h2 class="text-sm font-semibold text-gray-600 uppercase mb-3">Route Performance</h2>
          <div class="space-y-3">
            <div v-for="route in routes" :key="route.id"
              class="bg-white rounded-xl p-4 border border-gray-200">
              <div class="flex items-center justify-between">
                <h3 class="font-medium text-gray-800">{{ route.name }}</h3>
                <span class="text-xs text-gray-500">{{ route.total_patrols }} patrols</span>
              </div>
              <div class="grid grid-cols-4 gap-2 mt-3 text-xs">
                <div class="text-center">
                  <p class="font-bold text-green-600">{{ route.completed_ok_count || 0 }}</p>
                  <p class="text-gray-400">OK</p>
                </div>
                <div class="text-center">
                  <p class="font-bold text-orange-600">{{ route.completed_late_count || 0 }}</p>
                  <p class="text-gray-400">Late</p>
                </div>
                <div class="text-center">
                  <p class="font-bold text-red-600">{{ route.failed_sequence_count || 0 }}</p>
                  <p class="text-gray-400">Seq Fail</p>
                </div>
                <div class="text-center">
                  <p class="font-bold text-red-600">{{ route.failed_missed_count || 0 }}</p>
                  <p class="text-gray-400">Missed</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Late Rate by Route -->
        <div class="mt-6">
          <h2 class="text-sm font-semibold text-gray-600 uppercase mb-3">Late Rate by Route</h2>
          <div class="bg-white rounded-xl p-4 border border-gray-200">
            <div v-for="item in analytics.late_rate_by_route" :key="item.route_name" class="mb-3 last:mb-0">
              <div class="flex justify-between text-sm mb-1">
                <span class="text-gray-700">{{ item.route_name }}</span>
                <span :class="getRateClass(item.late_rate)">{{ item.late_rate }}%</span>
              </div>
              <div class="w-full bg-gray-100 rounded-full h-1.5">
                <div class="h-1.5 rounded-full transition-all"
                  :class="item.late_rate > 20 ? 'bg-red-500' : item.late_rate > 5 ? 'bg-yellow-400' : 'bg-green-500'"
                  :style="{ width: item.late_rate + '%' }"></div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </main>
  </div>
</template>