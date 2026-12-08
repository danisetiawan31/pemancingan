// File: src/tour/employeeTour.js
//
// Isi panduan untuk role pegawai. Bahasa sengaja sederhana (untuk orang awam).
// Setiap langkah: { id, page, targets, title, text, side?, main? }
//   - page    : key menu di EmployeeDashboard (sama dengan `employeeNavGroups`)
//   - targets : selector `data-tour` (elemen pertama yang tampil dipakai); tanpa
//               targets, langkah tampil di tengah layar
//   - main    : ikut "Panduan alur kerja kasir"; semua langkah ikut "Panduan halaman"
// Naikkan EMPLOYEE_TOUR_VERSION bila isi berubah dan tawaran perlu muncul lagi.

export const EMPLOYEE_TOUR_VERSION = 1;

const t = (name) => `[data-tour="${name}"]`;

export const EMPLOYEE_STEPS = [
  {
    id: "welcome",
    page: "dashboard",
    main: true,
    title: "Selamat datang",
    text: "Panduan ini menunjukkan urutan kerja sehari-hari: pengunjung datang, memesan, lalu membayar.\n\nAnda hanya melihat-lihat. Tidak ada data yang berubah, dan tombol di layar tidak akan terpencet.",
  },
  {
    id: "menu",
    page: "dashboard",
    main: true,
    targets: [t("sidebar"), t("menu-button")],
    side: "right",
    title: "Menu halaman",
    text: "Semua halaman ada di menu ini, dikelompokkan menurut pekerjaan: Kedatangan, Pesanan, dan Operasional.\n\nDi HP, tekan tombol ☰ di kiri atas untuk membukanya.",
  },
  {
    id: "dash-stats",
    page: "dashboard",
    main: true,
    targets: [t("dash-stats")],
    side: "bottom",
    title: "Ringkasan hari ini",
    text: "Tiga angka penting: berapa pengunjung yang masih di kolam, berapa pesanan yang menunggu dibuat, dan berapa transaksi yang sudah selesai hari ini.",
  },
  {
    id: "dash-lists",
    page: "dashboard",
    targets: [t("dash-lists")],
    side: "top",
    title: "Pintasan",
    text: "Kiri: pengunjung yang sedang di kolam. Tombol Bayar langsung membuka halaman Pembayaran untuk orang itu.\n\nKanan: pesanan yang menunggu. Tombol Lihat Semua membuka halaman Pesanan Masuk.",
  },
  {
    id: "checkin-tabs",
    page: "checkin",
    main: true,
    targets: [t("checkin-tabs")],
    side: "bottom",
    title: "Mendaftarkan pengunjung",
    text: "Setiap pengunjung harus didaftarkan lebih dulu. Ada tiga cara:\n• Cari Manual: ketik nama atau nomor HP member.\n• Scan QR: arahkan kamera ke QR di HP member.\n• Tamu: untuk yang bukan member, dengan deposit.\n\nMulai jam tutup, pendaftaran baru ditolak. Pesanan dan pembayaran tetap bisa.",
  },
  {
    id: "checkin-content",
    page: "checkin",
    targets: [t("checkin-content")],
    side: "top",
    title: "Isi data lalu daftarkan",
    text: "Pilih orangnya, isi catatan bila perlu, lalu tekan tombol Registrasi. Setelah berhasil, ada tombol langsung ke Tambah Pesanan.\n\nBila muncul peringatan kuning \"Pernah pulang tanpa membayar\", pendaftaran tetap bisa. Itu hanya pemberitahuan.",
  },
  {
    id: "addorder-pick",
    page: "addorder",
    main: true,
    targets: [t("addorder-pick")],
    side: "bottom",
    title: "Mencatat pesanan",
    text: "Langkah pertama: pilih pengunjung yang memesan. Hanya pengunjung yang sudah terdaftar hari ini yang muncul.",
  },
  {
    id: "addorder-menu",
    page: "addorder",
    targets: [t("addorder-menu")],
    side: "top",
    title: "Pilih makanan dan minuman",
    text: "Tekan + untuk menambah jumlah, − untuk menguranginya. Sewa alat ada di bagian bawahnya.",
  },
  {
    id: "addorder-submit",
    page: "addorder",
    targets: [t("addorder-submit")],
    side: "top",
    title: "Simpan pesanan",
    text: "Cek ringkasan, lalu tekan Order Transaksi. Pesanan langsung masuk ke dapur lewat halaman Pesanan Masuk.\n\nUang belum dihitung di sini. Pembayaran dilakukan terakhir, saat pengunjung pulang.",
  },
  {
    id: "pending-filter",
    page: "pendingorder",
    targets: [t("pending-filter")],
    side: "bottom",
    title: "Pilih status pesanan",
    text: "Pesanan dikelompokkan menurut keadaannya: menunggu, diproses, selesai, atau batal. Halaman ini diperbarui sendiri tiap 30 detik.",
  },
  {
    id: "pending-list",
    page: "pendingorder",
    main: true,
    // Sorot satu baris saja: kartu utuh terlalu tinggi sehingga tertutup kotak penjelasan.
    targets: [`${t("pending-card")} [data-row]`, t("pending-list")],
    side: "top",
    title: "Pesanan masuk",
    text: "Tekan ⋮ di ujung kanan baris, lalu pilih sesuai keadaannya:\n• Proses: mulai dibuat.\n• Selesai: sudah diantar.\n• Batalkan: wajib menulis alasan, misalnya bahan habis.\n\nPegawai bisa membatalkan pesanan hari ini. Pesanan hari sebelumnya hanya bisa dibatalkan owner.",
  },
  {
    id: "menu-list",
    page: "menuavailability",
    main: true,
    targets: [t("menu-list")],
    side: "top",
    title: "Menu yang habis",
    text: "Bila bahan habis, tekan ⋮ di ujung kanan menu itu, lalu pilih Nonaktifkan supaya tidak bisa dipesan lagi. Pilih Aktifkan bila sudah ada lagi.",
  },
  {
    id: "checkout-member",
    page: "checkout",
    main: true,
    targets: [t("checkout-member")],
    side: "bottom",
    title: "Pembayaran: pilih pengunjung",
    text: "Bayar dilakukan saat pengunjung pulang. Pilih orangnya dulu. Setelah itu semua pesanannya muncul otomatis.",
  },
  {
    id: "checkout-orders",
    page: "checkout",
    targets: [t("checkout-orders")],
    side: "top",
    title: "Pesanan yang ditagih",
    text: "Semua pesanan yang tidak dibatalkan ikut ditagih, termasuk yang belum berstatus Selesai. Sistem memberi peringatan bila ada yang belum selesai.",
  },
  {
    id: "checkout-fish",
    page: "checkout",
    targets: [t("checkout-fish")],
    side: "top",
    title: "Timbang ikan",
    text: "Bila pengunjung membawa pulang ikan, isi beratnya (kg) di kolom jenis ikan yang sesuai. Harganya dihitung otomatis.",
  },
  {
    id: "checkout-penalty",
    page: "checkout",
    targets: [t("checkout-penalty")],
    side: "top",
    title: "Denda kerusakan",
    text: "Hanya bila ada alat yang rusak atau hilang. Tekan + pada jenis dendanya. Harganya sudah tetap.",
  },
  {
    id: "checkout-summary",
    page: "checkout",
    targets: [t("checkout-summary")],
    side: "left",
    title: "Ringkasan tagihan",
    text: "Total yang harus dibayar, lengkap dengan diskon member dan deposit tamu. Deposit tamu yang melebihi tagihan dikembalikan sisanya.",
  },
  {
    id: "checkout-payment",
    page: "checkout",
    main: true,
    targets: [t("checkout-payment")],
    side: "left",
    title: "Metode pembayaran",
    text: "Pilih Cash, Transfer, atau QRIS. Untuk Transfer dan QRIS, unggah foto bukti bayar. Lalu tekan Proses Pembayaran.\n\nSetelah berhasil, nota bisa dicetak atau dikirim lewat WhatsApp.",
  },
  {
    id: "arrivals-filter",
    page: "arrivals",
    targets: [t("arrivals-filter")],
    side: "bottom",
    title: "Cari pengunjung",
    text: "Pisahkan menurut member atau tamu, atau cari lewat nama.",
  },
  {
    id: "arrivals-table",
    page: "arrivals",
    main: true,
    targets: [t("arrivals-table")],
    side: "top",
    title: "Daftar kedatangan hari ini",
    text: "Untuk pengunjung yang belum pulang, tekan ⋮ di ujung kanan baris, lalu pilih Buka Pembayaran. Bila ia tidak memesan apa pun, pilih Manual Check-out supaya kunjungannya ditutup.\n\nKunjungan hari sebelumnya yang belum dibayar tampil terpisah di bagian Belum Diselesaikan.",
  },
  {
    id: "history-filter",
    page: "history",
    targets: [t("history-filter")],
    side: "bottom",
    title: "Riwayat transaksi",
    text: "Cari transaksi lama menurut tanggal atau kode. Klik satu transaksi untuk melihat rinciannya, dan nota bisa dibuka lagi dari sana.",
  },
  {
    id: "finish",
    page: "dashboard",
    main: true,
    title: "Selesai",
    text: "Urutan kerjanya: daftarkan, catat pesanan, bayar saat pulang.\n\nBila ragu, tekan tombol Bantuan di kanan atas. Di sana ada panduan halaman yang sedang dibuka dan daftar kasus yang sering terjadi.",
  },
];

/** Hanya langkah di halaman tertentu (untuk "Panduan halaman ini"). */
export const stepsForPage = (page) =>
  EMPLOYEE_STEPS.filter((s) => s.page === page && s.targets && s.id !== "menu");

export const MAIN_STEPS = EMPLOYEE_STEPS.filter((s) => s.main);

/** Teks statis untuk menu "Kasus yang sering terjadi". */
export const EMPLOYEE_CASES = [
  {
    title: "Pengunjung pulang tanpa membayar",
    body: "Kunjungannya tetap tercatat dan pesanannya menjadi tunggakan. Besok, kunjungan itu muncul di Belum Diselesaikan (Dashboard dan Kedatangan Hari Ini).\n\nBila pengunjung kembali, terima pembayarannya lewat Pembayaran. Bila tidak, laporkan ke owner: hanya owner yang bisa menghapus tunggakan atau membatalkan pesanan hari sebelumnya.\n\nMember yang kunjungan lamanya belum selesai tidak bisa mendaftar lagi.",
  },
  {
    title: "Bahan habis atau pelanggan membatalkan pesanan",
    body: "Buka Pesanan Masuk, tekan Batalkan pada pesanannya, lalu tulis alasannya. Pesanan yang dibatalkan tidak ditagih.\n\nAgar tidak dipesan lagi, nonaktifkan menunya di Ketersediaan Menu.",
  },
  {
    title: "Salah mencatat pesanan",
    body: "Batalkan pesanan yang salah di Pesanan Masuk (tulis alasannya), lalu catat ulang yang benar lewat Tambah Pesanan.",
  },
  {
    title: "Pengunjung pulang tanpa memesan apa pun",
    body: "Buka Kedatangan Hari Ini, lalu pilih Manual Check-out pada namanya. Bila ia sempat membawa ikan, proses lewat Pembayaran supaya ikannya ditimbang dan dibayar.\n\nCheck-out manual ditolak selama masih ada pesanan yang belum dibatalkan.",
  },
  {
    title: "Sudah lewat jam tutup",
    body: "Mulai jam tutup (diatur owner di Pengaturan, biasanya 19.00), pendaftaran member dan tamu baru ditolak.\n\nPengunjung yang masih di kolam tetap bisa memesan dan membayar. Melayani pesanan makanan setelah tutup diserahkan kepada pegawai.",
  },
  {
    title: "Tamu dengan deposit",
    body: "Tamu membayar deposit saat didaftarkan. Saat pulang, deposit dipakai untuk membayar tagihan, dan sisanya dikembalikan ke tamu.\n\nBila tamu tidak memesan apa pun, pakai Manual Check-out dan kembalikan deposit penuh.",
  },
  {
    title: "Ada pesanan yang belum berstatus Selesai saat membayar",
    body: "Pesanan itu tetap ditagih. Sistem hanya memberi peringatan sebelum Anda memproses pembayaran. Pastikan memang sudah diantar sebelum lanjut.",
  },
];

export const EMPLOYEE_TOUR_CONFIG = {
  role: "employee",
  version: EMPLOYEE_TOUR_VERSION,
  welcome: {
    title: "Selamat datang di Sistem Pemancingan",
    text: "Mau lihat panduan singkat (sekitar 3 menit)? Anda akan diajak mengikuti alur kerja dari pengunjung datang sampai membayar. Panduan bisa dibuka lagi kapan saja lewat tombol Bantuan.",
  },
  mainSteps: MAIN_STEPS,
  stepsForPage,
  cases: EMPLOYEE_CASES,
};
