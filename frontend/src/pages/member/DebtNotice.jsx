// File: src/pages/member/DebtNotice.jsx

import { formatCurrency, formatDate } from "@/utils/utils";

/** Tagihan dari hari sebelumnya yang masih harus dibayar di kasir. */
export function DebtNotice({ debts }) {
  if (!debts?.visits?.length) return null;

  return (
    <section
      role="alert"
      className="space-y-3 rounded-xl border border-red-500/40 bg-red-500/5 p-5"
    >
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div className="space-y-1">
          <h2 className="text-sm font-semibold text-foreground">
            Anda punya tunggakan
          </h2>
          <p className="text-sm text-muted-foreground">
            Selesaikan di kasir. Selama belum lunas, Anda tidak bisa registrasi
            kedatangan baru.
          </p>
        </div>
        <p className="text-xl font-bold text-red-600">
          {formatCurrency(debts.total)}
        </p>
      </div>

      {debts.visits.map((visit) => (
        <div
          key={visit.arrival_id}
          className="rounded-lg border border-border bg-card text-sm"
        >
          <p className="border-b border-border px-3 py-2 font-medium text-foreground">
            Kunjungan {formatDate(visit.check_in_at)}
          </p>
          <ul className="divide-y divide-border">
            {visit.orders.map((order) => (
              <li
                key={order.id}
                className="flex items-center justify-between gap-3 px-3 py-2"
              >
                <span className="min-w-0 text-foreground">
                  {order.name}{" "}
                  <span className="text-muted-foreground">
                    × {order.quantity}
                  </span>
                </span>
                <span className="shrink-0 text-foreground">
                  {formatCurrency(order.subtotal)}
                </span>
              </li>
            ))}
          </ul>
        </div>
      ))}
    </section>
  );
}
