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
    ];

    protected $appends = ['is_guest', 'display_name'];

    protected $casts = [
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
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

        $closing = $this->check_in_at->copy()
            ->setTimeFromTimeString(config('operational.closing_time'));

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