<?php

use App\Models\Transaction;

beforeEach(fn () => setUpCashier());

it('menghitung sisa bayar dan kembalian dari deposit tamu', function (int $bill, int $due, int $used, int $change) {
    $arrival = arriveGuest(deposit: 50000);
    addOrder($arrival, price: $bill);

    checkout($arrival)
        ->assertCreated()
        ->assertJsonPath('data.transaction.final_amount', $due)
        ->assertJsonPath('data.transaction.deposit_used', $used)
        ->assertJsonPath('data.transaction.deposit_change', $change);

    expect((float) Transaction::sole()->final_amount)->toBe((float) $due);

    // Riwayat transaksi harus menampilkan angka deposit yang sama dengan nota.
    $history = $this->getJson('/api/employee/transactions')->assertOk()->json('data.0');

    expect((int) $history['deposit_used'])->toBe($used)
        ->and((int) $history['deposit_change'])->toBe($change);
})->with([
    'tagihan di atas deposit'  => [80000, 30000, 50000, 0],
    'tagihan sama dengan deposit' => [50000, 0, 50000, 0],
    'tagihan di bawah deposit' => [30000, 0, 30000, 20000],
]);

it('tidak memberi tamu diskon, poin, maupun voucher', function () {
    $arrival = arriveGuest(deposit: 0);
    $fish    = makeFish(pricePerKg: 100000);

    checkout($arrival, ['fish_items' => [fishLine($fish, 1)]])
        ->assertCreated()
        ->assertJsonPath('data.transaction.discount_tier', 0)
        ->assertJsonPath('data.transaction.discount_voucher', 0)
        ->assertJsonPath('data.transaction.points_earned', 0)
        ->assertJsonPath('data.voucher_used', false)
        ->assertJsonPath('data.customer.is_guest', true);

    expect($arrival->refresh()->status)->toBe('completed');
});
