<template>
  <div class="page">
    <AppHeader :email="email" :logging-out="loggingOut" @logout="handleLogout" />

    <main class="page__body">
      <BookCatalog
        class="page__catalog"
        :books="books"
        :loading="loadingBooks"
        :error="booksError"
        :borrowed-book-ids="borrowedBookIds"
        :quota-full="quotaFull"
        :pending-book-id="pendingBookId"
        @add="openForm(null)"
        @edit="openForm"
        @delete="confirmDelete"
        @borrow="borrowBook"
        @retry="fetchBooks"
      />

      <LoanPanel
        class="page__loans"
        :loans="loans"
        :loading="loadingLoans"
        :error="loansError"
        :pending-loan-id="pendingLoanId"
        @return="returnBook"
        @retry="fetchLoans"
      />
    </main>

    <BookFormDialog
      :open="formOpen"
      :book="editingBook"
      :saving="saving"
      :server-errors="formServerErrors"
      :error-message="formError"
      @close="closeForm"
      @submit="saveBook"
    />

    <UiDialog :open="!!deleting" title="Hapus buku?" @close="deleting = null">
      <p>
        <strong>{{ deleting?.title }}</strong> akan dihapus dari katalog beserta riwayat
        peminjamannya. Tindakan ini tidak dapat dibatalkan.
      </p>
      <template #actions>
        <UiButton :disabled="removing" @click="deleting = null">Batal</UiButton>
        <UiButton variant="danger" :loading="removing" @click="deleteBook">
          {{ removing ? 'Menghapus…' : 'Hapus buku' }}
        </UiButton>
      </template>
    </UiDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'
import { apiFieldErrors, apiMessage, apiStatus, session } from '../services/session'
import { UiButton, UiDialog, useToast } from '../components/ui'
import AppHeader from '../components/books/AppHeader.vue'
import BookCatalog from '../components/books/BookCatalog.vue'
import BookFormDialog from '../components/books/BookFormDialog.vue'
import LoanPanel from '../components/books/LoanPanel.vue'
import { MAX_ACTIVE_LOANS, type Book, type BookInput, type BookLoan } from '../types/library'

const router = useRouter()
const toast = useToast()
const email = session.email

const books = ref<Book[]>([])
const loans = ref<BookLoan[]>([])
const loadingBooks = ref(true)
const loadingLoans = ref(true)
const booksError = ref('')
const loansError = ref('')

const pendingBookId = ref<number | null>(null)
const pendingLoanId = ref<number | null>(null)

const formOpen = ref(false)
const editingBook = ref<Book | null>(null)
const saving = ref(false)
const formError = ref('')
const formServerErrors = ref<Record<string, string>>({})

const deleting = ref<Book | null>(null)
const removing = ref(false)
const loggingOut = ref(false)

const activeLoans = computed(() => loans.value.filter((l) => !l.returned_at))
const borrowedBookIds = computed(() => new Set(activeLoans.value.map((l) => l.book_id)))
const quotaFull = computed(() => activeLoans.value.length >= MAX_ACTIVE_LOANS)

async function fetchBooks() {
  booksError.value = ''
  try {
    const { data } = await api.get('/books')
    books.value = data.data
  } catch (error) {
    if (apiStatus(error) !== 401) booksError.value = apiMessage(error, 'Periksa koneksi lalu coba lagi.')
  } finally {
    loadingBooks.value = false
  }
}

async function fetchLoans() {
  loansError.value = ''
  try {
    const { data } = await api.get('/loans')
    loans.value = data.data
  } catch (error) {
    if (apiStatus(error) !== 401) loansError.value = apiMessage(error, 'Pinjaman gagal dimuat.')
  } finally {
    loadingLoans.value = false
  }
}

const refreshAll = () => Promise.all([fetchBooks(), fetchLoans()])

async function borrowBook(book: Book) {
  pendingBookId.value = book.id
  try {
    const { data } = await api.post('/loans', { book_id: book.id })
    toast.success(data.message || `“${book.title}” berhasil dipinjam.`)
    await refreshAll()
  } catch (error) {
    toast.error(apiMessage(error, 'Gagal meminjam buku.'))
    await refreshAll()
  } finally {
    pendingBookId.value = null
  }
}

async function returnBook(loan: BookLoan) {
  pendingLoanId.value = loan.id
  try {
    const { data } = await api.post(`/loans/${loan.id}/return`)
    toast.success(data.message || 'Buku berhasil dikembalikan.')
    await refreshAll()
  } catch (error) {
    toast.error(apiMessage(error, 'Gagal mengembalikan buku.'))
  } finally {
    pendingLoanId.value = null
  }
}

function openForm(book: Book | null) {
  editingBook.value = book
  formError.value = ''
  formServerErrors.value = {}
  formOpen.value = true
}

function closeForm() {
  if (saving.value) return
  formOpen.value = false
}

async function saveBook(input: BookInput) {
  saving.value = true
  formError.value = ''
  formServerErrors.value = {}
  try {
    if (editingBook.value) {
      await api.put(`/books/${editingBook.value.id}`, input)
      toast.success('Perubahan buku disimpan.')
    } else {
      await api.post('/books', input)
      toast.success(`“${input.title}” ditambahkan ke katalog.`)
    }
    formOpen.value = false
    await fetchBooks()
  } catch (error) {
    if (apiStatus(error) === 422) {
      formServerErrors.value = apiFieldErrors(error)
    } else {
      formError.value = apiMessage(error, 'Data buku gagal disimpan.')
    }
  } finally {
    saving.value = false
  }
}

function confirmDelete(book: Book) {
  deleting.value = book
}

async function deleteBook() {
  if (!deleting.value) return
  const book = deleting.value
  removing.value = true
  try {
    await api.delete(`/books/${book.id}`)
    toast.success(`“${book.title}” dihapus.`)
    deleting.value = null
    await refreshAll()
  } catch (error) {
    toast.error(apiMessage(error, 'Buku gagal dihapus.'))
  } finally {
    removing.value = false
  }
}

async function handleLogout() {
  loggingOut.value = true
  try {
    await api.post('/logout')
  } catch {
    // Token mungkin sudah tidak berlaku; sesi lokal tetap dihapus.
  } finally {
    session.clear()
    loggingOut.value = false
    await router.push({ name: 'login' })
  }
}

onMounted(refreshAll)
</script>

<style scoped>
.page {
  min-height: 100vh;
}

.page__body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 340px;
  grid-template-areas: 'catalog loans';
  align-items: start;
  gap: var(--space-8);
  max-width: var(--layout-max);
  margin: 0 auto;
  padding: var(--space-8) var(--space-6) var(--space-12);
}
.page__catalog {
  grid-area: catalog;
}
.page__loans {
  grid-area: loans;
  position: sticky;
  top: var(--space-6);
}

@media (max-width: 960px) {
  .page__body {
    grid-template-columns: minmax(0, 1fr);
    grid-template-areas:
      'loans'
      'catalog';
    gap: var(--space-6);
  }
  .page__loans {
    position: static;
  }
}

@media (max-width: 640px) {
  .page__body {
    padding: var(--space-5) var(--space-4) var(--space-10);
  }
}
</style>
