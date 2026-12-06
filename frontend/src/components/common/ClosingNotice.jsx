// File: src/components/common/ClosingNotice.jsx

import { cn, formatClock } from "@/utils/utils";

/** Peringatan setelah jam tutup tentang pengunjung yang belum diselesaikan. */
export function ClosingNotice({ operational, todayCount, overdueCount, action }) {
  if (!operational?.isClosed) return null;

  const todayDone = todayCount === 0;
  const hasUnfinished = !todayDone || overdueCount > 0;

  return (
    <div
      role="status"
      className={cn(
        "flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4",
        todayDone
          ? "border-emerald-500/40 bg-emerald-500/10"
          : "border-amber-500/50 bg-amber-500/10",
      )}
    >
      <div className="min-w-0 space-y-1">
        <p className="text-sm font-semibold text-foreground">
          Sudah lewat jam tutup ({formatClock(operational.closingTime)})
        </p>
        <p className="text-sm text-foreground">
          {todayDone
            ? "Semua pengunjung hari ini sudah diselesaikan."
            : `${todayCount} pengunjung hari ini belum diselesaikan. Terima pembayarannya, atau check-out bila tidak ada transaksi.`}
        </p>
        {overdueCount > 0 && (
          <p className="text-xs text-muted-foreground">
            Masih ada {overdueCount} kunjungan hari sebelumnya yang belum
            diselesaikan.
          </p>
        )}
      </div>
      {hasUnfinished && action}
    </div>
  );
}
