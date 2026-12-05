<?php

use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\MemberTierSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-03-10 10:00:00');
    $this->seed(MemberTierSeeder::class);
});

it('menolak checkout kedua untuk kedatangan yang sama', function () {
    actingAsEmployee();
    $arrival = arriveMember();
    addOrder($arrival);

    checkout($arrival)->assertCreated();
    checkout($arrival)->assertUnprocessable();

    expect(Transaction::count())->toBe(1);
});

it('menolak checkout tanpa item yang bisa ditagih', function () {
    actingAsEmployee();
    $arrival = arriveMember();
    addOrder($arrival, status: 'cancelled');

    checkout($arrival)->assertUnprocessable();

    expect($arrival->refresh()->status)->toBe('active');
});

it('menolak checkout member yang sudah dinonaktifkan', function () {
    actingAsEmployee();
    $member  = makeMember(userAttributes: ['status' => 'deactivated']);
    $arrival = arriveMember($member);
    addOrder($arrival);

    checkout($arrival)->assertUnprocessable();

    expect(Transaction::count())->toBe(0);
});

it('memvalidasi input checkout', function (array $payload, string $field) {
    actingAsEmployee();
    $arrival = arriveMember();

    checkout($arrival, $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'kedatangan tidak ada' => [['arrival_id' => 9999], 'arrival_id'],
    'ikan tidak ada'       => [['fish_items' => [['item_id' => 9999, 'quantity' => 1]]], 'fish_items.0.item_id'],
    'berat nol'            => [['fish_items' => [['item_id' => 1, 'quantity' => 0]]], 'fish_items.0.quantity'],
    'harga denda negatif'  => [['penalty_items' => [['name' => 'X', 'quantity' => 1, 'unit_price' => -1]]], 'penalty_items.0.unit_price'],
    'tips negatif'         => [['tips' => -1], 'tips'],
]);

it('menolak request tanpa login', function () {
    $arrival = arriveMember();

    checkout($arrival)->assertUnauthorized();
});

it('menolak role selain pegawai', function (string $role) {
    Sanctum::actingAs(User::factory()->create(['role' => $role]));
    $arrival = arriveMember();
    addOrder($arrival);

    checkout($arrival)->assertForbidden();

    expect(Transaction::count())->toBe(0);
})->with(['owner', 'member']);

it('tidak membocorkan pesan exception saat checkout gagal', function () {
    actingAsEmployee();
    $arrival = arriveMember();
    addOrder($arrival);
    Transaction::creating(fn () => throw new RuntimeException('detail-internal-rahasia'));

    $response = checkout($arrival)->assertStatus(500);

    expect($response->json('message'))->not->toContain('detail-internal-rahasia');
});
