import { ref } from 'vue'

export type ToastTone = 'success' | 'danger'

export interface Toast {
  id: number
  message: string
  tone: ToastTone
}

const toasts = ref<Toast[]>([])
let nextId = 1

function dismiss(id: number) {
  toasts.value = toasts.value.filter((t) => t.id !== id)
}

function push(message: string, tone: ToastTone = 'success', timeout = 4000) {
  const id = nextId++
  toasts.value = [...toasts.value.slice(-2), { id, message, tone }]
  if (timeout > 0) window.setTimeout(() => dismiss(id), timeout)
  return id
}

/** Antrian toast global; dirender sekali oleh <UiToastHost> di App.vue. */
export function useToast() {
  return {
    toasts,
    dismiss,
    success: (message: string) => push(message, 'success'),
    error: (message: string) => push(message, 'danger', 6000),
  }
}
