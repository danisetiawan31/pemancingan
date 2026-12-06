// File: src/tour/storage.js
//
// Status "tawaran tour sudah dijawab", disimpan di localStorage per role dan per
// akun, sehingga tidak perlu kolom database. Naikkan `version` pada daftar langkah
// bila isi tour berubah dan tawaran perlu muncul lagi.

const storageKey = ({ role, userId, version }) =>
  `tour:${role}:${userId ?? "anon"}:v${version}`;

export function hasSeenTour(scope) {
  try {
    return localStorage.getItem(storageKey(scope)) === "1";
  } catch {
    // Mode privat / penyimpanan diblokir: anggap sudah, jangan ganggu pengguna.
    return true;
  }
}

export function markTourSeen(scope) {
  try {
    localStorage.setItem(storageKey(scope), "1");
  } catch {
    // Diabaikan: tombol Bantuan tetap tersedia.
  }
}
