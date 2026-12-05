// File: src/hooks/useRefreshOnActive.js
import { useEffect, useRef } from "react";

/**
 * Menjalankan `refresh` setiap kali tab yang sudah ter-mount dibuka kembali.
 * Tidak dijalankan pada mount pertama karena halaman memuat datanya sendiri.
 */
export function useRefreshOnActive(isActive, refresh) {
  const refreshRef = useRef(refresh);
  const wasActive = useRef(isActive);

  useEffect(() => {
    refreshRef.current = refresh;
  });

  useEffect(() => {
    const reopened = isActive && !wasActive.current;
    wasActive.current = isActive;
    if (reopened) refreshRef.current();
  }, [isActive]);
}
