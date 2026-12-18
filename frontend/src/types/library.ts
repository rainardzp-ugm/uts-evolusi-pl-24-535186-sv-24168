export interface Book {
  id: number
  title: string
  author: string
  year: number
  stock: number
}

export interface BookLoan {
  id: number
  user_id: number
  book_id: number
  loan_code: string
  borrowed_at: string
  due_at: string
  returned_at: string | null
  book?: Book
}

export interface BookInput {
  title: string
  author: string
  year: number | string
  stock: number | string
}

/** Sama dengan BookLoanController::MAX_ACTIVE_LOANS di backend. */
export const MAX_ACTIVE_LOANS = 2

const DAY_MS = 24 * 60 * 60 * 1000

/** Selisih hari kalender dari hari ini ke tanggal jatuh tempo (negatif = terlambat). */
export function daysUntil(iso: string, now = new Date()): number {
  const due = new Date(iso)
  const a = Date.UTC(due.getFullYear(), due.getMonth(), due.getDate())
  const b = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate())
  return Math.round((a - b) / DAY_MS)
}

export function formatDate(iso: string | null): string {
  if (!iso) return '—'
  return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
}
