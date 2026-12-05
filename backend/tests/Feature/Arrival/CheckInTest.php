<?php

use App\Models\Arrival;
use App\Models\GuestConfig;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->employee = setUpCashier();
});

function checkInMember(int $memberId)
{
    return test()->postJson('/api/employee/check-in', ['type' => 'member', 'member_id' => $memberId]);
}

it('mencatat kedatangan member', function () {
    $member = makeMember(points: 60);

    checkInMember($member->id)
        ->assertCreated()
        ->assertJsonPath('data.arrival.member.tier', 'BRONZE')
        ->assertJsonPath('data.arrival.status', 'active');

    expect(Arrival::sole()->checked_in_by)->toEqual($this->employee->id);
});

it('mencatat tamu dengan deposit dari konfigurasi owner', function () {
    GuestConfig::create(['deposit_amount' => 75000]);

    $this->postJson('/api/employee/check-in', ['type' => 'guest', 'guest_name' => 'Tamu Contoh'])
        ->assertCreated()
        ->assertJsonPath('data.arrival.deposit_amount', 75000)
        ->assertJsonPath('data.arrival.is_guest', true);
});

it('mewajibkan nama tamu', function () {
    $this->postJson('/api/employee/check-in', ['type' => 'guest'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('guest_name');
});

it('menolak check-in dua kali pada hari yang sama', function () {
    $member = makeMember();

    checkInMember($member->id)->assertCreated();
    checkInMember($member->id)->assertUnprocessable();

    expect(Arrival::count())->toBe(1);
});

it('menutup kedatangan kemarin saat member check-in lagi', function () {
    $member    = makeMember();
    $yesterday = arriveMember($member, ['check_in_at' => now()->subDay()]);

    checkInMember($member->id)->assertCreated();

    expect($yesterday->refresh()->status)->toBe('completed')
        ->and(Arrival::where('status', 'active')->count())->toBe(1);
});

it('menolak check-in member nonaktif tanpa meninggalkan transaksi database terbuka', function () {
    $member = makeMember(userAttributes: ['status' => 'deactivated']);
    $level  = DB::transactionLevel();

    checkInMember($member->id)->assertUnprocessable();

    expect(closeLeakedTransactions($level))->toBe(0)
        ->and(Arrival::count())->toBe(0);
});

it('menolak check-in selama masih ada tagihan lama yang belum dibayar', function () {
    $member    = makeMember();
    $yesterday = arriveMember($member, ['check_in_at' => now()->subDay()]);
    addOrder($yesterday);

    checkInMember($member->id)->assertUnprocessable();

    expect($yesterday->refresh()->status)->toBe('active')
        ->and(Arrival::count())->toBe(1);
});

it('menampilkan kedatangan lama yang masih aktif dengan penanda', function () {
    $old = arriveGuest(attributes: ['check_in_at' => now()->subDay()]);
    arriveGuest(attributes: ['check_in_at' => now()->subDay(), 'status' => 'completed']);
    $today = arriveGuest();

    $arrivals = collect($this->getJson('/api/employee/today-arrivals')->assertOk()->json('data.arrivals'));

    expect($arrivals->pluck('is_overdue', 'arrival_id')->all())->toEqual([$today->id => false, $old->id => true]);
});

it('dapat membayar kedatangan dari hari sebelumnya', function () {
    $old = arriveGuest(deposit: 0, attributes: ['check_in_at' => now()->subDay()]);
    addOrder($old);

    $this->getJson('/api/employee/pending-orders')->assertJsonPath('data.total', 1);
    checkout($old)->assertCreated();
});

// ── Check-out manual (pulang tanpa transaksi) ───────────────────

function manualCheckOut(Arrival $arrival)
{
    return test()->postJson("/api/employee/check-out/{$arrival->id}");
}

it('mengeluarkan member tanpa transaksi', function () {
    $arrival = arriveMember();

    manualCheckOut($arrival)->assertOk()->assertJsonPath('data.arrival.deposit_returned', 0);

    expect($arrival->refresh()->status)->toBe('completed')
        ->and(Transaction::count())->toBe(0);
});

it('mengembalikan deposit penuh pada tamu yang pulang tanpa transaksi', function () {
    $arrival = arriveGuest(deposit: 50000);
    addOrder($arrival, status: 'cancelled');

    manualCheckOut($arrival)->assertOk()->assertJsonPath('data.arrival.deposit_returned', 50000);
});

it('menolak check-out manual selama masih ada pesanan yang harus dibayar', function (string $status) {
    $arrival = arriveMember();
    addOrder($arrival, status: $status);

    manualCheckOut($arrival)->assertUnprocessable();

    expect($arrival->refresh()->status)->toBe('active');
})->with(['pending', 'processing', 'done']);

it('menolak check-out manual untuk kedatangan yang sudah selesai', function () {
    manualCheckOut(arriveGuest(attributes: ['status' => 'completed']))->assertUnprocessable();
});

it('mengenali QR member yang valid beserta status kedatangannya', function () {
    $member = makeMember();
    $qr     = ['qr_hash' => $member->qr_code_hash, 'member_id' => $member->member_id];

    $this->postJson('/api/employee/resolve-qr', $qr)
        ->assertOk()
        ->assertJsonPath('data.id', $member->id)
        ->assertJsonPath('data.active_arrival.exists', false);

    arriveMember($member);

    $this->postJson('/api/employee/resolve-qr', $qr)->assertJsonPath('data.active_arrival.exists', true);
});

it('menolak QR yang tidak dikenal atau dimanipulasi', function () {
    $member = makeMember();
    $other  = makeMember();

    $this->postJson('/api/employee/resolve-qr', ['qr_hash' => 'palsu', 'member_id' => $member->member_id])
        ->assertNotFound();

    $this->postJson('/api/employee/resolve-qr', ['qr_hash' => $member->qr_code_hash, 'member_id' => $other->member_id])
        ->assertUnprocessable();
});

it('menolak QR member nonaktif', function () {
    $member = makeMember(userAttributes: ['status' => 'deactivated']);

    $this->postJson('/api/employee/resolve-qr', ['qr_hash' => $member->qr_code_hash, 'member_id' => $member->member_id])
        ->assertUnprocessable();
});
