import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BookCatalog from '../components/books/BookCatalog.vue'
import LoanPanel from '../components/books/LoanPanel.vue'
import { daysUntil, type Book, type BookLoan } from '../types/library'

const book = (over: Partial<Book> = {}): Book => ({
  id: 1,
  title: 'Laskar Pelangi',
  author: 'Andrea Hirata',
  year: 2005,
  stock: 3,
  ...over,
})

const catalogProps = {
  loading: false,
  error: '',
  borrowedBookIds: new Set<number>(),
  quotaFull: false,
  pendingBookId: null,
}

describe('daysUntil', () => {
  it('menghitung selisih hari kalender', () => {
    const now = new Date(2026, 11, 18, 23, 0)
    expect(daysUntil(new Date(2026, 11, 25, 1, 0).toISOString(), now)).toBe(7)
    expect(daysUntil(new Date(2026, 11, 18, 1, 0).toISOString(), now)).toBe(0)
    expect(daysUntil(new Date(2026, 11, 16).toISOString(), now)).toBe(-2)
  })
})

describe('BookCatalog', () => {
  it('menampilkan empty state saat katalog kosong', () => {
    const wrapper = mount(BookCatalog, { props: { ...catalogProps, books: [] } })
    expect(wrapper.text()).toContain('Katalog masih kosong')
  })

  it('menjelaskan kenapa buku tidak bisa dipinjam', () => {
    const wrapper = mount(BookCatalog, {
      props: {
        ...catalogProps,
        books: [book({ id: 1, stock: 0 }), book({ id: 2, title: 'Bumi Manusia' })],
        borrowedBookIds: new Set([2]),
      },
    })
    expect(wrapper.text()).toContain('Stok habis')
    expect(wrapper.text()).toContain('Sedang Anda pinjam')
    expect(wrapper.findAll('button').some((b) => b.text() === 'Pinjam')).toBe(false)
  })

  it('mengirim event borrow saat Pinjam ditekan', async () => {
    const wrapper = mount(BookCatalog, { props: { ...catalogProps, books: [book()] } })
    const pinjam = wrapper.findAll('button').find((b) => b.text() === 'Pinjam')
    await pinjam!.trigger('click')
    expect(wrapper.emitted('borrow')?.[0]).toEqual([book()])
  })
})

describe('LoanPanel', () => {
  it('menandai pinjaman yang terlambat dan menampilkan kuota', () => {
    const due = new Date()
    due.setDate(due.getDate() - 3)
    const loan: BookLoan = {
      id: 9,
      user_id: 1,
      book_id: 1,
      loan_code: 'LN-TEST',
      borrowed_at: new Date().toISOString(),
      due_at: due.toISOString(),
      returned_at: null,
      book: book(),
    }
    const wrapper = mount(LoanPanel, {
      props: { loans: [loan], loading: false, error: '', pendingLoanId: null },
    })
    expect(wrapper.text()).toContain('Terlambat 3 hari')
    expect(wrapper.text()).toContain('1 / 2 aktif')
  })
})
