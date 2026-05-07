<script setup>
import { ref, onMounted, onUnmounted } from 'vue'

const emit = defineEmits(['tag', 'close'])

const status = ref('ready')
const errorMsg = ref('')
let nfc = null

onMounted(async () => {
  if ('NDEFReader' in window) {
    try {
      nfc = new NDEFReader()
      status.value = 'scanning'
      await nfc.scan()
      nfc.onreading = ({ serialNumber }) => {
        emit('tag', serialNumber)
      }
      nfc.onerror = () => {
        errorMsg.value = 'NFC read error'
        status.value = 'error'
      }
    } catch (e) {
      errorMsg.value = 'NFC not available: ' + e.message
      status.value = 'error'
    }
  } else {
    errorMsg.value = 'Web NFC not supported in this browser'
    status.value = 'error'
  }
})

onUnmounted(() => {
  if (nfc) {
    nfc.stopScan?.()
  }
})
</script>

<template>
  <div class="text-center space-y-4">
    <div class="text-5xl animate-pulse">📡</div>
    <h3 class="font-semibold text-gray-800">Scan NFC Tag</h3>
    <p class="text-sm text-gray-500">Hold your device near the NFC tag to check in</p>

    <div v-if="status === 'scanning'" class="flex justify-center">
      <div class="w-16 h-16 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
    </div>

    <div v-if="errorMsg" class="text-sm text-red-600 bg-red-50 p-3 rounded-lg">
      {{ errorMsg }}
    </div>

    <button @click="emit('close')"
      class="w-full border border-gray-300 text-gray-600 py-2 rounded-lg text-sm hover:bg-gray-50">
      Cancel
    </button>
  </div>
</template>