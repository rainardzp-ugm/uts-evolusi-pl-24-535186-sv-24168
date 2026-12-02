<template>
  <div style="max-width: 900px; margin: 30px auto; padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
      <h2>Manajemen Data Buku & Peminjaman</h2>
      <button @click="handleLogout" style="padding: 8px 16px; background-color: #f44336; color: white; border: none; cursor: pointer;">
        Logout
      </button>
    </div>

    <!-- Banner Notifikasi Peminjaman / Pengembalian -->
    <div
      v-if="statusMessage"
      :style="{
        padding: '10px 14px',
        marginBottom: '16px',
        borderRadius: '4px',
        backgroundColor: isErrorStatus ? '#ffebee' : '#e8f5e9',
        color: isErrorStatus ? '#c62828' : '#2e7d32',
        border: isErrorStatus ? '1px solid #ef9a9a' : '1px solid #a5d6a7'
      }"
    >
      {{ statusMessage }}
    </div>

    <!-- Form Tambah / Edit -->
    <div style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
      <h3>{{ isEditing ? 'Edit Buku' : 'Tambah Buku Baru' }}</h3>
      <form @submit.prevent="handleSubmit">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
          <input type="text" v-model="form.title" placeholder="Judul Buku" required style="padding: 8px;" />
          <input type="text" v-model="form.author" placeholder="Penulis" required style="padding: 8px;" />
          <input type="number" v-model="form.year" placeholder="Tahun Terbit" required style="padding: 8px;" />
          <input type="number" v-model="form.stock" placeholder="Stok" required style="padding: 8px;" />
        </div>
        <button type="submit" style="padding: 8px 16px; background-color: #2196F3; color: white; border: none; cursor: pointer;">
          {{ isEditing ? 'Perbarui' : 'Simpan' }}
        </button>
        <button v-if="isEditing" type="button" @click="resetForm" style="margin-left: 10px; padding: 8px 16px; background-color: #9e9e9e; color: white; border: none; cursor: pointer;">
          Batal
        </button>
      </form>
    </div>

    <!-- Tabel Data Buku -->
    <h3>Daftar Buku</h3>
    <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
      <thead>
        <tr style="background-color: #eee;">
          <th>No</th>
          <th>Judul</th>
          <th>Penulis</th>
          <th>Tahun</th>
          <th>Stok</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="books.length === 0">
          <td colspan="6" style="text-align: center;">Belum ada data buku.</td>
        </tr>
        <tr v-for="(book, index) in books" :key="book.id">
          <td>{{ index + 1 }}</td>
          <td>{{ book.title }}</td>
          <td>{{ book.author }}</td>
          <td>{{ book.year }}</td>
          <td>{{ book.stock }}</td>
          <td>
            <button
              @click="borrowBook(book.id)"
              :disabled="book.stock < 1"
              :style="{
                marginRight: '5px',
                background: book.stock < 1 ? '#bdbdbd' : '#4CAF50',
                color: 'white',
                border: 'none',
                padding: '5px 10px',
                cursor: book.stock < 1 ? 'not-allowed' : 'pointer'
              }"
            >
              Pinjam
            </button>
            <button @click="editBook(book)" style="margin-right: 5px; background: #ff9800; color: white; border: none; padding: 5px 10px; cursor: pointer;">
              Edit
            </button>
            <button @click="deleteBook(book.id)" style="background: #f44336; color: white; border: none; padding: 5px 10px; cursor: pointer;">
              Hapus
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Tabel Peminjaman Saya -->
    <h3>Daftar Peminjaman Saya (Maks. 2 Aktif)</h3>
    <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse;">
      <thead>
        <tr style="background-color: #eee;">
          <th>Kode Pinjam</th>
          <th>Judul Buku</th>
          <th>Tanggal Pinjam</th>
          <th>Jatuh Tempo</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="loans.length === 0">
          <td colspan="6" style="text-align: center;">Belum ada riwayat peminjaman.</td>
        </tr>
        <tr v-for="loan in loans" :key="loan.id">
          <td><code>{{ loan.loan_code }}</code></td>
          <td>{{ loan.book?.title ?? `Buku #${loan.book_id}` }}</td>
          <td>{{ formatDate(loan.borrowed_at) }}</td>
          <td>{{ formatDate(loan.due_at) }}</td>
          <td>
            <span
              :style="{
                padding: '3px 8px',
                borderRadius: '4px',
                fontSize: '12px',
                backgroundColor: loan.returned_at ? '#e0e0e0' : '#fff3e0',
                color: loan.returned_at ? '#424242' : '#e65100'
              }"
            >
              {{ loan.returned_at ? 'Dikembalikan' : 'Aktif' }}
            </span>
          </td>
          <td>
            <button
              v-if="!loan.returned_at"
              @click="returnBook(loan.id)"
              style="background: #2196F3; color: white; border: none; padding: 5px 10px; cursor: pointer;"
            >
              Kembalikan
            </button>
            <span v-else style="color: #757575; font-size: 13px;">Selesai</span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '../services/api';

interface Book {
  id: number;
  title: string;
  author: string;
  year: number;
  stock: number;
}

interface BookLoan {
  id: number;
  user_id: number;
  book_id: number;
  loan_code: string;
  borrowed_at: string;
  due_at: string;
  returned_at: string | null;
  book?: Book;
}

const books = ref<Book[]>([]);
const loans = ref<BookLoan[]>([]);
const isEditing = ref(false);
const editingId = ref<number | null>(null);
const statusMessage = ref('');
const isErrorStatus = ref(false);
const router = useRouter();

const form = ref({
  title: '',
  author: '',
  year: '' as number | string,
  stock: '' as number | string
});

const setStatus = (message: string, isError = false) => {
  statusMessage.value = message;
  isErrorStatus.value = isError;
};

const formatDate = (isoString: string) => {
  if (!isoString) return '-';
  return new Date(isoString).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short'
  });
};

const fetchBooks = async () => {
  try {
    const response = await api.get('/books');
    books.value = response.data.data;
  } catch (error: any) {
    if (error.response && error.response.status === 401) {
      router.push('/');
    }
  }
};

const fetchLoans = async () => {
  try {
    const response = await api.get('/loans');
    loans.value = response.data.data;
  } catch (error: any) {
    if (error.response && error.response.status === 401) {
      router.push('/');
    }
  }
};

const handleSubmit = async () => {
  try {
    if (isEditing.value && editingId.value) {
      await api.put(`/books/${editingId.value}`, form.value);
      setStatus('Data buku berhasil diperbarui.');
    } else {
      await api.post('/books', form.value);
      setStatus('Buku baru berhasil ditambahkan.');
    }
    resetForm();
    await fetchBooks();
  } catch (error) {
    setStatus('Gagal menyimpan data buku!', true);
  }
};

const borrowBook = async (bookId: number) => {
  try {
    const response = await api.post('/loans', { book_id: bookId });
    setStatus(response.data.message || 'Buku berhasil dipinjam.');
    await Promise.all([fetchBooks(), fetchLoans()]);
  } catch (error: any) {
    const message = error.response?.data?.message || 'Gagal meminjam buku.';
    setStatus(message, true);
  }
};

const returnBook = async (loanId: number) => {
  try {
    const response = await api.post(`/loans/${loanId}/return`);
    setStatus(response.data.message || 'Buku berhasil dikembalikan.');
    await Promise.all([fetchBooks(), fetchLoans()]);
  } catch (error: any) {
    const message = error.response?.data?.message || 'Gagal mengembalikan buku.';
    setStatus(message, true);
  }
};

const editBook = (book: Book) => {
  isEditing.value = true;
  editingId.value = book.id;
  form.value = {
    title: book.title,
    author: book.author,
    year: book.year,
    stock: book.stock
  };
};

const deleteBook = async (id: number) => {
  if (confirm('Yakin ingin menghapus buku ini?')) {
    try {
      await api.delete(`/books/${id}`);
      setStatus('Buku berhasil dihapus.');
      await Promise.all([fetchBooks(), fetchLoans()]);
    } catch (error) {
      setStatus('Gagal menghapus buku!', true);
    }
  }
};

const resetForm = () => {
  isEditing.value = false;
  editingId.value = null;
  form.value = { title: '', author: '', year: '', stock: '' };
};

const handleLogout = async () => {
  try {
    await api.post('/logout');
  } catch (e) {
    // Abaikan jika token expired
  } finally {
    localStorage.removeItem('token');
    router.push('/');
  }
};

onMounted(() => {
  fetchBooks();
  fetchLoans();
});
</script>
