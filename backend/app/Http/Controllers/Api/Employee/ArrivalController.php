<?php
// File: app/Http/Controllers/Api/Employee/ArrivalController.php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use App\Models\Arrival;
use App\Models\GuestConfig;
use App\Models\Member;
use App\Models\OperationalConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ArrivalController extends Controller
{
    /**
     * POST /api/employee/check-in
     */
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'type'      => 'required|in:member,guest',
            'member_id' => 'required_if:type,member|integer|exists:members,id',
            'guest_name' => 'required_if:type,guest|string|max:255',
            'notes'     => 'nullable|string|max:500',
        ]);

        // Setelah jam tutup tidak ada pengunjung baru; pesanan dan pembayaran tetap jalan.
        $operational = OperationalConfig::current();

        if ($operational->isClosed()) {
            return response()->json([
                'success' => false,
                'message' => "Registrasi sudah ditutup sejak pukul {$operational->closingTimeLabel()}.",
            ], 422);
        }

        try {
            DB::beginTransaction();

            // ── GUEST check-in ──────────────────────────────────────────────
            if ($request->type === 'guest') {
                $arrival = Arrival::create([
                    'member_id'      => null,
                    'guest_name'     => $request->guest_name,
                    'deposit_amount' => GuestConfig::current()->deposit_amount,
                    'check_in_at'    => Carbon::now(),
                    'status'         => 'active',
                    'checked_in_by'  => $request->user()->id,
                    'notes'          => $request->notes,
                ]);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Check-in tamu berhasil',
                    'data'    => [
                        'arrival' => [
                            'id'             => $arrival->id,
                            'guest_name'     => $arrival->guest_name,
                            'deposit_amount' => (float) $arrival->deposit_amount,
                            'check_in_at'    => $arrival->check_in_at,
                            'status'         => $arrival->status,
                            'is_guest'       => true,
                        ],
                    ],
                ], 201);
            }

            // ── MEMBER check-in ─────────────────────────────────────────────
            $member = Member::with('user')->find($request->member_id);

            if ($member->user->status !== 'active') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Member tidak aktif'], 422);
            }

            // Step 1: Kunjungan hari sebelumnya harus diselesaikan pegawai lebih dulu.
            $unfinished = Arrival::where('member_id', $request->member_id)
                ->where('status', 'active')
                ->whereDate('check_in_at', '<', Carbon::today())
                ->orderBy('check_in_at')
                ->get();

            if ($unfinished->isNotEmpty()) {
                DB::rollBack();
                $owing = $unfinished->first(fn (Arrival $old) => $old->hasBillableOrders());

                return response()->json([
                    'success' => false,
                    'message' => $owing
                        ? 'Member masih punya tagihan yang belum dibayar sejak '
                            . $owing->check_in_at->format('d/m/Y')
                            . '. Selesaikan di halaman Pembayaran.'
                        : 'Kunjungan member tanggal '
                            . $unfinished->first()->check_in_at->format('d/m/Y')
                            . ' belum diselesaikan. Tutup lewat daftar Belum Diselesaikan di Kedatangan Hari Ini.',
                ], 422);
            }

            // Step 2: Cek apakah sudah check-in hari ini dan masih active
            $existingArrival = Arrival::where('member_id', $request->member_id)
                ->where('status', 'active')
                ->whereDate('check_in_at', Carbon::today())
                ->first();

            if ($existingArrival) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Member sudah check-in hari ini dan belum check-out',
                ], 422);
            }

            // Step 3: Buat arrival baru
            $arrival = Arrival::create([
                'member_id'     => $request->member_id,
                'check_in_at'   => Carbon::now(),
                'status'        => 'active',
                'checked_in_by' => $request->user()->id,
                'notes'         => $request->notes,
            ]);

            DB::commit();

            $tier = $member->getCurrentTier();

            return response()->json([
                'success' => true,
                'message' => 'Check-in berhasil',
                'data'    => [
                    'arrival' => [
                        'id'     => $arrival->id,
                        'member' => [
                            'id'           => $member->id,
                            'name'         => $member->user->name,
                            'member_id'    => $member->member_id,
                            'tier'         => $tier?->name ?? 'REGULAR',
                            'total_points' => $member->total_points,
                        ],
                        'check_in_at' => $arrival->check_in_at,
                        'status'      => $arrival->status,
                        'is_guest'    => false,
                    ],
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal melakukan check-in'], 500);
        }
    }

    /**
     * GET /api/employee/today-arrivals
     * Kedatangan hari ini, ditambah kedatangan lama yang belum check-out.
     */
    public function todayArrivals(): JsonResponse
    {
        $arrivals = Arrival::with(['member.user'])
            ->withSum('billableOrders as unpaid_total', 'subtotal')
            ->where(fn ($q) => $q
                ->whereDate('check_in_at', Carbon::today())
                ->orWhere('status', 'active'))
            ->orderBy('check_in_at', 'desc')
            ->get()
            ->map(function ($arrival) {
                if ($arrival->is_guest) {
                    return [
                        'arrival_id'     => $arrival->id,
                        'is_guest'       => true,
                        'is_overdue'     => $arrival->isOverdue(),
                        'unpaid_total'   => (float) $arrival->unpaid_total,
                        'guest_name'     => $arrival->guest_name,
                        'name'           => $arrival->guest_name ?? 'Tamu',
                        'deposit_amount' => (float) $arrival->deposit_amount,
                        'member_id'      => null,
                        'member_code'    => null,
                        'tier'           => null,
                        'discount_percentage' => 0,
                        'total_points'   => 0,
                        'check_in_at'    => $arrival->check_in_at,
                        'check_out_at'   => $arrival->check_out_at,
                        'status'         => $arrival->status,
                        'duration'       => $arrival->duration,
                    ];
                }

                $tier = $arrival->member->getCurrentTier();

                return [
                    'arrival_id'     => $arrival->id,
                    'is_guest'       => false,
                    'is_overdue'     => $arrival->isOverdue(),
                    'unpaid_total'   => (float) $arrival->unpaid_total,
                    'deposit_amount' => 0,
                    'member_id'      => $arrival->member->id,
                    'member_code'    => $arrival->member->member_id,
                    'name'           => $arrival->member->user->name,
                    'tier'           => $tier?->name ?? 'REGULAR',
                    'discount_percentage' => $tier?->discount_percentage ?? 0,
                    'total_points'   => $arrival->member->total_points,
                    'check_in_at'    => $arrival->check_in_at,
                    'check_out_at'   => $arrival->check_out_at,
                    'status'         => $arrival->status,
                    'duration'       => $arrival->duration,
                ];
            });

        return response()->json([
            'success' => true,
            'data'    => [
                'arrivals' => $arrivals,
                'total'    => $arrivals->count(),
            ],
        ]);
    }

    /**
     * POST /api/employee/check-out/{arrival_id}
     */
    public function checkOut(Request $request, int $arrivalId): JsonResponse
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request, $arrivalId) {
        $arrival = Arrival::with('member.user')->lockForUpdate()->find($arrivalId);

        if (!$arrival) {
            return response()->json(['success' => false, 'message' => 'Data kedatangan tidak ditemukan'], 404);
        }

        if ($arrival->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Member sudah check-out sebelumnya'], 422);
        }

        // Check-out manual hanya untuk pengunjung tanpa transaksi.
        if ($arrival->hasBillableOrders()) {
            return response()->json([
                'success' => false,
                'message' => 'Masih ada pesanan yang belum dibayar. Proses lewat halaman Pembayaran.',
            ], 422);
        }

        // Menutup kunjungan lama perlu keterangan karena pegawai tidak melihat orangnya pulang.
        if ($arrival->isOverdue() && blank($request->notes)) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan wajib diisi untuk menutup kunjungan hari sebelumnya.',
            ], 422);
        }

        $arrival->checkout($request->notes);
        $arrival->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil check-out',
            'data'    => [
                'arrival' => [
                    'id'           => $arrival->id,
                    'display_name' => $arrival->display_name,
                    'check_in_at'  => $arrival->check_in_at,
                    'check_out_at' => $arrival->check_out_at,
                    'duration'     => $arrival->duration,
                    // Tanpa transaksi, deposit tamu dikembalikan penuh.
                    'deposit_returned' => $arrival->is_guest ? (float) $arrival->deposit_amount : 0,
                ],
            ],
        ]);
        });
    }

    /**
     * GET /api/employee/search-member?query=xxx
     * Search dari semua member aktif (untuk Check-in page)
     */
    public function searchMember(Request $request): JsonResponse
    {
        $query = trim($request->input('query', ''));

        if (!$query) {
            return response()->json(['success' => true, 'data' => ['members' => []]]);
        }

        $members = Member::with('user')
            ->whereHas('user', fn($q) => $q->where('status', 'active'))
            ->where(function ($q) use ($query) {
                $q->where('member_id', 'like', "%{$query}%")
                    ->orWhereHas(
                        'user',
                        fn($q2) => $q2
                            ->where('name', 'like', "%{$query}%")
                            ->orWhere('phone', 'like', "%{$query}%")
                    );
            })
            ->limit(10)
            ->get()
            ->map(function ($member) {
                $tier = $member->getCurrentTier();

                return [
                    'id' => $member->id,
                    'name' => $member->user->name,
                    'member_id' => $member->member_id,
                    'phone' => $member->user->phone,
                    'tier' => $tier?->name ?? 'REGULAR',
                    'total_points' => $member->total_points,
                    'write_off_history' => $member->writeOffHistory(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => ['members' => $members],
        ]);
    }

    /**
     * GET /api/employee/search-arrival?query=xxx
     * Search dari semua arrival yang masih active (untuk Checkout page)
     */
    public function searchArrival(Request $request): JsonResponse
    {
        $query = trim($request->input('query', ''));

        if (!$query) {
            return response()->json(['success' => true, 'data' => ['arrivals' => []]]);
        }

        $arrivals = Arrival::with(['member.user'])
            ->where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->whereHas('member', fn($q2) => $q2->where('member_id', 'like', "%{$query}%"))
                    ->orWhereHas(
                        'member.user',
                        fn($q2) => $q2
                            ->where('name', 'like', "%{$query}%")
                            ->orWhere('phone', 'like', "%{$query}%")
                    )
                    ->orWhere('guest_name', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get()
            ->map(function ($arrival) {
                if ($arrival->is_guest) {
                    return [
                        'arrival_id'     => $arrival->id,
                        'is_guest'       => true,
                        'name'           => $arrival->guest_name ?? 'Tamu',
                        'member_id'      => null,
                        'member_code'    => null,
                        'phone'          => null,
                        'tier'           => null,
                        'total_points'   => 0,
                        'check_in_at'    => $arrival->check_in_at,
                        'deposit_amount' => (float) $arrival->deposit_amount,
                    ];
                }

                $tier = $arrival->member->getCurrentTier();

                return [
                    'arrival_id'   => $arrival->id,
                    'is_guest'     => false,
                    'member_id'    => $arrival->member->id,
                    'member_code'  => $arrival->member->member_id,
                    'name'         => $arrival->member->user->name,
                    'phone'        => $arrival->member->user->phone,
                    'tier'         => $tier?->name ?? 'REGULAR',
                    'total_points' => $arrival->member->total_points,
                    'check_in_at'  => $arrival->check_in_at,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => ['arrivals' => $arrivals],
        ]);
    }

    /**
     * POST /api/employee/resolve-qr
     */
    public function resolveQR(Request $request): JsonResponse
    {
        $request->validate([
            'qr_hash'   => 'required|string',
            'member_id' => 'required|string',
        ]);

        // Step 1: Query by qr_hash (bukan member_id) untuk mencegah brute-force
        $member = Member::with('user')->where('qr_code_hash', $request->qr_hash)->first();

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'QR code tidak valid atau member tidak ditemukan',
            ], 404);
        }

        // Step 2: Tamper detection — cocokkan member_id dari payload QR
        if ($member->member_id !== $request->member_id) {
            return response()->json([
                'success' => false,
                'message' => 'Data QR code tidak valid',
            ], 422);
        }

        // Step 3: Cek status user aktif
        if ($member->user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Member tidak aktif',
            ], 422);
        }

        // Step 4: Cek arrival active (tanpa filter tanggal)
        $activeArrival = Arrival::where('member_id', $member->id)
            ->where('status', 'active')
            ->orderBy('check_in_at')
            ->first();

        $tier = $member->getCurrentTier();

        return response()->json([
            'success' => true,
            'data' => [
                'id'           => $member->id,
                'name'         => $member->user->name,
                'member_id'    => $member->member_id,
                'tier'         => $tier?->name ?? 'REGULAR',
                'total_points' => $member->total_points,
                'phone'        => $member->user->phone,
                'write_off_history' => $member->writeOffHistory(),
                'active_arrival' => $activeArrival
                    ? [
                        'exists'      => true,
                        'check_in_at' => $activeArrival->check_in_at,
                        'is_overdue'  => $activeArrival->isOverdue(),
                    ]
                    : ['exists' => false],
            ],
        ]);
    }
}
