<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { usePatrolStore } from '../../stores/patrol'
import NFCReader from '../nfc/NFCReader.vue'
import QRScanner from '../qr/QRScanner.vue'

const route = useRoute()
const router = useRouter()
const patrol = usePatrolStore()

const instance = ref(null)
const loading = ref(true)
const error = ref('')
const activePointId = ref(null)
const showNFC = ref(false)
const showQR = ref(false)
const checkingIn = ref(false)
const skipReasonCode = ref('')
const skipReasonText = ref('')
const showSkipModal = ref(false)

const SKIP_REASONS = [
  { code: 'ACCESS_BLOCKED', label: '🔒 Access Blocked' },
  { code: 'HAZARD', label: '⚠️ Hazard Present' },
  { code: 'MAINTENANCE', label: '🔧 Maintenance Work' },
  { code: 'WEATHER', label: '🌧️ Weather Conditions' },
  { code: 'OTHER', label: '❓ Other Reason' }
]

onMounted(async () => {
  await loadInstance()
})

async function loadInstance() {
  loading.value = true
  try {
    instance.value = await patrol.getPatrolInstance(route.params.id)
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

function getCheckpointStatus(cp) {
  if (!cp || cp.status === 'INVALID') return { label: 'Pending', color: 'bg-gray-100 text-gray-500', icon: '⏳' }
  const map = {
    ON_TIME: { label: 'On Time', color: 'bg-green-100 text-green-700', icon: '✅' },
    LATE: { label: 'Late', color: 'bg-orange-100 text-orange-700', icon: '⚠️' },
    INVALID_SEQUENCE: { label: 'Wrong Order', color: 'bg-red-100 text-red-700', icon: '🔀' },
    SKIPPED_WITH_REASON: { label: 'Skipped', color: 'bg-yellow-100 text-yellow-700', icon: '⏭️' },
    MISSED: { label: 'Missed', color: 'bg-red-100 text-red-700', icon: '❌' },
    INVALID: { label: 'Pending', color: 'bg-gray-100 text-gray-500', icon: '⏳' }
  }
  return map[cp.status] || map['INVALID']
}

async function handleNFCTag(uid) {
  showNFC.value = false
  checkingIn.value = true
  error.value = ''
  try {
    await patrol.verifyCheckpoint(instance.value.id, activePointId.value, { nfc_uid: uid })
    activePointId.value = null
    await loadInstance()
  } catch (e) {
    if (e.message.includes('Offline')) {
      activePointId.value = null
      await loadInstance()
    } else {
      error.value = e.message
    }
  } finally {
    checkingIn.value = false
  }
}

async function handleQRToken(token) {
  showQR.value = false
  checkingIn.value = true
  error.value = ''
  try {
    await patrol.verifyCheckpoint(instance.value.id, activePointId.value, { qr_token: token })
    activePointId.value = null
    await loadInstance()
  } catch (e) {
    if (e.message.includes('Offline')) {
      activePointId.value = null
      await loadInstance()
    } else {
      error.value = e.message
    }
  } finally {
    checkingIn.value = false
  }
}

async function handleSkip() {
  checkingIn.value = true
  error.value = ''
  try {
    await patrol.skipPoint(instance.value.id, activePointId.value, skipReasonCode.value, skipReasonText.value)
    activePointId.value = null
    showSkipModal.value = false
    skipReasonCode.value = ''
    skipReasonText.value = ''
    await loadInstance()
  } catch (e) {
    if (e.message.includes('Offline')) {
      activePointId.value = null
      showSkipModal.value = false
      skipReasonCode.value = ''
      skipReasonText.value = ''
      await loadInstance()
    } else {
      error.value = e.message
    }
  } finally {
    checkingIn.value = false
  }
}

function openCheckin(pointId) {
  activePointId.value = pointId
}

const completedCount = computed(() =>
  instance.value?.checkpoints?.filter(cp => cp.status !== 'INVALID' && cp.status !== 'MISSED').length || 0
)
const totalCount = computed(() => instance.value?.checkpoints?.length || 0)
const progress = computed(() => totalCount.value > 0 ? Math.round((completedCount.value / totalCount.value) * 100) : 0)
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="bg-blue-800 text-white px-4 py-3 shadow-lg sticky top-0 z-10">
      <div class="max-w-2xl mx-auto flex items-center gap-3">
        <button @click="router.push('/patrol')" class="text-white/80 hover:text-white">← Back</button>
        <div class="flex-1">
          <h1 class="font-semibold">{{ instance?.route?.name || 'Patrol' }}</h1>
          <div class="flex items-center gap-2 text-xs text-blue-200">
            <span>{{ completedCount }}/{{ totalCount }} points</span>
            <div class="w-20 h-1.5 bg-blue-700 rounded-full">
              <div class="h-full bg-green-400 rounded-full transition-all" :style="{ width: progress + '%' }"></div>
            </div>
          </div>
        </div>
        <span class="text-xs px-2 py-1 rounded" :class="instance?.status?.includes('COMPLETED') ? 'bg-green-600' : 'bg-blue-700'">
          {{ instance?.status }}
        </span>
      </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-4">
      <div v-if="error" class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm">
        {{ error }}
      </div>

      <div v-if="loading" class="text-center py-12 text-gray-500">Loading patrol...</div>

      <template v-else-if="instance">
        <!-- Checkpoints List -->
        <div class="space-y-2">
          <div v-for="(cp, idx) in instance.checkpoints" :key="cp.id"
            class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">

            <div class="flex items-center gap-3">
              <!-- Sequence number -->
              <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold"
                :class="cp.status !== 'INVALID' && cp.status !== 'MISSED' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'">
                {{ idx + 1 }}
              </div>

              <!-- Point info -->
              <div class="flex-1">
                <p class="font-medium text-gray-800">{{ cp.patrol_point?.name || `Point ${cp.patrol_point_id}` }}</p>
                <p class="text-xs text-gray-500">
                  {{ getCheckpointStatus(cp).icon }} {{ getCheckpointStatus(cp).label }}
                  <span v-if="cp.checkin_time" class="ml-2">{{ new Date(cp.checkin_time).toLocaleTimeString() }}</span>
                  <span v-if="cp.skip_reason_code" class="ml-2 text-yellow-600">— {{ cp.skip_reason_code }}</span>
                </p>
              </div>

              <!-- Action button -->
              <button v-if="cp.status === 'INVALID' || cp.status === 'MISSED'"
                @click="openCheckin(cp.patrol_point_id)"
                class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg">
                Check In
              </button>
            </div>
          </div>
        </div>

        <!-- All done message -->
        <div v-if="completedCount === totalCount && totalCount > 0"
          class="mt-6 bg-green-50 border border-green-200 rounded-xl p-4 text-center">
          <p class="text-green-700 font-medium">🎉 Patrol Complete!</p>
          <button @click="router.push('/patrol')"
            class="mt-2 text-sm text-green-600 hover:underline">← Back to routes</button>
        </div>
      </template>
    </main>

    <!-- NFC Modal -->
    <div v-if="showNFC" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <NFCReader @tag="handleNFCTag" @close="showNFC = false" />
      </div>
    </div>

    <!-- QR Modal -->
    <div v-if="showQR" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <QRScanner @token="handleQRToken" @close="showQR = false" />
      </div>
    </div>

    <!-- Check-in Options Modal -->
    <div v-if="activePointId && !showNFC && !showQR" class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 p-4 z-40">
      <div class="max-w-2xl mx-auto space-y-3">
        <p class="text-sm text-gray-600 text-center">How would you like to check in?</p>
        <div class="grid grid-cols-2 gap-3">
          <button @click="showNFC = true"
            class="bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-xl font-medium flex items-center justify-center gap-2">
            📱 NFC
          </button>
          <button @click="showQR = true"
            class="bg-gray-800 hover:bg-gray-900 text-white py-3 rounded-xl font-medium flex items-center justify-center gap-2">
            📷 QR Code
          </button>
        </div>
        <button @click="showSkipModal = true"
          class="w-full text-sm text-gray-500 hover:text-gray-700 py-1">
          Skip with reason →
        </button>
        <button @click="activePointId = null"
          class="w-full text-sm text-red-500 hover:text-red-700 py-1">
          Cancel
        </button>
      </div>
    </div>

    <!-- Skip Modal -->
    <div v-if="showSkipModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <h3 class="font-semibold text-gray-800 mb-4">Skip Point</h3>
        <div class="space-y-3">
          <div v-for="reason in SKIP_REASONS" :key="reason.code">
            <label class="flex items-center gap-2 cursor-pointer p-2 rounded-lg hover:bg-gray-50">
              <input type="radio" v-model="skipReasonCode" :value="reason.code" class="text-blue-600" />
              <span class="text-sm">{{ reason.label }}</span>
            </label>
          </div>
          <textarea v-model="skipReasonText" placeholder="Additional notes (optional)"
            class="w-full border border-gray-300 rounded-lg p-2 text-sm" rows="2"></textarea>
          <div class="flex gap-2">
            <button @click="showSkipModal = false"
              class="flex-1 border border-gray-300 text-gray-600 py-2 rounded-lg text-sm">Cancel</button>
            <button @click="handleSkip" :disabled="!skipReasonCode || checkingIn"
              class="flex-1 bg-yellow-500 hover:bg-yellow-600 text-white py-2 rounded-lg text-sm disabled:opacity-50">
              {{ checkingIn ? 'Saving...' : 'Confirm Skip' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>