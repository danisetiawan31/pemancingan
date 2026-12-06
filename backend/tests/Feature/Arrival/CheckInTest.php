<?php

use App\Models\Arrival;
use App\Models\GuestConfig;
use App\Models\OperationalConfig;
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

it('mengizinkan check-in bila kunjungan kemarin sudah selesai', function () {
    $member = makeMember();
    arriveMember($member, ['check_in_at' => now()->subDay(), 'status' => 'completed']);

    checkInMember($member->id)->assertCreated();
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

    checkInMember($member->id)
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Member masih punya tagihan yang belum dibayar sejak 09/03/2026. Selesaikan di halaman Pembayaran.');

    expect($yesterday->refresh()->status)->toBe('active')
        ->and(Arrival::count())->toBe(1);
});

it('menolak check-in selama kunjungan lama tanpa pesanan belum ditutup', function () {
    $member    = makeMember();
    $yesterday = arriveMember($member, ['check_in_at' => now()->subDay()]);

    checkInMember($member->id)
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Kunjungan member tanggal 09/03/2026 belum diselesaikan. Tutup lewat daftar Belum Diselesaikan di Kedatangan Hari Ini.');

    expect($yesterday->refresh()->status)->toBe('active')
        ->and($yesterday->check_out_at)->toBeNull()
        ->and(Arrival::count())->toBe(1);
});

it('menyebut kunjungan yang bertagihan lebih dulu bila ada beberapa kunjungan lama', function () {
    $member = makeMember();
    arriveMember($member, ['check_in_at' => now()->subDays(3)]);
    addOrder(arriveMember($member, ['check_in_at' => now()->subDay()]));

    checkInMember($member->id)
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Member masih punya tagihan yang belum dibayar sejak 09/03/2026. Selesaikan di halaman Pembayaran.');
});

it('mengizinkan check-in setelah kunjungan lama ditutup dengan catatan', function () {
    $member = makeMember();
    $old    = arriveMember($member, ['check_in_at' => now()->subDay()]);

    manualCheckOut($old, 'Hanya memancing, pulang saat tutup')->assertOk();

    checkInMember($member->id)->assertCreated();
});

it('mengizinkan check-in setelah tagihan lama dibayar', function () {
    $member = makeMember();
    $old    = arriveMember($member, ['check_in_at' => now()->subDay()]);
    addOrder($old);

    checkout($old)->assertCreated();

    checkInMember($member->id)->assertCreated();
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

function manualCheckOut(Arrival $arrival, ?string $notes = null)
{
    return test()->postJson("/api/employee/check-out/{$arrival->id}", ['notes' => $notes]);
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

// ── Kunjungan lama yang belum diselesaikan ──────────────────────
// Hari ini pada test adalah 10 Maret 2026; kolam tutup pukul 19.00.

it('mewajibkan catatan untuk menutup kunjungan lama tanpa transaksi', function (?string $notes) {
    $old = arriveMember(attributes: ['check_in_at' => now()->subDay()]);

    manualCheckOut($old, $notes)
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Catatan wajib diisi untuk menutup kunjungan hari sebelumnya.');

    expect($old->refresh()->status)->toBe('active');
})->with([null, '', '   ']);

it('tidak mewajibkan catatan untuk check-out manual kunjungan hari ini', function () {
    manualCheckOut(arriveMember())->assertOk();
});

it('mencatat jam tutup hari kunjungan saat kunjungan lama ditutup', function () {
    $old = arriveMember(attributes: ['check_in_at' => '2026-03-07 14:30:00']);

    manualCheckOut($old, 'Pulang saat tutup')
        ->assertOk()
        ->assertJsonPath('data.arrival.duration', '4 jam 30 menit');

    expect($old->refresh()->check_out_at->format('Y-m-d H:i:s'))->toBe('2026-03-07 19:00:00')
        ->and($old->notes)->toBe('Pulang saat tutup');
});

it('mencatat jam tutup hari kunjungan saat kunjungan lama dibayar, uangnya tetap masuk hari ini', function () {
    $old = arriveGuest(deposit: 0, attributes: ['check_in_at' => '2026-03-09 08:00:00']);
    addOrder($old);

    checkout($old)->assertCreated();

    expect($old->refresh()->check_out_at->format('Y-m-d H:i:s'))->toBe('2026-03-09 19:00:00')
        ->and(Transaction::sole()->transaction_date->format('Y-m-d H:i:s'))->toBe('2026-03-10 10:00:00');
});

it('tidak menghasilkan durasi mundur bila kunjungan lama datang setelah jam tutup', function () {
    $old = arriveGuest(attributes: ['check_in_at' => '2026-03-09 20:15:00']);

    manualCheckOut($old, 'Dicatat setelah tutup')->assertOk();

    expect($old->refresh()->check_out_at->format('Y-m-d H:i:s'))->toBe('2026-03-09 20:15:00');
});

it('mencatat waktu sebenarnya untuk kunjungan hari ini, termasuk setelah jam tutup', function (string $path) {
    $arrival = arriveGuest(deposit: 0);
    addOrder($arrival, status: $path === 'bayar' ? 'done' : 'cancelled');
    $this->travelTo('2026-03-10 20:30:00');

    $path === 'bayar' ? checkout($arrival)->assertCreated() : manualCheckOut($arrival)->assertOk();

    expect($arrival->refresh()->check_out_at->format('Y-m-d H:i:s'))->toBe('2026-03-10 20:30:00');
})->with(['bayar', 'tanpa transaksi']);

it('mengikuti jam tutup yang diatur owner untuk waktu pulang kunjungan lama', function () {
    OperationalConfig::current()->update(['closing_time' => '21:00']);
    $old = arriveMember(attributes: ['check_in_at' => '2026-03-09 08:00:00']);

    manualCheckOut($old, 'Pulang saat tutup')->assertOk();

    expect($old->refresh()->check_out_at->format('H:i'))->toBe('21:00');
});

it('melaporkan nilai pesanan yang belum dibayar pada tiap kedatangan', function () {
    $owing = arriveMember(attributes: ['check_in_at' => now()->subDay()]);
    addOrder($owing, price: 15000, quantity: 2);
    addOrder($owing, price: 5000, status: 'pending');
    addOrder($owing, price: 99000, status: 'cancelled');
    addOrder($owing, price: 77000)->update(['payment_status' => 'paid']);

    $clean = arriveGuest(attributes: ['check_in_at' => now()->subDay()]);

    $arrivals = collect($this->getJson('/api/employee/today-arrivals')->assertOk()->json('data.arrivals'))
        ->keyBy('arrival_id');

    expect($arrivals[$owing->id]['unpaid_total'])->toEqual(35000)
        ->and($arrivals[$clean->id]['unpaid_total'])->toEqual(0);
});

it('memberi tahu pemindai QR bahwa kedatangan aktif berasal dari hari sebelumnya', function (int $daysAgo, bool $overdue) {
    $member = makeMember();
    arriveMember($member, ['check_in_at' => now()->subDays($daysAgo)]);

    $this->postJson('/api/employee/resolve-qr', ['qr_hash' => $member->qr_code_hash, 'member_id' => $member->member_id])
        ->assertOk()
        ->assertJsonPath('data.active_arrival.is_overdue', $overdue);
})->with([[0, false], [1, true]]);

// ── QR ──────────────────────────────────────────────────────────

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
