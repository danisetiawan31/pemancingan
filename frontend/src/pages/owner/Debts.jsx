// File: src/pages/owner/Debts.jsx

import { useState, useEffect, useCallback } from "react";
import ownerService from "@/services/ownerService";
import { useToast } from "@/hooks/useToast";
import ConfirmDialog from "@/components/common/ConfirmDialog";
import { Button } from "@/components/common/Button";
import { StatusBadge } from "@/components/common/StatusBadge";
import { TabsNav } from "@/components/common/TabsNav";
import { formatCurrency, formatDate, formatDateTime } from "@/utils/utils";

const NO_DIALOG = { type: null, visit: null, order: null };

const SummaryCard = ({ label, value, note }) => (
  <div className="rounded-lg border border-border bg-card p-4">
    <p className="text-xs font-medium text-muted-foreground">{label}</p>
    <p className="mt-2 text-xl font-bold text-foreground">
      {formatCurrency(value)}
    </p>
    <p className="mt-1 text-xs text-muted-foreground">{note}</p>
  </div>
);

const AmountRow = ({ label, value, strong }) => (
  <div className="flex items-center justify-between gap-3">
    <span className="text-muted-foreground">{label}</span>
    <span
      className={
        strong ? "font-semibold text-red-600" : "font-medium text-foreground"
      }
    >
      {formatCurrency(value)}
    </span>
  </div>
);

const DebtCard = ({ visit, writtenOff, onCancelOrder, onWriteOff }) => (
  <li className="space-y-3 rounded-lg border border-border bg-card p-4">
    <div className="flex flex-wrap items-start justify-between gap-2">
      <div className="min-w-0 space-y-1">
        <div className="flex flex-wrap items-center gap-2">
          <h3 className="font-semibold text-foreground">
            {visit.customer_name}
          </h3>
          <StatusBadge status={visit.is_guest ? "guest" : "member"} />
        </div>
        <p className="text-xs text-muted-foreground">
          Datang {formatDateTime(visit.check_in_at)}
          {visit.member_code && ` · ${visit.member_code} · ${visit.phone}`}
        </p>
      </div>
      <p className="font-semibold text-foreground">
        {formatCurrency(visit.total)}
      </p>
    </div>

    <ul className="divide-y divide-border rounded-md border border-border text-sm">
      {visit.orders.map((order) => (
        <li
          key={order.id}
          className="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2"
        >
          <span className="min-w-0 flex-1 text-foreground">
            {order.name}{" "}
            <span className="text-muted-foreground">
              × {order.quantity}
            </span>
          </span>
          <span className="text-foreground">
            {formatCurrency(order.subtotal)}
          </span>
          {!writtenOff && (
            <Button
              variant="ghost"
              size="sm"
              className="text-red-500 hover:text-red-600"
              onClick={() => onCancelOrder(visit, order)}
            >
              Batalkan
            </Button>
          )}
        </li>
      ))}
    </ul>

    <div className="space-y-1 text-sm sm:ml-auto sm:max-w-xs">
      {visit.is_guest && (
        <AmountRow
          label={writtenOff ? "Deposit ditahan" : "Tertutup deposit"}
          value={visit.deposit_held}
        />
      )}
      <AmountRow
        label={writtenOff ? "Tidak tertagih" : "Sisa tagihan"}
        value={visit.remaining}
        strong
      />
    </div>

    {writtenOff ? (
      <div className="rounded-md bg-muted/40 p-3 text-xs text-muted-foreground">
        <p>
          Dihapus {formatDateTime(visit.written_off_at)} oleh{" "}
          {visit.written_off_by_name ?? "-"}
        </p>
        <p className="mt-1 text-foreground">
          Alasan: {visit.write_off_reason}
        </p>
      </div>
    ) : (
      <div className="flex flex-wrap items-center justify-end gap-3">
        {!visit.can_write_off && (
          <p className="text-xs text-muted-foreground">
            Tagihan tertutup deposit. Minta pegawai memprosesnya lewat
            Pembayaran.
          </p>
        )}
        <Button
          variant="outline"
          size="sm"
          disabled={!visit.can_write_off}
          onClick={() => onWriteOff(visit)}
        >
          Hapus Tunggakan
        </Button>
      </div>
    )}
  </li>
);

const writeOffDescription = (visit) => {
  if (!visit) return "";
  const money =
    visit.deposit_held > 0
      ? `Deposit ${formatCurrency(visit.deposit_held)} ditahan, sisa ${formatCurrency(visit.remaining)} dianggap tidak tertagih.`
      : `Tagihan ${formatCurrency(visit.remaining)} dianggap tidak tertagih.`;

  return `${visit.customer_name}, kunjungan ${formatDate(visit.check_in_at)}. ${money} Setelah dihapus, tagihan ini tidak bisa dibayar lewat aplikasi.`;
};

const Debts = () => {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [tab, setTab] = useState("outstanding");
  const [dialog, setDialog] = useState(NO_DIALOG);
  const [reason, setReason] = useState("");
  const [saving, setSaving] = useState(false);
  const toast = useToast();

  const fetchDebts = useCallback(async () => {
    try {
      const res = await ownerService.getDebts();
      if (res.success) setData(res.data);
    } catch {
      toast.error("Gagal memuat tunggakan");
    } finally {
      setLoading(false);
    }
  }, [toast]);

  useEffect(() => {
    fetchDebts();
  }, [fetchDebts]);

  const openDialog = (type, visit, order = null) => {
    setReason("");
    setDialog({ type, visit, order });
  };

  const closeDialog = () => setDialog(NO_DIALOG);

  const handleConfirm = async () => {
    setSaving(true);
    try {
      const res =
        dialog.type === "write-off"
          ? await ownerService.writeOffDebt(dialog.visit.arrival_id, reason)
          : await ownerService.cancelDebtOrder(dialog.order.id, reason);
      toast.success(res.message);
      closeDialog();
    } catch (err) {
      toast.error(err?.response?.data?.message || "Gagal menyimpan");
      closeDialog();
    } finally {
      // Dimuat ulang juga saat gagal: pegawai mungkin baru saja menerima pembayaran.
      await fetchDebts();
      setSaving(false);
    }
  };

  if (loading) {
    return <p className="text-sm text-muted-foreground">Memuat tunggakan...</p>;
  }

  if (!data) {
    return (
      <Button variant="outline" size="sm" onClick={fetchDebts}>
        Muat ulang
      </Button>
    );
  }

  const { summary } = data;
  const writtenOff = tab === "written_off";
  const visits = writtenOff ? data.written_off : data.outstanding;

  return (
    <div className="space-y-6">
      <p className="text-sm text-muted-foreground">
        Kunjungan hari sebelumnya yang belum dibayar. Pembayaran diterima pegawai
        lewat halaman Pembayaran.
      </p>

      <div
        data-tour="owner-debts-summary"
        className="grid grid-cols-1 gap-3 sm:grid-cols-3"
      >
        <SummaryCard
          label="Belum Dibayar"
          value={summary.outstanding_total}
          note={`${summary.outstanding_count} kunjungan`}
        />
        <SummaryCard
          label="Tidak Tertagih"
          value={summary.written_off_total}
          note={`${summary.written_off_count} tunggakan dihapus`}
        />
        <SummaryCard
          label="Deposit Ditahan"
          value={summary.deposit_held_total}
          note="Tidak tercatat di Laporan Keuangan"
        />
      </div>

      <div className="flex flex-wrap items-center justify-between gap-3">
        <TabsNav
          items={[
            {
              value: "outstanding",
              label: "Belum Dibayar",
              badge: summary.outstanding_count,
            },
            { value: "written_off", label: "Sudah Dihapus" },
          ]}
          value={tab}
          onValueChange={setTab}
        />
      </div>

      {visits.length === 0 ? (
        <p className="rounded-lg border border-dashed border-border py-8 text-center text-sm text-muted-foreground">
          {writtenOff
            ? "Belum ada tunggakan yang dihapus."
            : "Tidak ada tunggakan."}
        </p>
      ) : (
        <ul className="space-y-4">
          {visits.map((visit) => (
            <DebtCard
              key={visit.arrival_id}
              visit={visit}
              writtenOff={writtenOff}
              onCancelOrder={(v, order) => openDialog("cancel", v, order)}
              onWriteOff={(v) => openDialog("write-off", v)}
            />
          ))}
        </ul>
      )}

      <ConfirmDialog
        open={dialog.type !== null}
        onClose={closeDialog}
        onConfirm={handleConfirm}
        variant="destructive"
        title={
          dialog.type === "cancel" ? "Batalkan Pesanan" : "Hapus Tunggakan"
        }
        description={
          dialog.type === "cancel"
            ? `${dialog.order?.name} × ${dialog.order?.quantity} milik ${dialog.visit?.customer_name} tidak akan ditagih.`
            : writeOffDescription(dialog.visit)
        }
        inputLabel="Alasan (wajib)"
        inputValue={reason}
        onInputChange={(e) => setReason(e.target.value.slice(0, 255))}
        confirmLabel={
          dialog.type === "cancel" ? "Batalkan Pesanan" : "Hapus Tunggakan"
        }
        confirmDisabled={!reason.trim()}
        loading={saving}
      />
    </div>
  );
};

export default Debts;
