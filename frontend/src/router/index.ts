import { createRouter, createWebHistory } from 'vue-router'
import LoginView from '../views/LoginView.vue'
import BookView from '../views/BookView.vue'
import { session } from '../services/session'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'login',
      component: LoginView,
      meta: { title: 'Masuk' },
    },
    {
      path: '/books',
      name: 'books',
      component: BookView,
      meta: { title: 'Katalog' },
    },
  ],
})

// Navigation Guard: halaman selain login butuh token; yang sudah login
// tidak perlu melihat form login lagi.
router.beforeEach((to) => {
  const loggedIn = !!session.token
  if (to.name !== 'login' && !loggedIn) return { name: 'login' }
  if (to.name === 'login' && loggedIn) return { name: 'books' }
})

router.afterEach((to) => {
  document.title = `${to.meta.title ?? 'Katalog'} · Sistem Manajemen Buku`
})

export default router
