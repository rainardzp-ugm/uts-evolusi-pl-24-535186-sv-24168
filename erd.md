# ERD — Fitur Peminjaman Buku (`book_loans`)

## Diagram Relasi Entitas

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        timestamp created_at
        timestamp updated_at
    }

    BOOKS {
        bigint id PK
        varchar title
        varchar author
        int year
        int stock
        timestamp created_at
        timestamp updated_at
    }

    BOOK_LOANS {
        bigint id PK
        bigint user_id FK "NOT NULL"
        bigint book_id FK "NOT NULL"
        varchar loan_code UK "NOT NULL, max 32"
        timestamp borrowed_at "NOT NULL"
        timestamp due_at "NOT NULL"
        timestamp returned_at "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ BOOK_LOANS : "memiliki (1:N)"
    BOOKS ||--o{ BOOK_LOANS : "dipinjam dalam (1:N)"
```

## Spesifikasi Kolom `book_loans`

| Kolom | Tipe Data | Nullable | Constraint / Index | Keterangan |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `NO` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identifier unik transaksi peminjaman |
| `user_id` | `BIGINT UNSIGNED` | `NO` | `FOREIGN KEY -> users(id) ON DELETE CASCADE` | Peminjam (user terotentikasi) |
| `book_id` | `BIGINT UNSIGNED` | `NO` | `FOREIGN KEY -> books(id) ON DELETE CASCADE` | Buku yang dipinjam |
| `loan_code` | `VARCHAR(32)` | `NO` | `UNIQUE` | Kode unik peminjaman (mis. `LN-20261201-XXXX`) |
| `borrowed_at` | `TIMESTAMP` | `NO` | - | Waktu peminjaman dilakukan |
| `due_at` | `TIMESTAMP` | `NO` | - | Batas waktu pengembalian (`borrowed_at + 7 hari`) |
| `returned_at` | `TIMESTAMP` | `YES` | `INDEX(user_id, returned_at)` | `NULL` jika masih dipinjam, terisi saat dikembalikan |
| `created_at` | `TIMESTAMP` | `YES` | - | Timestamp dibuat |
| `updated_at` | `TIMESTAMP` | `YES` | - | Timestamp diperbarui |

## Aturan yang Ditegakkan di Level Database vs Aplikasi

1. **Ditegakkan langsung oleh Database (Migration):**
   - **Referential Integrity (`FOREIGN KEY`):** `user_id` merujuk `users.id` dan `book_id` merujuk `books.id` dengan `ON DELETE CASCADE`, mencegah record peminjaman yatim (*orphan*).
   - **Uniqueness (`UNIQUE`):** `loan_code` unik di seluruh tabel `book_loans`.
   - **Nullability (`NOT NULL` / `NULLABLE`):** `user_id`, `book_id`, `loan_code`, `borrowed_at`, `due_at` wajib terisi (`NOT NULL`), sedangkan `returned_at` bersifat `NULLABLE` untuk merepresentasikan status peminjaman aktif.
   - **Index Kinerja:** Composite index `(user_id, returned_at)` untuk mempercepat pengecekan jumlah peminjaman aktif milik user.
2. **Ditegakkan oleh Aplikasi dalam Database Transaction (`lockForUpdate`):**
   - Batas maksimal **2 peminjaman aktif** per `user_id` (AC-3).
   - Larangan meminjam `book_id` yang sama secara bersamaan ketika masih aktif (AC-4).
   - Validasi `books.stock >= 1` sebelum dekremen atomik stok buku (AC-2).
