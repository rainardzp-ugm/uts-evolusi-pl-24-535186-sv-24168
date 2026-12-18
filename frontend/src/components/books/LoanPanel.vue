<template>
  <section class="loans" aria-labelledby="loans-title">
    <header class="loans__header">
      <h2 id="loans-title" class="loans__title">Pinjaman saya</h2>
      <p class="loans__quota num" :class="{ 'is-full': quotaFull }">
        {{ active.length }} / {{ MAX_ACTIVE_LOANS }} aktif
      </p>
    </header>

    <div
      class="loans__meter"
      role="meter"
      :aria-valuenow="active.length"
      aria-valuemin="0"
      :aria-valuemax="MAX_ACTIVE_LOANS"
      aria-label="Kuota pinjaman aktif"
    >
      <span
        v-for="slot in MAX_ACTIVE_LOANS"
        :key="slot"
        class="loans__slot"
        :class="{ 'is-used': slot <= active.length }"
      />
    </div>
    <p class="loans__note">
      {{
        quotaFull
          ? 'Kuota penuh. Kembalikan satu buku untuk meminjam lagi.'
          : 'Masa pinjam 7 hari per buku.'
      }}
    </p>

    <div v-if="loading" class="loans__list" aria-busy="true">
      <div v-for="n in 2" :key="n" class="loan-card">
        <UiSkeleton width="70%" />
        <UiSkeleton width="45%" height="0.75rem" />
      </div>
    </div>

    <UiAlert v-else-if="error" tone="danger">
      {{ error }}
      <template #action>
        <UiButton size="sm" @click="emit('retry')">Coba lagi</UiButton>
      </template>
    </UiAlert>

    <template v-else>
      <ul v-if="active.length" class="loans__list" role="list">
        <li v-for="loan in active" :key="loan.id" class="loan-card">
          <div class="loan-card__top">
            <p class="loan-card__title">{{ loan.book?.title ?? `Buku #${loan.book_id}` }}</p>
            <UiBadge :tone="dueTone(loan)">{{ dueLabel(loan) }}</UiBadge>
          </div>
          <p class="loan-card__meta">
            <span class="mono">{{ loan.loan_code }}</span>
            <span aria-hidden="true">·</span>
            <span>Kembali {{ formatDate(loan.due_at) }}</span>
          </p>
          <UiButton
            size="sm"
            class="loan-card__action"
            :loading="pendingLoanId === loan.id"
            :disabled="pendingLoanId !== null && pendingLoanId !== loan.id"
            @click="emit('return', loan)"
          >
            {{ pendingLoanId === loan.id ? 'Mengembalikan…' : 'Kembalikan' }}
          </UiButton>
        </li>
      </ul>
      <UiEmptyState
        v-else
        title="Belum ada pinjaman aktif"
        description="Pilih buku di katalog lalu tekan Pinjam."
      />

      <details v-if="history.length" class="loans__history">
        <summary>Riwayat pengembalian ({{ history.length }})</summary>
        <ul role="list">
          <li v-for="loan in history" :key="loan.id" class="history-row">
            <span class="history-row__title">{{ loan.book?.title ?? `Buku #${loan.book_id}` }}</span>
            <span class="history-row__date">{{ formatDate(loan.returned_at) }}</span>
          </li>
        </ul>
      </details>
    </template>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { UiAlert, UiBadge, UiButton, UiEmptyState, UiSkeleton } from '../ui'
import { MAX_ACTIVE_LOANS, daysUntil, formatDate, type BookLoan } from '../../types/library'

const props = defineProps<{
  loans: BookLoan[]
  loading: boolean
  error: string
  pendingLoanId: number | null
}>()
const emit = defineEmits<{ return: [loan: BookLoan]; retry: [] }>()

const active = computed(() => props.loans.filter((l) => !l.returned_at))
const history = computed(() => props.loans.filter((l) => l.returned_at))
const quotaFull = computed(() => active.value.length >= MAX_ACTIVE_LOANS)

function dueLabel(loan: BookLoan) {
  const days = daysUntil(loan.due_at)
  if (days < 0) return `Terlambat ${-days} hari`
  if (days === 0) return 'Jatuh tempo hari ini'
  return `${days} hari lagi`
}

function dueTone(loan: BookLoan) {
  const days = daysUntil(loan.due_at)
  if (days < 0) return 'danger'
  if (days <= 1) return 'warning'
  return 'success'
}
</script>

<style scoped>
.loans {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
  padding: var(--space-5);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-surface);
}

.loans__header {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--space-3);
}
.loans__title {
  font-size: var(--text-lg);
}
.loans__quota {
  color: var(--color-ink-muted);
  font-size: var(--text-sm);
  font-weight: var(--weight-medium);
}
.loans__quota.is-full {
  color: var(--color-warning);
}

.loans__meter {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: var(--space-1);
}
.loans__slot {
  height: 6px;
  border-radius: var(--radius-pill);
  background: var(--color-surface-sunken);
}
.loans__slot.is-used {
  background: var(--color-accent);
}
.loans__note {
  color: var(--color-ink-muted);
  font-size: var(--text-xs);
}

.loans__list {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
  margin: var(--space-2) 0 0;
  padding: 0;
  list-style: none;
}

.loan-card {
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
  padding: var(--space-3) var(--space-4);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-paper);
}
.loan-card__top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--space-2);
}
.loan-card__title {
  font-weight: var(--weight-semibold);
  line-height: var(--leading-tight);
}
.loan-card__meta {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-1) var(--space-2);
  color: var(--color-ink-muted);
  font-size: var(--text-xs);
}
.loan-card__action {
  align-self: flex-start;
}

.loans__history {
  margin-top: var(--space-2);
  font-size: var(--text-sm);
}
.loans__history summary {
  color: var(--color-ink-muted);
  cursor: pointer;
}
.loans__history ul {
  margin: var(--space-2) 0 0;
  padding: 0;
  list-style: none;
}
.history-row {
  display: flex;
  justify-content: space-between;
  gap: var(--space-3);
  padding: var(--space-2) 0;
  border-top: 1px solid var(--color-border);
}
.history-row__title {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.history-row__date {
  flex-shrink: 0;
  color: var(--color-ink-muted);
}
</style>
