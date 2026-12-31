<template>
  <main class="login">
    <section class="login__card" aria-labelledby="login-title">
      <header class="login__header">
        <p class="login__eyebrow">Sistem Manajemen Buku</p>
        <h1 id="login-title" class="login__title">Masuk ke katalog</h1>
        <p class="login__lead">Kelola koleksi, pinjam, dan kembalikan buku.</p>
      </header>

      <UiAlert v-if="expired && !errorMessage" tone="warning">
        Sesi Anda berakhir. Silakan masuk kembali.
      </UiAlert>
      <UiAlert v-if="errorMessage" tone="danger">{{ errorMessage }}</UiAlert>

      <form class="login__form" novalidate @submit.prevent="handleLogin">
        <UiField
          v-model="email"
          label="Email"
          type="email"
          autocomplete="username"
          required
          :error="fieldErrors.email"
          :disabled="submitting"
        />
        <UiField
          v-model="password"
          label="Password"
          type="password"
          autocomplete="current-password"
          required
          :error="fieldErrors.password"
          :disabled="submitting"
        />
        <UiButton type="submit" variant="primary" :loading="submitting" class="login__submit">
          {{ submitting ? 'Memeriksa…' : 'Masuk' }}
        </UiButton>
      </form>
    </section>
  </main>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api'
import { apiFieldErrors, apiStatus, session } from '../services/session'
import { UiAlert, UiButton, UiField } from '../components/ui'

const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const submitting = ref(false)
const errorMessage = ref('')
const fieldErrors = reactive<Record<string, string | undefined>>({})
const expired = route.query.expired === '1'

function validate() {
  fieldErrors.email = email.value.trim() ? undefined : 'Email wajib diisi.'
  fieldErrors.password = password.value ? undefined : 'Password wajib diisi.'
  return !fieldErrors.email && !fieldErrors.password
}

async function handleLogin() {
  errorMessage.value = ''
  if (!validate()) return

  submitting.value = true
  try {
    const { data } = await api.post('/login', {
      email: email.value.trim(),
      password: password.value,
    })
    session.start(data.access_token, email.value.trim())
    await router.push({ name: 'books' })
  } catch (error) {
    const status = apiStatus(error)
    if (status === 401) {
      errorMessage.value = 'Email atau password salah.'
    } else if (status === 422) {
      Object.assign(fieldErrors, apiFieldErrors(error))
    } else {
      errorMessage.value = 'Server tidak dapat dihubungi. Coba lagi sebentar lagi.'
    }
    password.value = ''
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.login {
  display: grid;
  place-items: center;
  min-height: 100vh;
  padding: var(--space-6) var(--space-4);
}

.login__card {
  display: flex;
  flex-direction: column;
  gap: var(--space-5);
  width: 100%;
  max-width: 400px;
  padding: var(--space-8);
  border: 1px solid var(--color-border);
  border-top: 4px solid var(--color-accent);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
  box-shadow: var(--shadow-md);
}

.login__header {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
}

.login__eyebrow {
  color: var(--color-accent);
  font-size: var(--text-xs);
  font-weight: var(--weight-semibold);
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.login__title {
  font-size: var(--text-2xl);
}

.login__lead {
  color: var(--color-ink-muted);
  font-size: var(--text-sm);
}

.login__form {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.login__submit {
  width: 100%;
  margin-top: var(--space-2);
}

@media (max-width: 480px) {
  .login__card {
    padding: var(--space-6);
  }
}
</style>
