<template>
  <section class="catalog" aria-labelledby="catalog-title">
    <header class="catalog__header">
      <div>
        <h1 id="catalog-title" class="catalog__title">Katalog</h1>
        <p v-if="!loading && !error" class="catalog__summary num">
          {{ books.length }} judul · {{ availableCopies }} eksemplar tersedia
        </p>
      </div>
      <div class="catalog__tools">
        <label class="catalog__search">
          <span class="visually-hidden">Cari judul atau penulis</span>
          <input
            v-model="query"
            type="search"
            placeholder="Cari judul atau penulis"
            :disabled="loading || !!error || books.length === 0"
          />
        </label>
        <UiButton variant="primary" @click="emit('add')">Tambah buku</UiButton>
      </div>
    </header>

    <div v-if="loading" class="catalog__table-wrap" aria-busy="true">
      <div v-for="n in 5" :key="n" class="skeleton-row">
        <UiSkeleton width="40%" />
        <UiSkeleton width="12%" />
        <UiSkeleton width="10%" />
        <UiSkeleton width="18%" />
      </div>
    </div>

    <UiAlert v-else-if="error" tone="danger" title="Katalog gagal dimuat">
      {{ error }}
      <template #action>
        <UiButton size="sm" @click="emit('retry')">Coba lagi</UiButton>
      </template>
    </UiAlert>

    <UiEmptyState
      v-else-if="books.length === 0"
      title="Katalog masih kosong"
      description="Tambahkan buku pertama agar bisa dipinjam."
    >
      <UiButton variant="primary" @click="emit('add')">Tambah buku</UiButton>
    </UiEmptyState>

    <UiEmptyState
      v-else-if="filtered.length === 0"
      :title="`Tidak ada hasil untuk “${query}”`"
      description="Periksa ejaan atau cari dengan nama penulis."
    >
      <UiButton @click="query = ''">Hapus pencarian</UiButton>
    </UiEmptyState>

    <div v-else class="catalog__table-wrap">
      <table class="catalog__table">
        <thead>
          <tr>
            <th scope="col">Judul</th>
            <th scope="col" class="col-num">Tahun</th>
            <th scope="col" class="col-num">Stok</th>
            <th scope="col"><span class="visually-hidden">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="book in filtered" :key="book.id">
            <td class="cell-title">
              <p class="book-title">{{ book.title }}</p>
              <p class="book-author">{{ book.author }}</p>
            </td>
            <td class="col-num num" data-label="Tahun">{{ book.year }}</td>
            <td class="col-num" data-label="Stok">
              <UiBadge v-if="book.stock < 1" tone="danger">Habis</UiBadge>
              <span v-else class="num">{{ book.stock }}</span>
            </td>
            <td class="cell-actions">
              <div class="actions">
                <span v-if="blockReason(book)" class="actions__reason">{{ blockReason(book) }}</span>
                <UiButton
                  v-else
                  size="sm"
                  variant="primary"
                  :loading="pendingBookId === book.id"
                  :disabled="pendingBookId !== null && pendingBookId !== book.id"
                  @click="emit('borrow', book)"
                >
                  {{ pendingBookId === book.id ? 'Meminjam…' : 'Pinjam' }}
                </UiButton>
                <UiButton size="sm" variant="ghost" @click="emit('edit', book)">
                  Ubah<span class="visually-hidden"> {{ book.title }}</span>
                </UiButton>
                <UiButton size="sm" variant="ghost" class="actions__delete" @click="emit('delete', book)">
                  Hapus<span class="visually-hidden"> {{ book.title }}</span>
                </UiButton>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { UiAlert, UiBadge, UiButton, UiEmptyState, UiSkeleton } from '../ui'
import type { Book } from '../../types/library'

const props = defineProps<{
  books: Book[]
  loading: boolean
  error: string
  borrowedBookIds: Set<number>
  quotaFull: boolean
  pendingBookId: number | null
}>()
const emit = defineEmits<{
  add: []
  retry: []
  borrow: [book: Book]
  edit: [book: Book]
  delete: [book: Book]
}>()

const query = ref('')

const filtered = computed(() => {
  const q = query.value.trim().toLowerCase()
  if (!q) return props.books
  return props.books.filter(
    (b) => b.title.toLowerCase().includes(q) || b.author.toLowerCase().includes(q),
  )
})

const availableCopies = computed(() => props.books.reduce((sum, b) => sum + Math.max(b.stock, 0), 0))

// Alasan tombol Pinjam tidak tersedia — aturan yang sama dengan backend.
function blockReason(book: Book) {
  if (props.borrowedBookIds.has(book.id)) return 'Sedang Anda pinjam'
  if (book.stock < 1) return 'Stok habis'
  if (props.quotaFull) return 'Kuota pinjam penuh'
  return ''
}
</script>

<style scoped>
.catalog {
  display: flex;
  flex-direction: column;
  gap: var(--space-5);
  min-width: 0;
}

.catalog__header {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: var(--space-4);
}
.catalog__title {
  font-size: var(--text-2xl);
}
.catalog__summary {
  margin-top: var(--space-1);
  color: var(--color-ink-muted);
  font-size: var(--text-sm);
}
.catalog__tools {
  display: flex;
  gap: var(--space-2);
}
.catalog__search input {
  width: 14rem;
  height: var(--control-h-md);
  padding: 0 var(--space-3);
  border: 1px solid var(--color-border-strong);
  border-radius: var(--radius-md);
  background: var(--color-surface);
}
.catalog__search input:disabled {
  background: var(--color-surface-sunken);
}

.catalog__table-wrap {
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.catalog__table {
  width: 100%;
  border-collapse: collapse;
  font-size: var(--text-sm);
}
.catalog__table th {
  padding: var(--space-3) var(--space-4);
  border-bottom: 1px solid var(--color-border);
  background: var(--color-surface-sunken);
  color: var(--color-ink-muted);
  font-size: var(--text-xs);
  font-weight: var(--weight-semibold);
  letter-spacing: 0.04em;
  text-align: left;
  text-transform: uppercase;
}
.catalog__table td {
  padding: var(--space-3) var(--space-4);
  border-bottom: 1px solid var(--color-border);
  vertical-align: middle;
}
.catalog__table tbody tr:last-child td {
  border-bottom: 0;
}
.catalog__table tbody tr:hover {
  background: var(--color-paper);
}
.col-num {
  width: 4rem;
  text-align: right !important;
}

.book-title {
  font-weight: var(--weight-semibold);
  font-size: var(--text-md);
}
.book-author {
  color: var(--color-ink-muted);
}

.cell-actions {
  width: 1%;
  white-space: nowrap;
}
.actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: var(--space-1);
}
.actions__reason {
  min-width: 5.5rem;
  padding-right: var(--space-2);
  color: var(--color-ink-subtle);
  font-size: var(--text-xs);
  text-align: right;
}
.actions__delete:hover:not(:disabled) {
  color: var(--color-danger);
}

.skeleton-row {
  display: flex;
  justify-content: space-between;
  gap: var(--space-6);
  padding: var(--space-4);
  border-bottom: 1px solid var(--color-border);
}

@media (max-width: 640px) {
  .catalog__tools {
    width: 100%;
  }
  .catalog__search {
    flex: 1;
  }
  .catalog__search input {
    width: 100%;
  }

  /* Tabel menjadi daftar kartu */
  .catalog__table thead {
    display: none;
  }
  .catalog__table,
  .catalog__table tbody,
  .catalog__table tr,
  .catalog__table td {
    display: block;
  }
  .catalog__table tr {
    display: grid;
    grid-template-columns: 1fr 1fr;
    padding: var(--space-3) var(--space-4);
    border-bottom: 1px solid var(--color-border);
  }
  .catalog__table tbody tr:last-child {
    border-bottom: 0;
  }
  .catalog__table td {
    padding: var(--space-1) 0;
    border: 0;
  }
  .cell-title,
  .cell-actions {
    grid-column: 1 / -1;
  }
  .col-num {
    width: auto;
    text-align: left !important;
  }
  .col-num::before {
    content: attr(data-label) ': ';
    color: var(--color-ink-muted);
  }
  .cell-actions {
    width: auto;
    padding-top: var(--space-2) !important;
  }
  .actions {
    justify-content: flex-start;
  }
  .actions__reason {
    min-width: 0;
    text-align: left;
  }
}
</style>
