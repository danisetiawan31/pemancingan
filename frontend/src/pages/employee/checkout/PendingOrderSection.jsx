// File: src/pages/employee/checkout/PendingOrderSection.jsx

import { useState } from "react";
import { formatCurrency } from "@/utils/utils";
import { DataTable } from "@/components/common/DataTable";
import { StatusBadge } from "@/components/common/StatusBadge";
import ConfirmDialog from "@/components/common/ConfirmDialog";
import { Button } from "@/components/common/Button";

const pendingOrderColumns = [
  {
    key: "name",
    header: "Item",
    width: "1.4fr",
    render: (row) => <span className="text-foreground">{row.name}</span>,
  },
  {
    key: "item_type",
    header: "Tipe",
    render: (row) => <StatusBadge status={row.item_type} />,
  },
  { key: "quantity", header: "Qty", width: "0.6fr" },
  {
    key: "unit_price",
    header: "Harga Satuan",
    render: (row) => formatCurrency(row.unit_price),
  },
  {
    key: "subtotal",
    header: "Subtotal",
    render: (row) => formatCurrency(row.subtotal),
  },
  {
    key: "production_status",
    header: "Status",
    width: "1.2fr",
    render: (row) => <StatusBadge status={row.production_status} />,
  },
];

/** Daftar bertumpuk untuk HP; tabel enam kolom tidak muat di layar sempit. */
function PendingOrderList({ orders, onCancel }) {
  return (
    <ul className="sm:hidden divide-y divide-border rounded-lg border border-border bg-card">
      {orders.map((order) => (
        <li key={order.id} className="space-y-2 p-3 text-sm">
          <div className="flex items-start justify-between gap-3">
            <div className="min-w-0">
              <p className="font-medium text-foreground">{order.name}</p>
              <p className="text-xs text-muted-foreground">
                {order.quantity} × {formatCurrency(order.unit_price)}
              </p>
            </div>
            <p className="shrink-0 font-medium text-foreground">
              {formatCurrency(order.subtotal)}
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <StatusBadge status={order.item_type} />
            <StatusBadge status={order.production_status} />
            {onCancel && (
              <Button
                variant="ghost"
                size="sm"
                className="ml-auto text-red-500 hover:text-red-600"
                onClick={() => onCancel(order)}
              >
                Batalkan
              </Button>
            )}
          </div>
        </li>
      ))}
    </ul>
  );
}

export function PendingOrderSection({
  pendingLoading,
  selectedArrival,
  pendingOrders,
  onCancelOrder,
}) {
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [orderToCancel, setOrderToCancel] = useState(null);

  const askCancel = (order) => {
    setOrderToCancel(order);
    setConfirmOpen(true);
  };

  // Pesanan kunjungan hari sebelumnya hanya bisa dibatalkan owner.
  const canCancel = !selectedArrival?.is_overdue;

  return (
    <section className="space-y-3">
      {/* Section header */}
      <div className="flex items-center gap-2">
        <span className="w-5 h-5 rounded-full bg-muted flex items-center justify-center text-xs font-medium text-muted-foreground shrink-0">
          2
        </span>
        <span className="text-sm font-medium text-foreground">
          Pesanan
        </span>
      </div>

      {pendingLoading ? (
        <p className="text-sm text-muted-foreground">
          Memuat pesanan...
        </p>
      ) : !selectedArrival ? (
        <p className="text-sm text-muted-foreground">
          Pilih kedatangan terlebih dahulu
        </p>
      ) : pendingOrders.length === 0 ? (
        <p className="text-sm text-muted-foreground">Tidak ada pesanan</p>
      ) : (
        <>
          {!canCancel && (
            <p className="text-xs font-medium text-amber-600">
              Pesanan hari sebelumnya. Pembatalan hanya bisa dilakukan owner.
            </p>
          )}
          <PendingOrderList
            orders={pendingOrders}
            onCancel={canCancel ? askCancel : null}
          />
          <DataTable
            className="hidden sm:block"
            columns={pendingOrderColumns}
            data={pendingOrders}
            minColumnWidth={100}
            getRowActions={
              canCancel
                ? () => [
                    { label: "Batalkan", variant: "danger", onClick: askCancel },
                  ]
                : undefined
            }
          />
        </>
      )}

      <ConfirmDialog
        open={confirmOpen}
        onClose={() => {
          setConfirmOpen(false);
          setOrderToCancel(null);
        }}
        onConfirm={() => {
          onCancelOrder(orderToCancel.id);
          setConfirmOpen(false);
          setOrderToCancel(null);
        }}
        variant="destructive"
        title="Batalkan Pesanan"
        description="Item ini akan dibatalkan dan tidak ikut dalam perhitungan checkout."
        confirmLabel="Ya, Batalkan"
      />
    </section>
  );
}
