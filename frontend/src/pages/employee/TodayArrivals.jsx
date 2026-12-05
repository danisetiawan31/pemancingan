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

const TYPE_FILTERS = [
  { value: "all", label: "Semua" },
  { value: "member", label: "Member" },
  { value: "guest", label: "Tamu" },
];

const TodayArrivals = ({ onGoToCheckout, isActive }) => {
  const [arrivals, setArrivals] = useState([]);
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
      if (res.success) setArrivals(res.data.arrivals);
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
        toast.success(
          deposit > 0
            ? `${name} berhasil check-out. Kembalikan deposit ${formatCurrency(deposit)}`
            : `${name} berhasil check-out`,
        );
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

  const { arrival: target, bill } = checkoutModal;
  const hasUnpaid = bill?.count > 0;
  const visitorType = target?.is_guest ? "tamu" : "member";
  const depositNote =
    target?.deposit_amount > 0
      ? ` Kembalikan deposit ${formatCurrency(target.deposit_amount)} ke tamu.`
      : "";
  let checkoutDescription = "Memeriksa pesanan...";
  if (hasUnpaid) {
    checkoutDescription = `${target?.name} masih punya ${bill.count} pesanan belum dibayar (${formatCurrency(bill.total)}). Check-out manual tidak bisa dilakukan, proses lewat Pembayaran.`;
  } else if (bill) {
    checkoutDescription = `Check-out ${visitorType} ${target?.name} tanpa transaksi?${depositNote}`;
  }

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
      render: (row) => (
        <div>
          {formatDateTime(row.check_in_at)}
          {row.is_overdue && (
            <p className="text-xs font-medium text-amber-600">
              Belum check-out sejak {formatDate(row.check_in_at)}
            </p>
          )}
        </div>
      ),
    },
    {
      key: "duration",
      header: "Durasi",
      render: (row) => row.duration ?? "-",
    },
    {
      key: "status",
      header: "Status",
      render: (row) => <StatusBadge status={row.status} />,
    },
  ];

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <p className="text-sm text-muted-foreground">
          Total: {filteredArrivals.length} kedatangan
        </p>
      </div>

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

      {/* Table */}
      <DataTable
        columns={arrivalColumns}
        data={filteredArrivals}
        minColumnWidth={120}
        loading={loading}
        emptyMessage="Tidak ada data kedatangan"
        getRowActions={(row) => {
          if (row.status !== "active") return [];
          return [
            {
              label: "Manual Check-out",
              onClick: () => openCheckoutModal(row),
            },
          ];
        }}
      />

      {/* Checkout Confirm Dialog */}
      {checkoutModal.arrival && (
        <ConfirmDialog
          open={checkoutModal.open}
          onClose={closeCheckoutModal}
          onConfirm={hasUnpaid ? goToPayment : handleManualCheckout}
          variant="warning"
          title={hasUnpaid ? "Pesanan Belum Dibayar" : "Konfirmasi Check-out"}
          description={checkoutDescription}
          inputLabel={bill && !hasUnpaid ? "Catatan (opsional)" : undefined}
          inputValue={checkoutModal.notes}
          onInputChange={(e) =>
            setCheckoutModal((p) => ({ ...p, notes: e.target.value }))
          }
          confirmLabel={hasUnpaid ? "Buka Pembayaran" : "Ya, Check-out"}
          confirmDisabled={!bill}
          loading={submitLoading}
        />
      )}
    </div>
  );
};

export default TodayArrivals;
