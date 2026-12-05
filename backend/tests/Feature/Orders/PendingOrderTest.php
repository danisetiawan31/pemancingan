<?php

use App\Models\Arrival;
use App\Models\PendingOrder;

beforeEach(fn () => setUpCashier());

function placeOrder(Arrival $arrival, array $items)
{
    return test()->postJson('/api/employee/pending-orders', ['arrival_id' => $arrival->id, 'items' => $items]);
}

function menuItem(int $id, int $quantity = 1): array
{
    return ['item_type' => 'menu', 'item_id' => $id, 'quantity' => $quantity];
}

function setStatus(PendingOrder $order, string $status, ?string $reason = null)
{
    return test()->patchJson("/api/employee/pending-orders/{$order->id}/status", [
        'status'              => $status,
        'cancellation_reason' => $reason,
    ]);
}

it('menyimpan nama dan harga menu saat dipesan', function () {
    $arrival = arriveMember();
    $menu    = makeMenu(15000);

    placeOrder($arrival, [menuItem($menu->id, 3)])->assertCreated();
    $menu->update(['price' => 99000]);

    $order = PendingOrder::sole();

    expect((float) $order->subtotal)->toBe(45000.0)
        ->and((float) $order->unit_price_snapshot)->toBe(15000.0)
        ->and($order->production_status)->toBe('pending')
        ->and($order->payment_status)->toBe('unpaid');
});

it('menolak menu yang tidak tersedia', function () {
    $menu = makeMenu(attributes: ['availability' => 'unavailable']);

    placeOrder(arriveMember(), [menuItem($menu->id)])->assertUnprocessable();

    expect(PendingOrder::count())->toBe(0);
});

it('menolak alat rental yang nonaktif', function () {
    $rental = makeRental(attributes: ['is_active' => false]);

    placeOrder(arriveMember(), [['item_type' => 'rental', 'item_id' => $rental->id, 'quantity' => 1]])
        ->assertUnprocessable();
});

it('menolak pesanan untuk kedatangan yang sudah selesai atau bukan hari ini', function (array $attributes) {
    $arrival = arriveMember(attributes: $attributes);

    placeOrder($arrival, [menuItem(makeMenu()->id)])->assertUnprocessable();
})->with([
    'sudah selesai' => [['status' => 'completed']],
    'kemarin'       => [['check_in_at' => '2026-03-09 10:00:00']],
]);

it('mengubah status produksi pesanan', function () {
    $order = addOrder(arriveMember(), status: 'pending');

    setStatus($order, 'processing')->assertOk();
    setStatus($order, 'done')->assertOk();

    expect($order->refresh()->production_status)->toBe('done');
});

it('mewajibkan alasan saat membatalkan pesanan', function () {
    $order = addOrder(arriveMember(), status: 'pending');

    setStatus($order, 'cancelled')->assertUnprocessable();
    setStatus($order, 'cancelled', 'Salah pesan')->assertOk();

    expect($order->refresh()->cancellation_reason)->toBe('Salah pesan');
});

it('tidak mengizinkan perubahan pada pesanan yang sudah dibayar', function () {
    $arrival = arriveMember();
    $order   = addOrder($arrival);
    checkout($arrival)->assertCreated();

    setStatus($order, 'cancelled', 'Terlambat')->assertUnprocessable();

    expect($order->refresh()->production_status)->toBe('done');
});

it('menampilkan tagihan per kedatangan tanpa pesanan batal', function () {
    $arrival = arriveMember();
    addOrder($arrival, price: 15000);
    addOrder($arrival, price: 99000, status: 'cancelled');

    $this->getJson("/api/employee/pending-orders/{$arrival->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data.orders')
        ->assertJsonPath('data.total', 15000);
});

it('mengirim nama pelanggan pada daftar pesanan masuk', function () {
    $member = makeMember(userAttributes: ['name' => 'Member Contoh']);
    addOrder(arriveMember($member));
    addOrder(arriveGuest());

    $names = $this->getJson('/api/employee/pending-orders')->assertOk()->json('data.orders.*.customer_name');

    expect($names)->toEqualCanonicalizing(['Member Contoh', 'Tamu Contoh']);
});

it('tidak menyimpan sebagian pesanan bila salah satu item ditolak', function () {
    $arrival   = arriveMember();
    $available = makeMenu();
    $soldOut   = makeMenu(attributes: ['availability' => 'unavailable']);

    $this->postJson('/api/employee/pending-orders', [
        'arrival_id' => $arrival->id,
        'items'      => [
            ['item_type' => 'menu', 'item_id' => $available->id, 'quantity' => 1],
            ['item_type' => 'menu', 'item_id' => $soldOut->id, 'quantity' => 1],
        ],
    ])->assertUnprocessable();

    expect(PendingOrder::count())->toBe(0);
});

// ID alat rental tidak terkait dengan tabel menu.
it('menyimpan pesanan rental walaupun belum ada menu', function () {
    $arrival = arriveMember();
    $rental  = makeRental(10000);

    $this->postJson('/api/employee/pending-orders', [
        'arrival_id' => $arrival->id,
        'items'      => [['item_type' => 'rental', 'item_id' => $rental->id, 'quantity' => 2]],
    ])->assertCreated();

    expect((float) PendingOrder::sole()->subtotal)->toBe(20000.0);
});
