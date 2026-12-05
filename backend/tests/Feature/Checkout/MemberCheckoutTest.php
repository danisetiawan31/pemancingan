<?php

use App\Models\Notification;
use App\Models\Transaction;
use App\Models\TransactionItem;

beforeEach(function () {
    $this->employee = setUpCashier();
});

it('menjumlahkan ikan, pesanan, dan denda serta memberi diskon tier hanya pada ikan', function () {
    $member  = makeMember(points: 50); // BRONZE, 1%
    $arrival = arriveMember($member);
    addOrder($arrival, price: 15000, quantity: 2);
    $fish = makeFish(pricePerKg: 30000);

    checkout($arrival, [
        'fish_items'    => [fishLine($fish, 2)],
        'penalty_items' => [penaltyLine(price: 5000)],
    ])
        ->assertCreated()
        ->assertJsonPath('data.transaction.total_amount', 95000)
        ->assertJsonPath('data.transaction.discount_tier', 600)
        ->assertJsonPath('data.transaction.final_amount', 94400)
        ->assertJsonPath('data.transaction.points_earned', 9);

    $transaction = Transaction::sole();

    expect((float) $transaction->final_amount)->toBe(94400.0)
        ->and($transaction->processed_by)->toEqual($this->employee->id)
        ->and($transaction->status)->toBe('paid');
});

it('menerapkan persentase diskon sesuai batas tier', function (int $points, int $expectedDiscount) {
    $arrival = arriveMember(makeMember($points));
    $fish    = makeFish(pricePerKg: 100000);

    checkout($arrival, ['fish_items' => [fishLine($fish, 1)]])
        ->assertCreated()
        ->assertJsonPath('data.transaction.discount_tier', $expectedDiscount)
        ->assertJsonPath('data.transaction.final_amount', 100000 - $expectedDiscount);
})->with([
    'REGULAR 0 poin'    => [0, 0],
    'REGULAR 49 poin'   => [49, 0],
    'BRONZE 50 poin'    => [50, 1000],
    'BRONZE 399 poin'   => [399, 1000],
    'SILVER 400 poin'   => [400, 3000],
    'SILVER 799 poin'   => [799, 3000],
    'GOLD 800 poin'     => [800, 5000],
]);

it('menghitung poin dari ikan dan pesanan tanpa denda, dibulatkan ke bawah', function () {
    $member  = makeMember();
    $arrival = arriveMember($member);
    addOrder($arrival, price: 9999);
    $fish = makeFish(pricePerKg: 40000);

    checkout($arrival, [
        'fish_items'    => [fishLine($fish, 1)],
        'penalty_items' => [penaltyLine('Kerusakan Total', 200000)],
    ])->assertCreated()->assertJsonPath('data.transaction.points_earned', 4);

    expect($member->refresh()->total_points)->toBe(4);
});

it('menambah poin dan berat ikan, menaikkan tier, dan mengirim notifikasi', function () {
    $member  = makeMember(points: 45);
    $arrival = arriveMember($member);
    $fish    = makeFish(pricePerKg: 30000);

    checkout($arrival, ['fish_items' => [fishLine($fish, 2)]])
        ->assertCreated()
        // diskon memakai tier sebelum transaksi
        ->assertJsonPath('data.transaction.discount_tier', 0)
        ->assertJsonPath('data.tier_upgraded', true)
        ->assertJsonPath('data.new_tier', 'BRONZE');

    $member->refresh();

    expect($member->total_points)->toBe(51)
        ->and((float) $member->total_fish_weight)->toBe(2.0)
        ->and($member->tier->name)->toBe('BRONZE')
        ->and($member->last_transaction_date->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and(Notification::where('user_id', $member->user_id)->where('type', 'tier_upgraded')->count())->toBe(1);
});

it('memakai voucher tertua secara otomatis dan hanya satu', function () {
    $member  = makeMember();
    $arrival = arriveMember($member);
    $newer   = makeVoucher($member, amount: 20000, month: 2);
    $older   = makeVoucher($member, amount: 10000, month: 1);
    $fish    = makeFish(pricePerKg: 50000);

    checkout($arrival, ['fish_items' => [fishLine($fish, 1)]])
        ->assertCreated()
        ->assertJsonPath('data.voucher_used', true)
        ->assertJsonPath('data.transaction.final_amount', 40000);

    expect($older->refresh()->status)->toBe('used')
        ->and($older->transaction_id)->toEqual(Transaction::sole()->id)
        ->and($newer->refresh()->status)->toBe('unused');
});

// Aturan bisnis: sisa nilai voucher hangus.
it('menghanguskan sisa voucher yang melebihi tagihan', function () {
    $member  = makeMember();
    $arrival = arriveMember($member);
    $voucher = makeVoucher($member, amount: 100000);
    addOrder($arrival, price: 30000);

    checkout($arrival)
        ->assertCreated()
        ->assertJsonPath('data.transaction.final_amount', 0)
        ->assertJsonPath('data.transaction.discount_voucher', '100000.00');

    expect($voucher->refresh()->status)->toBe('used');
});

it('menutup kedatangan, melunasi pesanan, dan menyimpan item transaksi', function () {
    $arrival   = arriveMember();
    $order     = addOrder($arrival, price: 15000);
    $cancelled = addOrder($arrival, price: 99000, status: 'cancelled');
    $fish      = makeFish(pricePerKg: 30000);

    checkout($arrival, [
        'fish_items'    => [fishLine($fish, 1.5)],
        'penalty_items' => [penaltyLine(price: 5000, quantity: 2)],
    ])->assertCreated()->assertJsonPath('data.transaction.total_amount', 70000);

    $transaction = Transaction::sole();

    expect($arrival->refresh()->status)->toBe('completed')
        ->and($arrival->check_out_at)->not->toBeNull()
        ->and($order->refresh()->payment_status)->toBe('paid')
        ->and($order->transaction_id)->toEqual($transaction->id)
        ->and($cancelled->refresh()->payment_status)->toBe('unpaid')
        ->and(TransactionItem::where('transaction_id', $transaction->id)->pluck('item_type')->sort()->values()->all())
        ->toBe(['fish', 'menu', 'penalty']);
});

// Aturan bisnis: pesanan yang belum "Selesai" tetap ditagih (pegawai diberi peringatan di UI).
it('ikut menagih pesanan yang belum selesai', function (string $status) {
    $arrival = arriveMember();
    addOrder($arrival, price: 15000, status: $status);

    checkout($arrival)->assertCreated()->assertJsonPath('data.transaction.total_amount', 15000);
})->with(['pending', 'processing']);

// Aturan bisnis: harga denda tetap, mengikuti config/penalties.php.
it('menolak denda dengan harga atau nama di luar daftar', function (string $name, int $price) {
    $arrival = arriveMember();

    checkout($arrival, ['penalty_items' => [penaltyLine($name, $price)]])
        ->assertUnprocessable();

    expect(Transaction::count())->toBe(0)
        ->and($arrival->refresh()->status)->toBe('active');
})->with([
    'harga diturunkan'   => ['Kerusakan Total', 1],
    'harga dinaikkan'    => ['Kail Rusak', 50000],
    'nama tidak dikenal' => ['Denda Karangan', 5000],
]);

it('menyediakan status produksi pada daftar tagihan untuk peringatan di kasir', function () {
    $arrival = arriveMember();
    addOrder($arrival, status: 'processing');

    $this->getJson("/api/employee/pending-orders/{$arrival->id}")
        ->assertJsonPath('data.orders.0.production_status', 'processing');
});
