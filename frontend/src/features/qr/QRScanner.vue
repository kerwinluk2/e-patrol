<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { BrowserMultiFormatReader } from '@zxing/browser'

const emit = defineEmits(['token', 'close'])

const status = ref('ready')
const errorMsg = ref('')
let reader = null

onMounted(async () => {
  try {
    reader = new BrowserMultiFormatReader()
    status.value = 'scanning'

    const devices = await reader.listVideoInputDevices()
    const deviceId = devices[0]?.deviceId

    await reader.decodeFromVideoDevice(deviceId, 'qr-video', (result, err) => {
      if (result) {
        emit('token', result.getText())
        stopScanning()
      }
      if (err && err.name !== 'NotFoundException') {
        // Ignore not found - that's expected when no QR in frame
      }
    })
  } catch (e) {
    errorMsg.value = 'Camera not available: ' + e.message
    status.value = 'error'
  }
})

function stopScanning() {
  if (reader) {
    reader.reset()
  }
}

onUnmounted(() => {
  stopScanning()
})
</script>

<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between mb-2">
      <h3 class="font-semibold text-gray-800">Scan QR Code</h3>
      <button @click="emit('close')" class="text-gray-400 hover:text-gray-600">✕</button>
    </div>

    <div class="relative bg-black rounded-xl overflow-hidden" style="aspect-ratio: 1">
      <video id="qr-video" autoplay playsinline muted class="w-full h-full object-cover"></video>
      <div class="absolute inset-0 flex items-center justify-center">
        <div class="w-48 h-48 border-2 border-white/50 rounded-xl"></div>
      </div>
    </div>

    <p class="text-sm text-gray-500 text-center">Point camera at QR code to check in</p>

    <div v-if="errorMsg" class="text-sm text-red-600 bg-red-50 p-3 rounded-lg">
      {{ errorMsg }}
    </div>

    <button @click="emit('close')"
      class="w-full border border-gray-300 text-gray-600 py-2 rounded-lg text-sm hover:bg-gray-50">
      Cancel
    </button>
  </div>
</template>