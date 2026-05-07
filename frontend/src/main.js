import { createApp } from 'vue'
import { createPinia } from 'pinia'
import router from './router'
import App from './App.vue'
import './style.css'
import { initDB } from './lib/db'

const app = createApp(App)
app.use(createPinia())
app.use(router)

// Initialize IndexedDB
initDB().catch(console.warn)

app.mount('#app')