<?php

use App\Models\Arrival;
use App\Models\OperationalConfig;
use App\Models\User;
use Database\Seeders\OperationalConfigSeeder;
use Laravel\Sanctum\Sanctum;

// Hari ini pada test adalah 10 Maret 2026; jam tutup bawaan 19.00.

beforeEach(function () {
    $this->employee = setUpCashier();
});

function registerVisitor(string $type)
{
    $payload = $type === 'member'
        ? ['type' => 'member', 'member_id' => makeMember()->id]
        : ['type' => 'guest', 'guest_name' => 'Tamu Contoh'];

    return test()->postJson('/api/employee/check-in', $payload);
}

function closeAt(string $time): void
{
    OperationalConfig::current()->update(['closing_time' => $time]);
}

function actingAsRole(string $role): void
{
    Sanctum::actingAs(User::factory()->create(['role' => $role]));
}

function saveClosingTime(mixed $time)
{
    return test()->putJson('/api/owner/operational-config', ['closing_time' => $time]);
}

// ── Registrasi ──────────────────────────────────────────────────

it('menerima registrasi sebelum jam tutup', function (string $type, string $time) {
    $this->travelTo("2026-03-10 {$time}");

    registerVisitor($type)->assertCreated();
})->with(['member', 'guest'])->with(['00:00:00', '10:00:00', '18:59:59']);

it('menolak registrasi mulai jam tutup', function (string $type, string $time) {
    $this->travelTo("2026-03-10 {$time}");

    registerVisitor($type)
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Registrasi sudah ditutup sejak pukul 19.00.');

    expect(Arrival::count())->toBe(0);
})->with(['member', 'guest'])->with(['19:00:00', '19:00:01', '23:59:59']);

it('tetap memvalidasi isian setelah jam tutup', function () {
    $this->travelTo('2026-03-10 20:00:00');

    $this->postJson('/api/employee/check-in', ['type' => 'guest'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('guest_name');
});

it('mengikuti jam tutup yang diatur owner saat registrasi', function () {
    closeAt('21:00');
    $this->travelTo('2026-03-10 20:00:00');
    registerVisitor('guest')->assertCreated();

    closeAt('08:30');
    registerVisitor('guest')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Registrasi sudah ditutup sejak pukul 08.30.');
});

// ── Yang tetap boleh setelah tutup ──────────────────────────────

it('tetap menerima pesanan dan pembayaran setelah jam tutup', function () {
    $arrival = arriveGuest(deposit: 0);
    $menu    = makeMenu(15000);
    $this->travelTo('2026-03-10 20:00:00');

    $this->postJson('/api/employee/pending-orders', [
        'arrival_id' => $arrival->id,
        'items'      => [['item_type' => 'menu', 'item_id' => $menu->id, 'quantity' => 1]],
    ])->assertCreated();

    checkout($arrival)->assertCreated();

    expect($arrival->refresh()->status)->toBe('completed');
});

it('tetap mengizinkan check-out tanpa transaksi setelah jam tutup', function () {
    $arrival = arriveGuest(deposit: 50000);
    $this->travelTo('2026-03-10 20:00:00');

    $this->postJson("/api/employee/check-out/{$arrival->id}")
        ->assertOk()
        ->assertJsonPath('data.arrival.deposit_returned', 50000);
});

it('tetap membaca QR member setelah jam tutup', function () {
    $member = makeMember();
    $this->travelTo('2026-03-10 20:00:00');

    $this->postJson('/api/employee/resolve-qr', ['qr_hash' => $member->qr_code_hash, 'member_id' => $member->member_id])
        ->assertOk();
});

// ── Status untuk layar pegawai ──────────────────────────────────

it('memberi tahu pegawai jam tutup dan status tutup', function (string $time, bool $closed) {
    $this->travelTo("2026-03-10 {$time}");

    $this->getJson('/api/employee/operational-config')
        ->assertOk()
        ->assertExactJson(['success' => true, 'data' => ['closing_time' => '19:00', 'is_closed' => $closed]]);
})->with([['18:59:59', false], ['19:00:00', true]]);

it('membuat satu baris konfigurasi bawaan saja', function () {
    $this->getJson('/api/employee/operational-config')->assertOk();
    $this->getJson('/api/employee/operational-config')->assertOk();

    expect(OperationalConfig::count())->toBe(1);
});

it('mengisi jam tutup lewat seeder tanpa menimpa pilihan owner', function () {
    $this->seed(OperationalConfigSeeder::class);
    expect(OperationalConfig::sole()->closing_time)->toBe('19:00');

    closeAt('21:00');
    $this->seed(OperationalConfigSeeder::class);

    expect(OperationalConfig::sole()->closing_time)->toBe('21:00');
});

// ── Pengaturan owner ────────────────────────────────────────────

it('mengizinkan owner melihat dan mengubah jam tutup', function () {
    actingAsRole('owner');

    $this->getJson('/api/owner/operational-config')->assertOk()->assertJsonPath('data.closing_time', '19:00');

    saveClosingTime('21:30')->assertOk()->assertJsonPath('data.closing_time', '21:30');

    $this->getJson('/api/owner/operational-config')->assertJsonPath('data.closing_time', '21:30');
    expect(OperationalConfig::count())->toBe(1);
});

it('menolak jam tutup yang formatnya salah', function (mixed $time) {
    actingAsRole('owner');

    saveClosingTime($time)->assertUnprocessable()->assertJsonValidationErrors('closing_time');

    expect(OperationalConfig::current()->closing_time)->toBe('19:00');
})->with([null, '', '7:00', '19.00', '24:00', '19:60', '19:00:00', 'malam', 1900]);

it('melarang selain owner mengubah jam tutup', function (string $role) {
    actingAsRole($role);

    saveClosingTime('23:00')->assertForbidden();

    expect(OperationalConfig::current()->closing_time)->toBe('19:00');
})->with(['employee', 'member']);
