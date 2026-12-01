# PRD — Fitur Peminjaman & Pengembalian Buku (*Book Loans*)

## 1. Masalah
Aplikasi Manajemen Buku saat ini menyimpan kolom `stock` pada tabel `books`, tetapi nilai stok hanya dapat diubah secara manual melalui form edit buku. Pengguna belum dapat melakukan transaksi peminjaman atau pengembalian buku sehingga perubahan stok tidak tercatat dan tidak ada pembatasan jumlah buku yang sedang dipinjam oleh seorang pengguna.

## 2. Penggunanya siapa
Pengguna terdaftar yang telah terotentikasi melalui endpoint `/api/login` (token Sanctum) pada Sistem Manajemen Buku. Setiap pengguna mengelola daftar peminjaman miliknya sendiri pada halaman `/books`.

## 3. Out of scope
- Perhitungan denda keterlambatan pengembalian buku.
- Notifikasi pengingat jatuh tempo (email, push notification, atau WhatsApp).
- Perpanjangan masa peminjaman (*loan renewal*) dan sistem antrean/reservasi saat stok habis.
- Peminjaman lintas pengguna oleh admin (user hanya dapat meminjam dan mengembalikan pinjaman miliknya sendiri).

## 4. Acceptance criteria
1. **AC-1 — Peminjaman berhasil & stok berkurang:** `POST /api/loans` oleh pengguna terotentikasi dengan `book_id` valid dan `stock >= 1` mengembalikan `201 Created`, membuat satu baris di `book_loans` dengan `loan_code` unik, `due_at` = `borrowed_at + 7 hari`, `returned_at = null`, serta mengurangi `books.stock` sebanyak `1`.
2. **AC-2 — Stok habis ditolak:** `POST /api/loans` untuk buku dengan `stock = 0` ditolak dengan status `422 Unprocessable Entity` (`"Stok buku habis."`) dan `books.stock` tetap `0`.
3. **AC-3 — Batas maksimal 2 pinjaman aktif (aturan bisnis):** Setiap pengguna hanya boleh memiliki **maksimal 2 peminjaman aktif** (`returned_at IS NULL`) secara bersamaan; permintaan peminjaman ke-3 ditolak dengan status `422 Unprocessable Entity` (`"Maksimal 2 buku dapat dipinjam secara bersamaan."`).
4. **AC-4 — Larangan pinjam buku yang sama bersamaan (aturan bisnis):** Pengguna tidak dapat meminjam `book_id` yang sama jika masih memiliki peminjaman aktif untuk buku tersebut; permintaan duplikat ditolak dengan status `422 Unprocessable Entity` (`"Buku ini sedang Anda pinjam."`).
5. **AC-5 — Pengembalian buku & otorisasi:** `POST /api/loans/{id}/return` oleh pemilik peminjaman mengisi `returned_at`, menambah `books.stock` sebanyak `1`, dan mengembalikan `200 OK`. Pengembalian ulang atas pinjaman yang sudah dikembalikan ditolak `422`, dan percobaan pengembalian oleh pengguna lain ditolak `403`.
