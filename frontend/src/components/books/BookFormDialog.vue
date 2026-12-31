<template>
  <UiDialog :open="open" :title="book ? 'Ubah data buku' : 'Tambah buku'" @close="emit('close')">
    <form class="book-form" novalidate @submit.prevent="submit">
      <UiAlert v-if="errorMessage" tone="danger">{{ errorMessage }}</UiAlert>
      <UiField v-model="form.title" label="Judul" required :error="errors.title" :disabled="saving" />
      <UiField v-model="form.author" label="Penulis" required :error="errors.author" :disabled="saving" />
      <div class="book-form__row">
        <UiField
          v-model="form.year"
          label="Tahun terbit"
          type="number"
          :min="0"
          :max="currentYear"
          required
          :error="errors.year"
          :disabled="saving"
        />
        <UiField
          v-model="form.stock"
          label="Stok"
          type="number"
          :min="0"
          required
          hint="Jumlah eksemplar yang tersedia."
          :error="errors.stock"
          :disabled="saving"
        />
      </div>
      <div class="book-form__actions">
        <UiButton :disabled="saving" @click="emit('close')">Batal</UiButton>
        <UiButton type="submit" variant="primary" :loading="saving">
          {{ saving ? 'Menyimpan…' : book ? 'Simpan perubahan' : 'Tambah buku' }}
        </UiButton>
      </div>
    </form>
  </UiDialog>
</template>

<script setup lang="ts">
import { reactive, watch } from 'vue'
import { UiAlert, UiButton, UiDialog, UiField } from '../ui'
import type { Book, BookInput } from '../../types/library'

const props = defineProps<{
  open: boolean
  book: Book | null
  saving: boolean
  serverErrors: Record<string, string>
  errorMessage: string
}>()
const emit = defineEmits<{ close: []; submit: [input: BookInput] }>()

const currentYear = new Date().getFullYear()
const form = reactive<BookInput>({ title: '', author: '', year: '', stock: '' })
const errors = reactive<Record<string, string | undefined>>({})

// Isi ulang form setiap kali dialog dibuka.
watch(
  () => props.open,
  (open) => {
    if (!open) return
    Object.assign(form, {
      title: props.book?.title ?? '',
      author: props.book?.author ?? '',
      year: props.book?.year ?? '',
      stock: props.book?.stock ?? '',
    })
    for (const key of Object.keys(errors)) errors[key] = undefined
  },
)

watch(
  () => props.serverErrors,
  (server) => Object.assign(errors, server),
)

function isWholeNumber(value: number | string) {
  return value !== '' && Number.isInteger(Number(value))
}

function validate() {
  errors.title = String(form.title).trim() ? undefined : 'Judul wajib diisi.'
  errors.author = String(form.author).trim() ? undefined : 'Penulis wajib diisi.'
  errors.year = !isWholeNumber(form.year)
    ? 'Isi tahun dengan angka.'
    : Number(form.year) > currentYear
      ? `Tahun tidak boleh melewati ${currentYear}.`
      : undefined
  errors.stock =
    !isWholeNumber(form.stock) || Number(form.stock) < 0 ? 'Stok minimal 0.' : undefined
  return !errors.title && !errors.author && !errors.year && !errors.stock
}

function submit() {
  if (!validate()) return
  emit('submit', {
    title: String(form.title).trim(),
    author: String(form.author).trim(),
    year: Number(form.year),
    stock: Number(form.stock),
  })
}
</script>

<style scoped>
.book-form {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
  color: var(--color-ink);
  font-size: var(--text-md);
}
.book-form__row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--space-3);
}
.book-form__actions {
  display: flex;
  justify-content: flex-end;
  gap: var(--space-2);
  margin-top: var(--space-2);
}

@media (max-width: 480px) {
  .book-form__row {
    grid-template-columns: 1fr;
  }
}
</style>
