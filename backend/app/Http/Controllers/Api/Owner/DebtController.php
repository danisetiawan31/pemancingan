<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Arrival;
use App\Models\PendingOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebtController extends Controller
{
    private const RELATIONS = ['member.user', 'billableOrders', 'writtenOffBy'];

    /**
     * GET /api/owner/debts
     * Tunggakan yang masih bisa dibayar dan riwayat yang sudah dihapus.
     */
    public function index(): JsonResponse
    {
        $outstanding = Arrival::owing()->with(self::RELATIONS)->orderBy('check_in_at')->get()
            ->map(fn (Arrival $arrival) => $this->present($arrival));

        $writtenOff = Arrival::writtenOff()->with(self::RELATIONS)->orderByDesc('written_off_at')->get()
            ->map(fn (Arrival $arrival) => $this->present($arrival));

        return response()->json([
            'success' => true,
            'data'    => [
                'outstanding' => $outstanding,
                'written_off' => $writtenOff,
                'summary'     => [
                    'outstanding_count'  => $outstanding->count(),
                    'outstanding_total'  => $outstanding->sum('remaining'),
                    'written_off_count'  => $writtenOff->count(),
                    'written_off_total'  => $writtenOff->sum('remaining'),
                    'deposit_held_total' => $writtenOff->sum('deposit_held'),
                ],
            ],
        ]);
    }

    /**
     * POST /api/owner/debts/{arrivalId}/write-off
     */
    public function writeOff(Request $request, int $arrivalId): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:255']);

        return DB::transaction(function () use ($request, $arrivalId) {
            // Kunci yang sama dengan checkout, agar tidak bentrok dengan pembayaran.
            $arrival = Arrival::lockForUpdate()->find($arrivalId);

            if (!$arrival) {
                return $this->reject('Data kedatangan tidak ditemukan', 404);
            }

            if (!$arrival->isOverdue() || $arrival->billTotal() <= 0) {
                return $this->reject('Tidak ada tunggakan pada kunjungan ini.');
            }

            if ($arrival->remainingDebt() <= 0) {
                return $this->reject('Tagihan tamu ini tertutup deposit. Proses lewat halaman Pembayaran agar tercatat sebagai transaksi.');
            }

            $arrival->writeOff($request->user(), $request->reason);

            return response()->json(['success' => true, 'message' => 'Tunggakan berhasil dihapus.']);
        });
    }

    /**
     * POST /api/owner/debts/orders/{orderId}/cancel
     * Pesanan dari hari sebelumnya hanya bisa dibatalkan owner.
     */
    public function cancelOrder(Request $request, int $orderId): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:255']);

        return DB::transaction(function () use ($request, $orderId) {
            // Urutan kunci sama dengan checkout: kedatangan dulu, baru pesanan.
            $arrivalId = PendingOrder::whereKey($orderId)->value('arrival_id');
            $arrival   = Arrival::lockForUpdate()->find($arrivalId);
            $order     = PendingOrder::lockForUpdate()->find($orderId);

            if (!$order) {
                return $this->reject('Order tidak ditemukan', 404);
            }

            if (!$arrival->isOverdue()) {
                return $this->reject('Hanya pesanan pada tunggakan yang bisa dibatalkan di sini.');
            }

            if ($order->payment_status === 'paid' || $order->production_status === 'cancelled') {
                return $this->reject('Pesanan ini sudah dibayar atau dibatalkan.');
            }

            $order->update([
                'production_status'   => 'cancelled',
                'cancellation_reason' => $request->reason,
            ]);

            return response()->json(['success' => true, 'message' => 'Pesanan dibatalkan.']);
        });
    }

    private function present(Arrival $arrival): array
    {
        $writtenOff = $arrival->written_off_at !== null;

        return $arrival->debtDetails() + [
            'customer_name'       => $arrival->display_name,
            'is_guest'            => $arrival->is_guest,
            'member_code'         => $arrival->member?->member_id,
            'phone'               => $arrival->member?->user?->phone,
            'deposit_amount'      => (float) $arrival->deposit_amount,
            'deposit_held'        => $arrival->depositHeld(),
            'remaining'           => $arrival->remainingDebt(),
            'can_write_off'       => !$writtenOff && $arrival->remainingDebt() > 0,
            'written_off_at'      => $arrival->written_off_at,
            'written_off_by_name' => $arrival->writtenOffBy?->name,
            'write_off_reason'    => $arrival->write_off_reason,
        ];
    }

    private function reject(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }
}
