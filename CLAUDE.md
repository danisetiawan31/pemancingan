# CLAUDE.md

Sistem Informasi Pemancingan Sutoyo: check-in pengunjung, pesanan, pembayaran, loyalty member, dan laporan. Monorepo `backend/` (Laravel 12 REST API, Sanctum) dan `frontend/` (React 19 + Vite, JSX, Tailwind v4, shadcn/ui). Teks UI berbahasa Indonesia.

## Perintah

```bash
# backend/
composer install
php artisan serve          # http://127.0.0.1:8000
php artisan queue:work     # notifikasi member baru
php vendor/bin/pest        # Pest di SQLite :memory:

# frontend/
npm install
npm run dev                # proxy /api -> 127.0.0.1:8000
npm run lint
npm run build
```

### Test di MySQL

Wajib untuk perubahan pada checkout atau penguncian data. Memakai MySQL Laragon (`127.0.0.1:3306`, root tanpa password) dengan database khusus `testing`, yang isinya dihapus setiap test. Tidak perlu Docker.

```bash
# sekali saja: buat database kosong "testing"
cd backend && php vendor/bin/pest -c phpunit.mysql.xml
```

`tests/TestCase.php` menghentikan test bila database bukan `:memory:` atau `testing`; jangan dilonggarkan. Helper data test ada di `tests/Support/helpers.php`. Bug yang belum diperbaiki ditandai `->group('known-bug')`.

## Menjalankan aplikasi

Butuh MySQL dan Redis; alternatifnya Laravel Sail (`backend/compose.yaml`). Frontend memakai `VITE_API_BASE_URL=/api`.

`php artisan migrate:fresh` menghapus seluruh data: hanya untuk database development.

## Arsitektur frontend

- Tiga role dengan satu route dashboard masing-masing: `/owner/dashboard`, `/employee/dashboard`, `/member/dashboard`. Halaman di dalamnya berpindah lewat state tab dan query `?tab=`, bukan route.
- Menu sidebar didefinisikan di `ownerDashboard.jsx`, `employee/EmployeeDashboard.jsx`, `member/Dashboard.jsx`; layout bersama di `components/layout/DashboardLayout.jsx`.
- `EmployeeDashboard` mempertahankan tab yang sudah dibuka tetap ter-mount (disembunyikan dengan `hidden`). Dashboard owner dan member me-unmount tab yang tidak aktif.
- Di layar mobile sidebar dirender sebagai sheet, jadi item menu tidak ada di DOM sebelum sidebar dibuka.
- Panggilan API lewat `src/services/*Service.js`. Alias import `@` = `src`.

## Aturan bisnis

- Setiap pengunjung di-check-out oleh pegawai: lewat Pembayaran, atau "Manual Check-out" bila tanpa transaksi (ditolak selama ada pesanan yang belum dibatalkan; deposit tamu dikembalikan penuh).
- Deposit tamu yang melebihi tagihan dikembalikan sisanya. Sisa voucher yang melebihi tagihan hangus.
- Semua pesanan yang tidak dibatalkan ditagih, termasuk yang belum "Selesai".
- Kedatangan lama yang belum check-out (`is_overdue`) tampil terpisah di daftar "Belum Diselesaikan", tidak dihitung sebagai kedatangan aktif. Bisa dibayar atau ditutup tanpa transaksi (catatan wajib), tetapi tidak bisa ditambah pesanan. Waktu pulangnya dicatat pada jam tutup hari kunjungan, memakai jam tutup yang berlaku saat diselesaikan.
- Jam tutup diatur owner di Pengaturan (tabel `operational_configs`, bawaan 19.00). Mulai jam itu sampai tengah malam registrasi member dan tamu ditolak; pesanan, pembayaran, dan check-out tetap bisa. Tidak ada jam buka.
- Member tidak bisa registrasi selama ada kunjungan lama yang belum diselesaikan; tidak ada penutupan otomatis.
- Tunggakan = kunjungan hari sebelumnya yang masih aktif dan punya tagihan (`Arrival::owing()`). Pegawai tetap menerima pembayarannya; pesanannya hanya bisa dibatalkan owner (menu "Tunggakan"), dan yang sudah dibatalkan tidak bisa diaktifkan lagi. Pesanan pada kedatangan yang sudah ditutup tidak bisa diubah.
- "Hapus Tunggakan" hanya oleh owner (alasan wajib): kunjungan ditutup tanpa transaksi (`written_off_at`, `written_off_by`, `write_off_reason`), pesanannya tetap `unpaid`, dan tidak bisa dibayar lagi lewat aplikasi. Deposit tamu ditandai ditahan, hanya tampil di halaman Tunggakan (tidak di Laporan Keuangan). Tagihan tamu yang tertutup deposit tidak bisa dihapus; pegawai memprosesnya lewat Pembayaran.
- Member melihat tunggakan yang masih bisa dibayar di dashboard. Registrasi member yang tunggakannya pernah dihapus diberi peringatan, tidak ditolak.
- Pendapatan bersih = tagihan setelah diskon (tidak negatif), termasuk bagian yang dibayar dari deposit tamu. Rincian metode pembayaran hanya menghitung uang yang dibayar.
- Harga denda tetap: `backend/config/penalties.php`, samakan dengan `PenaltySection.jsx`.
- Checkout, check-out manual, dan perubahan pesanan mengunci baris `arrivals` lebih dulu; ikuti urutan ini.

## Alur bisnis utama

Member daftar → disetujui owner → check-in (cari nama / scan QR / tamu dengan deposit) → pesanan (pending → processing → done) → pembayaran + timbang ikan → nota (cetak / WhatsApp) → poin dan tier.

Seeder production hanya mengisi owner, tier, konfigurasi tamu & voucher, jam tutup, jenis dan stok ikan, serta alat rental. Menu, pegawai, dan QRIS diisi owner lewat aplikasi. Data dummy hanya muncul saat `APP_ENV=local`.
