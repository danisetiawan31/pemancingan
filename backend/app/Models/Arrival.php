<?php
// File: app/Models/Arrival.php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Arrival extends Model
{
    protected $fillable = [
        'member_id',
        'guest_name',
        'deposit_amount',
        'check_in_at',
        'check_out_at',
        'status',
        'checked_in_by',
        'notes',
        'written_off_at',
        'written_off_by',
        'write_off_reason',
    ];

    protected $appends = ['is_guest', 'display_name'];

    protected $casts = [
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'written_off_at' => 'datetime',
    ];

    // ===== RELATIONSHIPS =====

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function checkedInBy()
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    public function pendingOrders()
    {
        return $this->hasMany(PendingOrder::class);
    }

    public function writtenOffBy()
    {
        return $this->belongsTo(User::class, 'written_off_by');
    }

    // ===== SCOPES =====

    /** Tunggakan: kunjungan hari sebelumnya yang masih aktif dan punya tagihan. */
    public function scopeOwing($query)
    {
        return $query->where('status', 'active')
            ->where('check_in_at', '<', today())
            ->whereHas('billableOrders');
    }

    /** Tunggakan yang sudah dihapus owner. */
    public function scopeWrittenOff($query)
    {
        return $query->whereNotNull('written_off_at');
    }

    // ===== METHODS =====

    /** Pesanan yang harus dibayar: belum lunas dan tidak dibatalkan. */
    public function billableOrders()
    {
        return $this->pendingOrders()
            ->where('payment_status', 'unpaid')
            ->where('production_status', '!=', 'cancelled');
    }

    public function hasBillableOrders(): bool
    {
        return $this->billableOrders()->exists();
    }

    /** Masih aktif padahal datang sebelum hari ini. */
    public function isOverdue(): bool
    {
        return $this->isActive() && $this->check_in_at->lt(today());
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Waktu pulang yang dicatat saat kedatangan diselesaikan. Kunjungan dari hari
     * sebelumnya dianggap selesai pada jam tutup hari itu, bukan saat dicatat.
     */
    public function checkOutTime(): CarbonInterface
    {
        if ($this->check_in_at->gte(today())) {
            return now();
        }

        $closing = OperationalConfig::current()->closingTimeOn($this->check_in_at);

        // Datang setelah jam tutup tidak boleh menghasilkan durasi mundur.
        return $closing->max($this->check_in_at);
    }

    public function checkout(?string $notes = null): bool
    {
        return $this->update([
            'status' => 'completed',
            'check_out_at' => $this->checkOutTime(),
            'notes' => $notes ?? $this->notes,
        ]);
    }

    /** Total pesanan yang belum dibayar. */
    public function billTotal(): float
    {
        return (float) $this->billableOrders->sum('subtotal');
    }

    /** Bagian tagihan yang tertutup deposit tamu. */
    public function depositHeld(): float
    {
        return min((float) $this->deposit_amount, $this->billTotal());
    }

    /** Sisa tagihan di luar deposit. */
    public function remainingDebt(): float
    {
        return $this->billTotal() - $this->depositHeld();
    }

    /** Menutup kunjungan tanpa pembayaran. Tidak membuat transaksi. */
    public function writeOff(User $owner, string $reason): bool
    {
        return $this->update([
            'status' => 'completed',
            'check_out_at' => $this->checkOutTime(),
            'written_off_at' => now(),
            'written_off_by' => $owner->id,
            'write_off_reason' => $reason,
        ]);
    }

    /** Rincian tagihan untuk daftar tunggakan owner dan dashboard member. */
    public function debtDetails(): array
    {
        return [
            'arrival_id' => $this->id,
            'check_in_at' => $this->check_in_at,
            'total' => $this->billTotal(),
            'orders' => $this->billableOrders->map(fn (PendingOrder $order) => [
                'id' => $order->id,
                'item_type' => $order->item_type,
                'name' => $order->item_name_snapshot,
                'quantity' => $order->quantity,
                'unit_price' => (float) $order->unit_price_snapshot,
                'subtotal' => (float) $order->subtotal,
                'production_status' => $order->production_status,
            ])->values()->all(),
        ];
    }

    // ===== ACCESSORS =====

    public function getDurationAttribute(): string
    {
        if (!$this->check_out_at)
            return '-';

        $diff = $this->check_in_at->diffInMinutes($this->check_out_at);
        $hours = floor($diff / 60);
        $minutes = $diff % 60;

        return "{$hours} jam {$minutes} menit";
    }

    public function getIsGuestAttribute(): bool
    {
        return $this->member_id === null;
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->relationLoaded('member') && $this->member) {
            return $this->member->user->name ?? $this->guest_name ?? 'Tamu';
        }
        return $this->guest_name ?? 'Tamu';
    }
}