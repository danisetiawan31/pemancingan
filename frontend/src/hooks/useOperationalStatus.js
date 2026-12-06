// File: src/hooks/useOperationalStatus.js
import { useEffect, useState } from "react";
import employeeService from "@/services/employeeService";

const CHECK_INTERVAL_MS = 60_000;

/**
 * Jam tutup dan status tutup menurut server. Diperiksa ulang tiap menit dan
 * setiap `refreshKey` berubah, sehingga peringatan muncul tanpa memuat ulang.
 */
export function useOperationalStatus(refreshKey) {
  const [status, setStatus] = useState({ isClosed: false, closingTime: null });

  useEffect(() => {
    let cancelled = false;

    const load = async () => {
      try {
        const res = await employeeService.getOperationalConfig();
        if (!cancelled && res.success) {
          setStatus({
            isClosed: res.data.is_closed,
            closingTime: res.data.closing_time,
          });
        }
      } catch {
        // Status terakhir dipertahankan; server tetap menolak registrasi setelah tutup.
      }
    };

    load();
    const timer = setInterval(load, CHECK_INTERVAL_MS);

    return () => {
      cancelled = true;
      clearInterval(timer);
    };
  }, [refreshKey]);

  return status;
}
