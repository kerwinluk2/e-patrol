import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routes = [
  { path: '/', redirect: '/patrol' },
  { path: '/login', component: () => import('../features/auth/LoginPage.vue'), name: 'login' },
  { path: '/register', component: () => import('../features/auth/RegisterPage.vue'), name: 'register' },
  { path: '/patrol', component: () => import('../features/patrol/PatrolList.vue'), name: 'patrol-list', meta: { requiresAuth: true } },
  { path: '/patrol/:id/execute', component: () => import('../features/patrol/PatrolExecute.vue'), name: 'patrol-execute', meta: { requiresAuth: true } },
  { path: '/reports', component: () => import('../features/reports/ReportsPage.vue'), name: 'reports', meta: { requiresAuth: true } },
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isLoggedIn) {
    next('/login')
  } else if ((to.name === 'login' || to.name === 'register') && auth.isLoggedIn) {
    next('/patrol')
  } else {
    next()
  }
})

export default router