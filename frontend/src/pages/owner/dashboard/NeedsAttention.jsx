// File: src/pages/owner/dashboard/NeedsAttention.jsx

import { Users, ReceiptText, Fish, ChevronRight } from "lucide-react";
import { formatCurrency, formatNumber } from "@/utils/utils";

// debtSummary: ringkasan dari /owner/debts, null bila gagal dimuat.
function buildItems(memberCounts, debtSummary, fishStocks) {
  const items = [];
  const pending = memberCounts?.pending ?? 0;
  const debtCount = debtSummary?.outstanding_count ?? 0;
  // Aturan "menipis" sama dengan kartu Status Stok Ikan.
  const lowFish = (fishStocks ?? []).filter(
    (item) =>
      item.is_active !== false &&
      item.stock?.is_below_threshold === true &&
      parseFloat(item.stock.alert_threshold_kg ?? 0) > 0,
  );

  if (pending > 0) {
    items.push({
      tab: "members",
      icon: Users,
      text: `${formatNumber(pending)} member menunggu persetujuan`,
    });
  }
  if (debtCount > 0) {
    // Spasi tak-terputus agar "Rp" dan angkanya tidak pisah baris di HP.
    const total = formatCurrency(debtSummary.outstanding_total).replace(
      /\s/g,
      "\u00a0",
    );
    items.push({
      tab: "debts",
      icon: ReceiptText,
      text: `${formatNumber(debtCount)} tunggakan belum dibayar · ${total}`,
    });
  }
  if (lowFish.length > 0) {
    items.push({
      tab: "fish-types",
      icon: Fish,
      text: `Stok menipis: ${lowFish.map((item) => item.name).join(", ")}`,
    });
  }

  return items;
}

export default function NeedsAttention({
  memberCounts,
  debtSummary,
  fishStocks,
  loading,
  onNavigate,
}) {
  const items = buildItems(memberCounts, debtSummary, fishStocks);
  // Jangan menyatakan "aman" bila ada data yang gagal dimuat.
  const incomplete = !memberCounts || !debtSummary;

  return (
    <section className="rounded-xl border border-border bg-card p-5">
      <h2 className="text-sm font-semibold text-foreground">Perlu perhatian</h2>

      {loading ? (
        <div className="mt-3 h-10 animate-pulse rounded-lg bg-muted" />
      ) : (
        <>
          {items.length > 0 && (
            <ul className="mt-3 space-y-2">
              {items.map(({ tab, icon, text }) => {
                const Icon = icon;
                return (
                  <li key={tab}>
                    <button
                      type="button"
                      onClick={() => onNavigate?.(tab)}
                      className="flex w-full items-center gap-3 rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2.5 text-left text-sm font-medium text-foreground transition-colors hover:bg-amber-500/20"
                    >
                      <Icon className="h-4 w-4 shrink-0 text-amber-600" />
                      <span className="min-w-0 flex-1">{text}</span>
                      <ChevronRight className="h-4 w-4 shrink-0 text-muted-foreground" />
                    </button>
                  </li>
                );
              })}
            </ul>
          )}
          {incomplete ? (
            <p className="mt-3 text-sm text-muted-foreground">
              Sebagian data gagal dimuat. Muat ulang halaman.
            </p>
          ) : (
            items.length === 0 && (
              <p className="mt-3 text-sm text-muted-foreground">
                Tidak ada yang perlu ditindak.
              </p>
            )
          )}
        </>
      )}
    </section>
  );
}
