// File: src/pages/employee/TodayArrivals.jsx

import { useState, useEffect, useCallback } from "react";
import employeeService from "../../services/employeeService";
import { useToast } from "@/hooks/useToast";
import { useRefreshOnActive } from "@/hooks/useRefreshOnActive";
import ConfirmDialog from "@/components/common/ConfirmDialog";
import { formatCurrency, formatDate, formatDateTime } from "@/utils/utils";
import { DataTable } from "@/components/common/DataTable";
import { Button } from "@/components/common/Button";
import { Input } from "@/components/common/FormInput";
import { FormSelect } from "@/components/common/FormSelect";
import { StatusBadge } from "@/components/common/StatusBadge";
import { TabsNav } from "@/components/common/TabsNav";
import { ClosingNotice } from "@/components/common/ClosingNotice";

const TYPE_FILTERS = [
  { value: "all", label: "Semua" },
  { value: "member", label: "Member" },
  { value: "guest", label: "Tamu" },
];

const TodayArrivals = ({ onGoToCheckout, isActive, operational }) => {
  const [arrivals, setArrivals] = useState([]);
  const [arrivalsLoaded, setArrivalsLoaded] = useState(false);
  const [loading, setLoading] = useState(false);
  const [submitLoading, setSubmitLoading] = useState(false);

  const [statusFilter, setStatusFilter] = useState("");
  const [typeFilter, setTypeFilter] = useState("all");
  const [searchQuery, setSearchQuery] = useState("");

  // `bill`: null selagi diperiksa, lalu { count, total } pesanan belum dibayar.
  const [checkoutModal, setCheckoutModal] = useState({
    open: false,
    arrival: null,
    notes: "",
    bill: null,
  });
  const toast = useToast();

  const fetchArrivals = useCallback(async ({ silent = false } = {}) => {
    if (!silent) setLoading(true);
    try {
      const res = await employeeService.getTodayArrivals();
      if (res.success) {
        setArrivals(res.data.arrivals);
        setArrivalsLoaded(true);
      }
    } catch {
      toast.error("Gagal memuat data kedatangan");
    } finally {
      setLoading(false);
    }
  }, [toast]);

  useEffect(() => {
    fetchArrivals();
  }, [fetchArrivals]);

  useRefreshOnActive(isActive, () => fetchArrivals({ silent: true }));

  const filteredArrivals = arrivals.filter((a) => {
    const q = searchQuery.toLowerCase();
    const matchStatus = statusFilter ? a.status === statusFilter : true;
    const matchType =
      typeFilter === "all"
        ? true
        : typeFilter === "guest"
          ? a.is_guest
          : !a.is_guest;
    const matchSearch = searchQuery
      ? a.name?.toLowerCase().includes(q) ||
        a.member_code?.toLowerCase()?.includes(q)
      : true;
    return matchStatus && matchType && matchSearch;
  });
  const todayArrivals = filteredArrivals.filter((a) => !a.is_overdue);
  const unfinishedArrivals = filteredArrivals.filter((a) => a.is_overdue);

  const closeCheckoutModal = () => {
    setCheckoutModal({ open: false, arrival: null, notes: "", bill: null });
  };

  const checkBill = async (arrivalId) => {
    // Abaikan jawaban bila dialog sudah ditutup atau berganti pengunjung.
    const isShown = (modal) => modal.arrival?.arrival_id === arrivalId;
    try {
      const res = await employeeService.getPendingOrders(arrivalId);
      if (!res.success) throw new Error(res.message);
      const bill = {
        count: res.data.orders.length,
        total: Number(res.data.total),
      };
      setCheckoutModal((m) => (isShown(m) ? { ...m, bill } : m));
    } catch {
      toast.error("Gagal memeriksa pesanan pengunjung");
      setCheckoutModal((m) =>
        isShown(m)
          ? { open: false, arrival: null, notes: "", bill: null }
          : m,
      );
    }
  };

  const openCheckoutModal = (arrival) => {
    setCheckoutModal({ open: true, arrival, notes: "", bill: null });
    checkBill(arrival.arrival_id);
  };

  const goToPayment = () => {
    const arrivalId = checkoutModal.arrival.arrival_id;
    closeCheckoutModal();
    onGoToCheckout(arrivalId);
  };

  const handleManualCheckout = async () => {
    if (!checkoutModal.arrival) return;
    setSubmitLoading(true);
    try {
      const res = await employeeService.checkOutMember(
        checkoutModal.arrival.arrival_id,
        checkoutModal.notes || null,
      );
      if (res.success) {
        const { display_name: name, deposit_returned: deposit } =
          res.data.arrival;
        const wasOverdue = checkoutModal.arrival.is_overdue;
        let message = wasOverdue
          ? `Kunjungan ${name} ditutup`
          : `${name} berhasil check-out`;
        if (deposit > 0) {
          message += wasOverdue
            ? `. Deposit ${formatCurrency(deposit)}: kembalikan bila belum`
            : `. Kembalikan deposit ${formatCurrency(deposit)}`;
        }
        toast.success(message);
        closeCheckoutModal();
        fetchArrivals();
      }
    } catch (err) {
      toast.error(err?.response?.data?.message || "Gagal melakukan check-out");
      // Pesanan bisa masuk setelah dialog dibuka.
      checkBill(checkoutModal.arrival.arrival_id);
    } finally {
      setSubmitLoading(false);
    }
  };

  const { arrival: target, bill, notes } = checkoutModal;
  const hasUnpaid = bill?.count > 0;
  const isOverdue = Boolean(target?.is_overdue);
  const needsNotes = isOverdue && !notes.trim();
  const visitorType = target?.is_guest ? "tamu" : "member";
  let depositNote = "";
  if (target?.deposit_amount > 0) {
    const deposit = formatCurrency(target.deposit_amount);
    depositNote = isOverdue
      ? ` Deposit ${deposit}: pastikan sudah dikembalikan, atau tulis keterangannya di catatan.`
      : ` Kembalikan deposit ${deposit} ke tamu.`;
  }
  let checkoutDescription = "Memeriksa pesanan...";
  if (hasUnpaid) {
    checkoutDescription = `${target?.name} masih punya ${bill.count} pesanan belum dibayar (${formatCurrency(bill.total)}). Check-out manual tidak bisa dilakukan, proses lewat Pembayaran.`;
  } else if (bill && isOverdue) {
    checkoutDescription = `Tutup kunjungan ${visitorType} ${target.name} tanggal ${formatDate(target.check_in_at)} tanpa transaksi? Waktu pulang dicatat pada jam tutup hari itu.${depositNote}`;
  } else if (bill) {
    checkoutDescription = `Check-out ${visitorType} ${target?.name} tanpa transaksi?${depositNote}`;
  }
  let confirmTitle = isOverdue ? "Tutup Kunjungan Lama" : "Konfirmasi Check-out";
  if (hasUnpaid) confirmTitle = "Pesanan Belum Dibayar";
  let confirmLabel = isOverdue ? "Ya, Tutup" : "Ya, Check-out";
  if (hasUnpaid) confirmLabel = "Buka Pembayaran";

  const arrivalColumns = [
    { key: "name", header: "Nama", render: (row) => row.name },
    {
      key: "is_guest",
      header: "Tipe",
      render: (row) => (
        <StatusBadge status={row.is_guest ? "guest" : "member"} />
      ),
    },
    {
      key: "member_code",
      header: "Member ID",
      render: (row) => row.member_code ?? "-",
    },
    {
      key: "tier",
      header: "Tier",
      render: (row) =>
        row.tier ? <StatusBadge status={row.tier.toLowerCase()} /> : "-",
    },
    {
      key: "check_in_at",
      header: "Registrasi",
      render: (row) => formatDateTime(row.check_in_at),
    },
    {
      key: "duration",
      header: "Durasi",
      render: (row) => row.duration ?? "-",
    },
    {
      key: "bill",
      header: "Tagihan",
      render: (row) => {
        if (row.status !== "active") return "-";
        return row.unpaid_total > 0 ? (
          <span className="font-medium text-foreground">
            {formatCurrency(row.unpaid_total)}
          </span>
        ) : (
          <span className="text-muted-foreground">Tanpa pesanan</span>
        );
      },
    },
    {
      key: "status",
      header: "Status",
      render: (row) => <StatusBadge status={row.status} />,
    },
  ];

  const unfinishedColumns = [
    arrivalColumns[0],
    arrivalColumns[1],
    {
      key: "check_in_at",
      header: "Registrasi",
      render: (row) => formatDateTime(row.check_in_at),
    },
    {
      key: "unpaid_total",
      header: "Tagihan",
      render: (row) =>
        row.unpaid_total > 0 ? (
          <span className="font-medium text-red-600">
            Tunggakan {formatCurrency(row.unpaid_total)}
          </span>
        ) : (
          <span className="text-muted-foreground">Tanpa pesanan</span>
        ),
    },
  ];

  const manualCheckoutAction = {
    label: "Manual Check-out",
    onClick: openCheckoutModal,
  };
  const paymentAction = {
    label: "Buka Pembayaran",
    onClick: (row) => onGoToCheckout(row.arrival_id),
  };

  return (
    <div className="space-y-6">
      {arrivalsLoaded && (
        <ClosingNotice
          operational={operational}
          todayCount={
            arrivals.filter((a) => a.status === "active" && !a.is_overdue)
              .length
          }
          overdueCount={arrivals.filter((a) => a.is_overdue).length}
        />
      )}

      {/* Header */}
      <div className="flex items-center justify-between">
        <p className="text-sm text-muted-foreground">
          Total: {todayArrivals.length} kedatangan
        </p>
      </div>

      <div data-tour="arrivals-filter" className="space-y-6">
      {/* Type filter */}
      <TabsNav
        value={typeFilter}
        onValueChange={setTypeFilter}
        items={TYPE_FILTERS}
      />

      {/* Filter bar */}
      <div className="flex flex-wrap items-center gap-3">
        <Input
          type="text"
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          placeholder="Cari nama / member ID..."
          className="max-w-xs"
        />
        <FormSelect
          value={statusFilter || "__all__"}
          onValueChange={(val) => setStatusFilter(val === "__all__" ? "" : val)}
          placeholder="Semua Status"
          options={[
            { value: "__all__", label: "Semua Status" },
            { value: "active", label: "Aktif" },
            { value: "completed", label: "Selesai" },
          ]}
          className="w-44"
        />
        <Button
          variant="outline"
          size="sm"
          onClick={() => fetchArrivals()}
          loading={loading}
        >
          Refresh
        </Button>
      </div>
      </div>

      {/* Kunjungan hari sebelumnya */}
      {!loading && unfinishedArrivals.length > 0 && (
        <section className="space-y-2">
          <div>
            <h2 className="text-sm font-semibold text-amber-600">
              Belum Diselesaikan ({unfinishedArrivals.length})
            </h2>
            <p className="text-xs text-muted-foreground">
              Kunjungan hari sebelumnya. Member belum bisa registrasi lagi
              sebelum kunjungannya dibayar atau ditutup.
            </p>
          </div>
          <DataTable
            columns={unfinishedColumns}
            data={unfinishedArrivals}
            minColumnWidth={120}
            getRowActions={(row) =>
              row.unpaid_total > 0
                ? [paymentAction]
                : [manualCheckoutAction, paymentAction]
            }
          />
          <h2 className="pt-4 text-sm font-semibold text-foreground">
            Hari Ini
          </h2>
        </section>
      )}

      {/* Table */}
      <div data-tour="arrivals-table">
      <DataTable
        columns={arrivalColumns}
        data={todayArrivals}
        minColumnWidth={120}
        loading={loading}
        emptyMessage="Tidak ada data kedatangan"
        getRowActions={(row) => {
          if (row.status !== "active") return [];
          // Tanpa pesanan pun bisa ada ikan yang harus ditimbang dan dibayar.
          return row.unpaid_total > 0
            ? [paymentAction]
            : [paymentAction, manualCheckoutAction];
        }}
      />
      </div>

      {/* Checkout Confirm Dialog */}
      {checkoutModal.arrival && (
        <ConfirmDialog
          open={checkoutModal.open}
          onClose={closeCheckoutModal}
          onConfirm={hasUnpaid ? goToPayment : handleManualCheckout}
          variant="warning"
          title={confirmTitle}
          description={checkoutDescription}
          inputLabel={
            bill && !hasUnpaid
              ? `Catatan (${isOverdue ? "wajib" : "opsional"})`
              : undefined
          }
          inputValue={checkoutModal.notes}
          onInputChange={(e) =>
            setCheckoutModal((p) => ({ ...p, notes: e.target.value }))
          }
          confirmLabel={confirmLabel}
          confirmDisabled={!bill || (!hasUnpaid && needsNotes)}
          loading={submitLoading}
        />
      )}
    </div>
  );
};

export default TodayArrivals;
