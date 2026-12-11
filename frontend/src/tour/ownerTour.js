// File: src/tour/ownerTour.js
//
// Isi panduan untuk role owner. Bahasa sengaja sederhana (untuk orang awam).
// Format langkah sama dengan `employeeTour.js`:
// { id, page, targets, title, text, side?, main? }
//   - page : key menu di OwnerDashboard (sama dengan `ownerNavGroups`)
//   - main : ikut "Panduan alur kerja"; semua langkah ikut "Panduan halaman ini"
// Naikkan OWNER_TOUR_VERSION bila isi berubah dan tawaran perlu muncul lagi.

export const OWNER_TOUR_VERSION = 1;

const t = (name) => `[data-tour="${name}"]`;
// Sorot satu baris bila tabelnya sudah berisi, agar tidak tertutup penjelasan.
const firstRow = (name) => [`${t(name)} [data-row]`, t(name)];

export const OWNER_STEPS = [
  {
    id: "welcome",
    page: "dashboard",
    main: true,
    title: "Selamat datang",
    text: "Panduan ini menunjukkan hal-hal yang biasa diurus owner: memantau usaha, mengatur akun, mengisi daftar jualan, dan melihat laporan.\n\nAnda hanya melihat-lihat. Tidak ada data yang berubah, dan tombol di layar tidak akan terpencet.",
  },
  {
    id: "menu",
    page: "dashboard",
    main: true,
    targets: [t("sidebar"), t("menu-button")],
    side: "right",
    title: "Menu halaman",
    text: "Semua halaman ada di menu ini, dikelompokkan menurut urusannya.\n\nDi HP, tekan tombol di kiri atas untuk membukanya.",
  },
  {
    id: "attention",
    page: "dashboard",
    main: true,
    targets: [t("owner-attention")],
    side: "bottom",
    title: "Perlu perhatian",
    text: "Lihat bagian ini dulu setiap membuka aplikasi. Isinya yang perlu Anda tindak: member yang menunggu persetujuan, tagihan yang belum dibayar, dan stok ikan yang menipis.\n\nTekan salah satu baris untuk membuka halamannya.",
  },
  {
    id: "stats",
    page: "dashboard",
    main: true,
    targets: [t("owner-period")],
    side: "bottom",
    title: "Pendapatan",
    text: "Pilih Hari Ini, Minggu Ini, atau Bulan Ini. Angka di bawahnya mengikuti pilihan itu: pendapatan bersih, jumlah transaksi, member baru, dan diskon.",
  },
  {
    id: "member-tabs",
    page: "members",
    targets: [t("owner-member-tabs")],
    side: "bottom",
    title: "Kelompok member",
    text: "Menunggu: baru mendaftar. Aktif: sudah disetujui. Ditolak dan Nonaktif: tidak bisa memakai akunnya.",
  },
  {
    id: "member-list",
    page: "members",
    main: true,
    targets: firstRow("owner-member-list"),
    side: "bottom",
    title: "Menyetujui member baru",
    text: "Orang yang mendaftar sendiri baru bisa memakai akunnya setelah Anda setujui.\n\nTekan ⋮ di ujung kanan baris, lalu pilih Setujui atau Tolak. Menolak harus disertai alasan.",
  },
  {
    id: "employee-add",
    page: "employees",
    main: true,
    targets: [t("owner-employee-add")],
    side: "bottom",
    title: "Membuat akun pegawai",
    text: "Tekan tombol ini untuk membuat akun bagi pegawai baru. Setiap pegawai sebaiknya punya akun sendiri, supaya tercatat siapa yang memproses tiap transaksi.",
  },
  {
    id: "employee-list",
    page: "employees",
    targets: firstRow("owner-employee-list"),
    side: "bottom",
    title: "Mengatur pegawai",
    text: "Tekan ⋮ di ujung kanan baris untuk mengubah data, mengganti password, atau menonaktifkan pegawai yang sudah berhenti.",
  },
  {
    id: "menu-add",
    page: "menus",
    main: true,
    targets: [t("owner-menu-add")],
    side: "bottom",
    title: "Menu makanan dan minuman",
    text: "Tekan + untuk menambah menu baru: nama, kategori, harga, dan foto. Menu yang tersedia bisa dipesan pegawai maupun member.",
  },
  {
    id: "menu-list",
    page: "menus",
    targets: firstRow("owner-menu-list"),
    side: "bottom",
    title: "Mengubah menu",
    text: "Tekan ⋮ di ujung kanan baris:\n• Ubah Ketersediaan: saat habis atau sudah ada lagi.\n• Jadikan Spesial: ditonjolkan di halaman depan, paling banyak 3 menu.\n• Edit: ganti harga atau foto.",
  },
  {
    id: "fish-list",
    page: "fish-types",
    main: true,
    targets: firstRow("owner-fish-list"),
    side: "bottom",
    title: "Stok ikan",
    text: "Tekan ⋮ di ujung kanan baris, lalu pilih Tambah Stok setiap kali ikan baru masuk kolam.\n\nLewat Edit, isi Batas Peringatan. Bila stok turun di bawah angka itu, muncul peringatan di Dashboard.",
  },
  {
    id: "fish-add",
    page: "fish-types",
    targets: [t("owner-fish-add")],
    side: "bottom",
    title: "Jenis ikan baru",
    text: "Tekan + untuk menambah jenis ikan beserta harga per kilogramnya.",
  },
  {
    id: "rental-add",
    page: "rental-items",
    targets: [t("owner-rental-add")],
    side: "bottom",
    title: "Alat sewa",
    text: "Tekan + untuk menambah alat yang disewakan, misalnya joran, beserta harga sewanya.",
  },
  {
    id: "rental-list",
    page: "rental-items",
    targets: firstRow("owner-rental-list"),
    side: "bottom",
    title: "Mengubah alat sewa",
    text: "Tekan ⋮ di ujung kanan baris untuk mengedit, atau menonaktifkan alat yang sedang rusak supaya tidak bisa disewa.",
  },
  {
    id: "event-add",
    page: "events",
    targets: [t("owner-event-add")],
    side: "bottom",
    title: "Acara dan pengumuman",
    text: "Tekan + untuk menulis acara atau pengumuman. Tulisan baru masih berupa draft. Buka kartunya lalu tekan Publikasi agar terlihat pengunjung.\n\nTampilan Publik menunjukkan apa yang dilihat orang.",
  },
  {
    id: "report-filter",
    page: "financial-report",
    main: true,
    targets: [t("owner-report-filter")],
    side: "bottom",
    title: "Laporan keuangan",
    text: "Pilih Harian, Mingguan, Bulanan, atau Pilih Tanggal. Di bawahnya muncul pendapatan, rinciannya, stok ikan, dan daftar transaksi.",
  },
  {
    id: "report-export",
    page: "financial-report",
    targets: [t("owner-report-export")],
    side: "top",
    title: "Simpan ke Excel",
    text: "Tombol Export Excel mengunduh daftar transaksi periode yang sedang dipilih.",
  },
  {
    id: "debts-summary",
    page: "debts",
    main: true,
    targets: [t("owner-debts-summary")],
    side: "bottom",
    title: "Tunggakan",
    text: "Tagihan pengunjung hari sebelumnya yang belum dibayar. Pembayarannya tetap diterima pegawai.\n\nHanya Anda yang bisa membatalkan pesanannya, atau menghapus tunggakan yang tidak mungkin tertagih. Keduanya wajib disertai alasan.",
  },
  {
    id: "activity",
    page: "activity-log",
    targets: [t("owner-activity-tabs")],
    side: "bottom",
    title: "Log aktivitas",
    text: "Catatan transaksi beserta pegawai yang memprosesnya, dan pesanan yang dibuat member sendiri.",
  },
  {
    id: "voucher-config",
    page: "vouchers",
    targets: [t("owner-voucher-config")],
    side: "bottom",
    title: "Nilai voucher bulanan",
    text: "Setiap tanggal 1, tiga member teratas di Leaderboard mendapat voucher otomatis. Di sini Anda menentukan nilainya.\n\nPerubahan tidak berlaku untuk voucher yang sudah terbit.",
  },
  {
    id: "leaderboard",
    page: "leaderboard",
    targets: firstRow("owner-leaderboard"),
    side: "bottom",
    title: "Peringkat member",
    text: "Member diurutkan menurut total berat ikan. Tiga teratas ditandai karena berhak mendapat voucher.",
  },
  {
    id: "settings-qris",
    page: "settings",
    main: true,
    targets: [t("owner-settings-qris")],
    side: "bottom",
    title: "Pengaturan",
    text: "Atur tiga hal di halaman ini:\n• Gambar QRIS yang ditunjukkan saat pembayaran.\n• Nominal deposit tamu.\n• Jam tutup.",
  },
  {
    id: "settings-deposit",
    page: "settings",
    targets: [t("owner-settings-deposit")],
    side: "top",
    title: "Deposit tamu",
    text: "Uang jaminan yang dibayar tamu saat datang. Sisanya dikembalikan setelah dipotong tagihan.",
  },
  {
    id: "settings-closing",
    page: "settings",
    targets: [t("owner-settings-closing")],
    side: "top",
    title: "Jam tutup",
    text: "Mulai jam ini pegawai tidak bisa mendaftarkan pengunjung baru. Pesanan dan pembayaran tetap bisa.",
  },
  {
    id: "finish",
    page: "dashboard",
    main: true,
    title: "Selesai",
    text: "Cukup biasakan satu hal: buka Dashboard dan lihat bagian Perlu perhatian.\n\nBila ragu, tekan tombol Bantuan (tanda tanya) di kanan atas. Di sana ada panduan halaman yang sedang dibuka dan daftar kasus yang sering terjadi.",
  },
];

/** Hanya langkah di halaman tertentu (untuk "Panduan halaman ini"). */
export const stepsForPage = (page) =>
  OWNER_STEPS.filter((s) => s.page === page && s.targets && s.id !== "menu");

export const MAIN_STEPS = OWNER_STEPS.filter((s) => s.main);

/** Teks statis untuk menu "Kasus yang sering terjadi". */
export const OWNER_CASES = [
  {
    title: "Ada pendaftar member baru",
    body: "Buka Member, tab Menunggu. Tekan ⋮ pada namanya, lalu pilih Setujui atau Tolak. Bila ditolak, tulis alasannya (minimal 10 karakter).",
  },
  {
    title: "Pegawai lupa password",
    body: "Buka Pegawai, tekan ⋮ pada namanya, pilih Ubah Password, lalu beri tahu password barunya.",
  },
  {
    title: "Pegawai berhenti bekerja",
    body: "Buka Pegawai, tekan ⋮ pada namanya, pilih Nonaktifkan, dan tulis alasannya. Akunnya tidak bisa dipakai lagi, tetapi riwayat transaksinya tetap tersimpan.",
  },
  {
    title: "Pelanggan pulang tanpa membayar",
    body: "Besoknya muncul di Tunggakan. Bila pelanggan kembali, pegawai menerima pembayarannya lewat halaman Pembayaran.\n\nBila tidak mungkin tertagih, tekan Hapus Tunggakan dan tulis alasannya. Setelah dihapus, tagihan itu tidak bisa dibayar lewat aplikasi.",
  },
  {
    title: "Pesanan hari sebelumnya salah dicatat",
    body: "Buka Tunggakan, cari pengunjungnya, lalu tekan Batalkan pada pesanan yang salah dan tulis alasannya. Pesanan yang dibatalkan tidak ditagih.",
  },
  {
    title: "Stok ikan hampir habis",
    body: "Setelah ikan baru masuk kolam, buka Ikan, tekan ⋮ pada jenis ikannya, pilih Tambah Stok, lalu isi jumlah kilogramnya.",
  },
  {
    title: "Menu habis atau harganya berubah",
    body: "Buka Menu, tekan ⋮ pada menunya. Pilih Ubah Ketersediaan bila habis, atau Edit untuk mengganti harga.",
  },
  {
    title: "Mengganti QRIS, deposit, atau jam tutup",
    body: "Buka Pengaturan. Ubah bagian yang dimaksud, lalu tekan tombol Simpan di bagian itu.",
  },
];

export const OWNER_TOUR_CONFIG = {
  role: "owner",
  version: OWNER_TOUR_VERSION,
  welcome: {
    title: "Selamat datang di Sistem Pemancingan",
    text: "Mau lihat panduan singkat (sekitar 3 menit)? Anda akan diajak melihat hal-hal yang biasa diurus owner. Panduan bisa dibuka lagi kapan saja lewat tombol Bantuan.",
  },
  mainSteps: MAIN_STEPS,
  stepsForPage,
  cases: OWNER_CASES,
};
