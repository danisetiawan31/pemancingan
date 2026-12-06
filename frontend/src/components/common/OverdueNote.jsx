// File: src/components/common/OverdueNote.jsx

import { formatCurrency, formatDate } from "@/utils/utils";

/** Penanda kunjungan hari sebelumnya yang belum diselesaikan. */
export function OverdueNote({ arrival }) {
  if (!arrival.is_overdue) return null;

  return (
    <p className="text-xs font-medium text-amber-600">
      Belum check-out sejak {formatDate(arrival.check_in_at)}
      {arrival.unpaid_total > 0 && (
        <span className="text-red-600">
          {" "}
          · Tunggakan {formatCurrency(arrival.unpaid_total)}
        </span>
      )}
    </p>
  );
}
