# Implementation Plan — Fitur Peminjaman Buku (*Book Loans*)

Setiap langkah di bawah berdiri sendiri, dapat diverifikasi selesai/gagal secara independen, dan dipetakan **1 langkah = 1 commit**.

## Langkah 1: Spesifikasi Produk, ERD, Kontrak API, dan Rencana Kerja
- **Target file:** `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`
- **Kriteria selesai:** Keempat dokumen tersedia di root repositori, konsisten pada seluruh aturan bisnis (AC-1 s/d AC-5), constraint skema, dan status code HTTP (`200`, `201`, `401`, `403`, `404`, `422`).
- **Commit:** `docs: add PRD, ERD, OpenAPI spec, and implementation plan for book loans`

## Langkah 2: Skema Database (`book_loans`) dan Relasi Model Eloquent
- **Target file:** `backend/database/migrations/2026_12_01_000001_create_book_loans_table.php`, `backend/app/Models/BookLoan.php`, `backend/app/Models/Book.php`, `backend/app/Models/User.php`
- **Kriteria selesai:** Migrasi berhasil dijalankan (`php artisan migrate`), constraint `FOREIGN KEY`, `UNIQUE (loan_code)`, `NOT NULL`, dan `NULLABLE (returned_at)` terbentuk di skema database, serta model `BookLoan`, `Book`, dan `User` mendefinisikan relasi yang sesuai.
- **Commit:** `feat(db): add book_loans migration and BookLoan model`

## Langkah 3: Automated Feature Tests — Fase TDD Merah (Red)
- **Target file:** `backend/tests/Feature/ApiBookLoanTest.php`
- **Kriteria selesai:** Seluruh acceptance criteria (AC-1 s/d AC-5, termasuk penolakan 422 pada peminjaman ke-3 dan duplikat buku aktif) tertulis sebagai automated test. Ketika `composer test` dijalankan, test baru **gagal (RED)** karena endpoint belum diimplementasikan.
- **Commit:** `test: add failing feature tests for book loan acceptance criteria`

## Langkah 4: Implementasi Endpoint Backend Peminjaman & Pengembalian Buku — Fase TDD Hijau (Green)
- **Target file:** `backend/app/Http/Controllers/Api/BookLoanController.php`, `backend/routes/api.php`
- **Kriteria selesai:** Endpoint `GET /api/loans`, `POST /api/loans`, dan `POST /api/loans/{id}/return` selesai diimplementasikan di bawah middleware `auth:sanctum`. Saat `composer test` dijalankan kembali, seluruh test (termasuk `ApiBookLoanTest.php` tanpa modifikasi apa pun pada file test) **lulus (GREEN)**.
- **Commit:** `feat(api): implement book loan and return endpoints`

## Langkah 5: Integrasi Antarmuka Frontend (Vue.js) & Verifikasi Docker Compose
- **Target file:** `frontend/src/views/BookView.vue`
- **Kriteria selesai:** Halaman `/books` menampilkan tombol **Pinjam** pada daftar buku dan tabel **Peminjaman Saya** beserta tombol **Kembalikan** serta pesan error aturan bisnis dari API. Build frontend (`npm run build`) sukses, seluruh container berjalan lewat `docker compose up -d --build`, dan alur pinjam/kembalikan bekerja dari browser.
- **Commit:** `feat(frontend): add book borrowing and return UI in BookView`
