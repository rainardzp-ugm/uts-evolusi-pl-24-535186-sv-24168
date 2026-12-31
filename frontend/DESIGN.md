# Design contract — Sistem Manajemen Buku

## Produk dan pengguna
Alat kerja kecil untuk perpustakaan: pengguna yang sudah login mengelola
katalog buku dan meminjam/mengembalikan buku (maks. 2 pinjaman aktif,
jatuh tempo 7 hari). Dipakai berulang kali sehari, jadi yang diutamakan
adalah kemudahan memindai data, bukan dekorasi.

## Tugas utama per layar
| Layar | Tugas utama | Tugas sekunder |
|---|---|---|
| Masuk | Masuk dengan email + password | — |
| Katalog | Meminjam buku dan melihat sisa kuota | Mengembalikan pinjaman, tambah/ubah/hapus buku |

## Arah visual
- Nuansa "kartu katalog": latar kertas hangat, teks warna tinta, satu warna
  aksen hijau tua untuk aksi utama. Merah hanya untuk aksi yang merusak dan
  status terlambat, amber untuk status yang perlu perhatian.
- Judul memakai serif bawaan sistem (Iowan Old Style / Georgia), UI memakai
  sans bawaan sistem. Tidak ada font eksternal (tanpa request pihak ketiga).
- Kode pinjaman dan angka memakai `tabular-nums` / monospace agar rapi.
- Tidak ada gradien, emoji, ilustrasi, atau angka statistik karangan. Setiap
  angka di layar berasal dari API.

## Token (src/styles/tokens.css)
Semua warna, spasi, radius, bayangan, dan ukuran huruf hanya diambil dari
variabel `--color-*`, `--space-*`, `--radius-*`, `--shadow-*`, `--text-*`.
Komponen tidak boleh menulis nilai hex sendiri.

## Komponen (src/components/ui)
| Komponen | Kegunaan |
|---|---|
| `UiButton` | variant `primary` / `secondary` / `ghost` / `danger`, size `sm` / `md`, prop `loading` |
| `UiField` | label + input + pesan bantuan/eror, terhubung lewat `aria-describedby` |
| `UiBadge` | status singkat: `neutral` / `success` / `warning` / `danger` |
| `UiAlert` | pesan sebaris di dalam halaman (eror muat data, eror form) |
| `UiToast` | umpan balik singkat setelah aksi, `aria-live="polite"` |
| `UiDialog` | konfirmasi aksi merusak (hapus buku), fokus terkunci, Esc menutup |
| `UiEmptyState` | keadaan kosong dengan satu langkah berikutnya |
| `UiSkeleton` | placeholder saat memuat |

## State wajib
- Memuat: skeleton di tabel katalog dan panel pinjaman.
- Kosong: katalog kosong (ajakan tambah buku), belum ada pinjaman.
- Eror: gagal memuat (dengan tombol coba lagi), eror validasi per field (422),
  penolakan aturan bisnis dari API ditampilkan apa adanya.
- Nonaktif: tombol Pinjam nonaktif dengan alasan tertulis (stok habis,
  sedang dipinjam, kuota penuh).
- Proses: tombol yang sedang memproses menampilkan teks progres dan tidak
  bisa diklik dua kali.
- Sesi habis (401): kembali ke halaman masuk dengan pesan.
- Terlambat: pinjaman aktif yang lewat jatuh tempo diberi badge merah.

## Responsif
- >= 960px: katalog (kiri) dan panel pinjaman (kanan, 340px).
- < 960px: panel pinjaman di atas katalog.
- < 640px: tabel katalog berubah menjadi daftar kartu.
