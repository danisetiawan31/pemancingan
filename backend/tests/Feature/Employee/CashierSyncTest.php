<?php

// Kontrak API yang diandalkan layar kasir: muat ulang saat menu dibuka kembali,
// pemeriksaan tagihan sebelum pembayaran, dan dialog check-out manual.

use App\Models\Arrival;
use App\Models\PendingOrder;
use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->employee = setUpCashier();
});

function bill(Arrival $arrival)
{
    return test()->getJson("/api/employee/pending-orders/{$arrival->id}");
}

function visitors(): array
{
    return collect(test()->getJson('/api/employee/today-arrivals')->assertOk()->json('data.arrivals'))
        ->keyBy('arrival_id')
        ->all();
}

function transactionsToday(): int
{
    return test()->getJson('/api/employee/transactions?date_from=2026-03-10&date_to=2026-03-10&per_page=1')
        ->assertOk()
        ->json('meta.total');
}

function orderMenu(Arrival $arrival, int $menuId, int $quantity = 1)
{
    return test()->postJson('/api/employee/pending-orders', [
        'arrival_id' => $arrival->id,
        'items'      => [['item_type' => 'menu', 'item_id' => $menuId, 'quantity' => $quantity]],
    ]);
}

function cancelOrder(PendingOrder $order)
{
    return test()->patchJson("/api/employee/pending-orders/{$order->id}/status", [
        'status'              => 'cancelled',
        'cancellation_reason' => 'Salah pesan',
    ]);
}

// ── Daftar tagihan: dasar dialog check-out manual ───────────────

it('memakai aturan yang sama untuk daftar tagihan dan penolakan check-out manual', function (
    string $production,
    string $payment,
    bool $billable,
) {
    $arrival = arriveGuest(deposit: 50000);
    addOrder($arrival, status: $production)->update(['payment_status' => $payment]);

    bill($arrival)->assertOk()->assertJsonCount($billable ? 1 : 0, 'data.orders');

    $response = $this->postJson("/api/employee/check-out/{$arrival->id}");

    if ($billable) {
        $response->assertUnprocessable()->assertJsonPath(
            'message',
            'Masih ada pesanan yang belum dibayar. Proses lewat halaman Pembayaran.',
        );
        expect($arrival->refresh()->status)->toBe('active')
            ->and($arrival->check_out_at)->toBeNull();
    } else {
        $response->assertOk()->assertJsonPath('data.arrival.deposit_returned', 50000);
        expect($arrival->refresh()->status)->toBe('completed');
    }
})->with([
    'menunggu, belum dibayar'  => ['pending', 'unpaid', true],
    'diproses, belum dibayar'  => ['processing', 'unpaid', true],
    'selesai, belum dibayar'   => ['done', 'unpaid', true],
    'dibatalkan'               => ['cancelled', 'unpaid', false],
    'menunggu, sudah dibayar'  => ['pending', 'paid', false],
    'diproses, sudah dibayar'  => ['processing', 'paid', false],
    'selesai, sudah dibayar'   => ['done', 'paid', false],
]);

it('mengirim jumlah, total, dan kolom yang dipakai layar kasir', function () {
    $arrival = arriveGuest();
    addOrder($arrival, price: 15000, quantity: 2, status: 'pending');
    addOrder($arrival, price: 8000);
    addOrder($arrival, price: 99000, status: 'cancelled');

    $data = bill($arrival)->assertOk()->json('data');

    expect($data['orders'])->toHaveCount(2)
        ->and((float) $data['total'])->toBe(38000.0)
        ->and($data['arrival_status'])->toBe('active')
        ->and(array_keys($data['orders'][0]))->toEqualCanonicalizing([
            'id', 'item_type', 'name', 'quantity', 'unit_price', 'subtotal', 'source', 'production_status',
        ]);
});

it('tidak mencampur tagihan pengunjung lain', function () {
    $mine   = arriveGuest();
    $others = arriveGuest();
    $order  = addOrder($mine, price: 10000);
    addOrder($others, price: 70000);

    bill($mine)->assertJsonCount(1, 'data.orders')
        ->assertJsonPath('data.orders.0.id', $order->id)
        ->assertJsonPath('data.total', 10000);
});

it('menolak daftar tagihan dan check-out untuk kedatangan yang tidak ada', function () {
    $this->getJson('/api/employee/pending-orders/999999')->assertNotFound();
    $this->postJson('/api/employee/check-out/999999')->assertNotFound();
});

it('melindungi daftar tagihan dan check-out manual dari role lain', function (string $role) {
    $arrival = arriveGuest();
    Sanctum::actingAs(User::factory()->create(['role' => $role]));

    bill($arrival)->assertForbidden();
    $this->postJson("/api/employee/check-out/{$arrival->id}")->assertForbidden();

    expect($arrival->refresh()->status)->toBe('active');
})->with(['member', 'owner']);

// ── Tagihan berubah selagi layar Pembayaran terbuka ─────────────

it('memuat pesanan yang ditambahkan pegawai setelah tagihan pertama dibuka', function () {
    $arrival = arriveGuest(deposit: 0);
    $menu    = makeMenu(8000);

    orderMenu($arrival, $menu->id)->assertCreated();
    bill($arrival)->assertJsonPath('data.total', 8000);

    orderMenu($arrival, $menu->id, 3)->assertCreated();
    bill($arrival)->assertJsonCount(2, 'data.orders')->assertJsonPath('data.total', 32000);

    checkout($arrival)->assertCreated();

    expect((float) Transaction::sole()->total_amount)->toBe(32000.0);
});

it('memuat pesanan yang dibuat member dari perangkatnya sendiri', function () {
    $member  = makeMember();
    $arrival = arriveMember($member);
    $menu    = makeMenu(12000);
    bill($arrival)->assertJsonCount(0, 'data.orders');

    Sanctum::actingAs($member->user);
    $this->postJson('/api/member/orders', ['items' => [['menu_id' => $menu->id, 'quantity' => 2]]])
        ->assertCreated();

    Sanctum::actingAs($this->employee);
    bill($arrival)->assertJsonCount(1, 'data.orders')
        ->assertJsonPath('data.orders.0.source', 'self')
        ->assertJsonPath('data.total', 24000);
});

it('mengeluarkan pesanan yang dibatalkan dari tagihan dan total', function () {
    $arrival = arriveGuest();
    addOrder($arrival, price: 15000);
    $removed = addOrder($arrival, price: 20000, status: 'pending');

    cancelOrder($removed)->assertOk();

    bill($arrival)->assertJsonCount(1, 'data.orders')->assertJsonPath('data.total', 15000);
});

it('menagih tepat sebesar total yang ditampilkan daftar tagihan', function () {
    $arrival = arriveGuest(deposit: 0);
    addOrder($arrival, price: 15000, quantity: 3, status: 'pending');
    addOrder($arrival, price: 7500, quantity: 2, status: 'processing');
    addOrder($arrival, price: 4000);
    addOrder($arrival, price: 88000, status: 'cancelled');
    $shown = (float) bill($arrival)->json('data.total');

    checkout($arrival)->assertCreated();

    expect($shown)->toBe(64000.0)
        ->and((float) Transaction::sole()->total_amount)->toBe($shown)
        ->and((float) Transaction::sole()->final_amount)->toBe($shown);
});

it('menolak check-out manual bila pesanan masuk setelah dialog dibuka', function () {
    $arrival = arriveGuest(deposit: 50000);
    bill($arrival)->assertJsonCount(0, 'data.orders');

    orderMenu($arrival, makeMenu()->id)->assertCreated();

    $this->postJson("/api/employee/check-out/{$arrival->id}")->assertUnprocessable();
    bill($arrival)->assertJsonCount(1, 'data.orders');
    expect($arrival->refresh()->status)->toBe('active');
});

it('mengizinkan check-out manual setelah semua pesanan dibatalkan', function () {
    $arrival = arriveGuest(deposit: 50000);
    $first   = addOrder($arrival, status: 'pending');
    $second  = addOrder($arrival, status: 'processing');

    cancelOrder($first)->assertOk();
    $this->postJson("/api/employee/check-out/{$arrival->id}")->assertUnprocessable();

    cancelOrder($second)->assertOk();
    $this->postJson("/api/employee/check-out/{$arrival->id}")
        ->assertOk()
        ->assertJsonPath('data.arrival.deposit_returned', 50000);

    expect(Transaction::count())->toBe(0);
});

// ── Data yang dimuat ulang saat menu dibuka kembali ─────────────

it('langsung menampilkan pengunjung yang baru registrasi', function () {
    expect(visitors())->toBeEmpty();

    $id = $this->postJson('/api/employee/check-in', ['type' => 'guest', 'guest_name' => 'Tamu Contoh'])
        ->assertCreated()
        ->json('data.arrival.id');

    expect(visitors())->toHaveKey($id)
        ->and(visitors()[$id]['status'])->toBe('active');
});

it('menandai pengunjung selesai setelah dibayar atau check-out manual', function () {
    $paid   = arriveGuest(deposit: 0);
    $manual = arriveGuest();
    $stays  = arriveGuest();
    addOrder($paid);

    checkout($paid)->assertCreated();
    $this->postJson("/api/employee/check-out/{$manual->id}")->assertOk();

    expect(collect(visitors())->map->status->all())->toEqual([
        $paid->id   => 'completed',
        $manual->id => 'completed',
        $stays->id  => 'active',
    ]);
    bill($paid)->assertJsonPath('data.arrival_status', 'completed')->assertJsonCount(0, 'data.orders');
});

it('menambah hitungan transaksi hari ini setelah pembayaran', function () {
    $arrival = arriveGuest(deposit: 0);
    addOrder($arrival);
    expect(transactionsToday())->toBe(0);

    checkout($arrival)->assertCreated();

    expect(transactionsToday())->toBe(1);
});

it('tidak menghitung transaksi kemarin sebagai transaksi hari ini', function () {
    $arrival = arriveGuest(deposit: 0, attributes: ['check_in_at' => now()->subDay()]);
    addOrder($arrival);
    $this->travelTo('2026-03-09 20:00:00');
    checkout($arrival)->assertCreated();
    $this->travelTo('2026-03-10 10:00:00');

    expect(transactionsToday())->toBe(0);
});

it('memperbarui daftar pesanan masuk saat status berubah dan setelah dibayar', function () {
    $arrival = arriveGuest(deposit: 0);
    $order   = addOrder($arrival, status: 'pending');

    $this->patchJson("/api/employee/pending-orders/{$order->id}/status", ['status' => 'processing'])
        ->assertOk();
    $this->getJson('/api/employee/pending-orders')
        ->assertJsonPath('data.orders.0.production_status', 'processing');

    checkout($arrival)->assertCreated();
    $this->getJson('/api/employee/pending-orders')->assertJsonPath('data.total', 0);
});

it('mengurangi stok ikan yang ditampilkan setelah pembayaran', function () {
    $fish    = makeFish(pricePerKg: 30000, stockKg: 20);
    $arrival = arriveGuest(deposit: 0);
    $shownStock = fn () => (float) collect($this->getJson('/api/employee/fish-stocks')->json('data.fish_stocks'))
        ->firstWhere('id', $fish->id)['current_stock_kg'];
    expect($shownStock())->toBe(20.0);

    checkout($arrival, ['fish_items' => [fishLine($fish, 2.5)]])->assertCreated();

    expect($shownStock())->toBe(17.5);
});

it('menyembunyikan menu yang dinonaktifkan dari daftar pemesanan', function () {
    $menu   = makeMenu();
    $listed = fn () => collect($this->getJson('/api/menus')->assertOk()->json('data'))->pluck('id')->all();
    expect($listed())->toContain($menu->id);

    $this->patchJson("/api/employee/menus/{$menu->id}/availability")->assertOk();

    expect($listed())->not->toContain($menu->id);
    orderMenu(arriveGuest(), $menu->id)->assertUnprocessable();
});

// ── Pencarian member ────────────────────────────────────────────

it('tidak mengembalikan member sebelum ada kata kunci', function (string $query) {
    makeMember(userAttributes: ['name' => 'Member Contoh']);

    $this->getJson('/api/employee/search-member?query=' . urlencode($query))
        ->assertOk()
        ->assertJsonCount(0, 'data.members');
})->with(['kosong' => '', 'spasi saja' => '   ']);

it('membedakan pencarian yang cocok dan yang tidak ditemukan', function () {
    makeMember(userAttributes: ['name' => 'Member Contoh']);

    $this->getJson('/api/employee/search-member?query=Contoh')->assertJsonCount(1, 'data.members');
    $this->getJson('/api/employee/search-member?query=zzzz')->assertJsonCount(0, 'data.members');
});
