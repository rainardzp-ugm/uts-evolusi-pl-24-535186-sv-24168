import axios from 'axios'
import { session } from './session'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})

// Injeksi Bearer Token secara otomatis
api.interceptors.request.use((config) => {
  const token = session.token
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Token kedaluwarsa/dicabut: bersihkan sesi lalu kembali ke halaman masuk.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const isLogin = error.config?.url === '/login'
    if (error.response?.status === 401 && !isLogin && session.token) {
      session.clear()
      window.location.assign('/?expired=1')
    }
    return Promise.reject(error)
  },
)

export default api
