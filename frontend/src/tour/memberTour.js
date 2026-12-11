// File: src/tour/memberTour.js
//
// Isi panduan untuk role member. Bahasa sengaja sederhana (untuk orang awam).
// Format langkah sama dengan `employeeTour.js`:
// { id, page, targets, title, text, side?, main? }
//   - page : key menu di member/Dashboard (sama dengan `memberNavGroups`)
//   - main : ikut "Panduan alur kerja"; semua langkah ikut "Panduan halaman ini"
// Naikkan MEMBER_TOUR_VERSION bila isi berubah dan tawaran perlu muncul lagi.

export const MEMBER_TOUR_VERSION = 1;

const t = (name) => `[data-tour="${name}"]`;
// Sorot satu baris bila tabelnya sudah berisi, agar tidak tertutup penjelasan.
const firstRow = (name) => [`${t(name)} [data-row]`, t(name)];

export const MEMBER_STEPS = [
  {
    id: "welcome",
    page: "home",
    main: true,
    title: "Selamat datang",
    text: "Panduan ini menunjukkan cara memakai akun member: check-in, memesan makanan, melihat poin, dan mendapat voucher.\n\nAnda hanya melihat-lihat. Tidak ada data yang berubah, dan tombol di layar tidak akan terpencet.",
  },
  {
    id: "menu",
    page: "home",
    main: true,
    targets: [t("sidebar"), t("menu-button")],
    side: "right",
    title: "Menu halaman",
    text: "Semua halaman ada di menu ini.\n\nDi HP, tekan tombol di kiri atas untuk membukanya.",
  },
  {
    id: "card",
    page: "home",
    main: true,
    targets: [t("member-card")],
    side: "bottom",
    title: "Kartu member Anda",
    text: "Saat datang, tunjukkan kode QR ini kepada pegawai untuk check-in. Ketuk gambarnya agar lebih besar.",
  },
  {
    id: "tier",
    page: "home",
    main: true,
    targets: [t("member-tier")],
    side: "top",
    title: "Poin dan tier",
    text: "Anda mendapat 1 poin setiap Rp10.000 belanja. Makin banyak poin, tier Anda naik dan diskon ikan makin besar.",
  },
  {
    id: "voucher",
    page: "home",
    main: true,
    targets: [t("member-voucher")],
    side: "top",
    title: "Voucher",
    text: "Voucher otomatis memotong tagihan pada pembayaran berikutnya, jadi tidak perlu diapa-apakan.\n\nBila nilainya lebih besar dari tagihan, sisanya hangus.",
  },
  {
    id: "order-menu",
    page: "order",
    main: true,
    targets: firstRow("member-menu"),
    side: "bottom",
    title: "Memesan makanan dan minuman",
    text: "Tekan + pada menu yang diinginkan, lalu tekan Kirim Pesanan di bagian bawah.\n\nPesanan hanya bisa dikirim setelah Anda check-in hari ini. Bayarnya nanti, sekalian saat pulang.",
  },
  {
    id: "order-status",
    page: "order",
    main: true,
    targets: [t("member-order-status")],
    side: "top",
    title: "Status pesanan",
    text: "Pesanan hari ini muncul di sini beserta statusnya, dari menunggu, diproses, sampai selesai.",
  },
  {
    id: "history",
    page: "history",
    main: true,
    targets: [`${t("member-history")} tbody tr`, t("member-history")],
    side: "bottom",
    title: "Riwayat transaksi",
    text: "Daftar pembayaran Anda. Ketuk salah satu baris untuk melihat rinciannya, termasuk diskon dan poin yang didapat.",
  },
  {
    id: "leaderboard",
    page: "leaderboard",
    main: true,
    targets: [t("member-rank")],
    side: "bottom",
    title: "Peringkat",
    text: "Peringkat dihitung dari total berat ikan yang Anda dapat.\n\nSetiap tanggal 1, tiga peringkat teratas mendapat voucher.",
  },
  {
    id: "finish",
    page: "home",
    main: true,
    title: "Selesai",
    text: "Setiap datang, buka Dashboard dan tunjukkan kode QR Anda.\n\nBila ragu, tekan tombol Bantuan (tanda tanya) di kanan atas. Di sana ada panduan halaman yang sedang dibuka dan daftar kasus yang sering terjadi.",
  },
];

/** Hanya langkah di halaman tertentu (untuk "Panduan halaman ini"). */
export const stepsForPage = (page) =>
  MEMBER_STEPS.filter((s) => s.page === page && s.targets && s.id !== "menu");

export const MAIN_STEPS = MEMBER_STEPS.filter((s) => s.main);

/** Teks statis untuk menu "Kasus yang sering terjadi". */
export const MEMBER_CASES = [
  {
    title: "Tidak bisa mengirim pesanan",
    body: "Pesanan hanya bisa dikirim setelah Anda check-in hari ini. Temui pegawai dan tunjukkan kode QR Anda, lalu coba kirim lagi.",
  },
  {
    title: "Salah pesan",
    body: "Segera beri tahu pegawai supaya pesanannya dibatalkan. Pesanan yang dibatalkan tidak ditagih.",
  },
  {
    title: "Muncul tulisan tunggakan",
    body: "Ada tagihan dari kunjungan sebelumnya yang belum dibayar. Selesaikan di kasir. Selama belum lunas, Anda tidak bisa check-in lagi.",
  },
  {
    title: "Cara memakai voucher",
    body: "Tidak perlu dipilih. Voucher otomatis memotong tagihan saat Anda membayar, satu voucher untuk satu pembayaran.\n\nBila nilainya lebih besar dari tagihan, sisanya hangus.",
  },
  {
    title: "Kode QR tidak bisa ditunjukkan",
    body: "Sebutkan nama, nomor HP, atau Member ID Anda kepada pegawai. Pegawai bisa mencarinya tanpa kode QR.",
  },
];

export const MEMBER_TOUR_CONFIG = {
  role: "member",
  version: MEMBER_TOUR_VERSION,
  welcome: {
    title: "Selamat datang di Sistem Pemancingan",
    text: "Mau lihat panduan singkat (sekitar 2 menit)? Anda akan diajak melihat cara memakai akun member. Panduan bisa dibuka lagi kapan saja lewat tombol Bantuan.",
  },
  mainSteps: MAIN_STEPS,
  stepsForPage,
  cases: MEMBER_CASES,
};
