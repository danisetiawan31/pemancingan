<?php

use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => setUpCashier());

it('mengurangi stok sesuai berat ikan dan menjumlahkan baris ikan yang sama', function () {
    $fish = makeFish(stockKg: 10);

    checkout(arriveMember(), ['fish_items' => [fishLine($fish, 3), fishLine($fish, 4.25)]])
        ->assertCreated();

    expect(stockOf($fish))->toBe(2.75);
});

it('membatalkan seluruh transaksi bila stok salah satu ikan kurang', function () {
    $member  = makeMember(points: 10);
    $arrival = arriveMember($member);
    $order   = addOrder($arrival);
    $voucher = makeVoucher($member, amount: 5000);
    $enough  = makeFish(stockKg: 10);
    $short   = makeFish(stockKg: 1);

    checkout($arrival, ['fish_items' => [fishLine($enough, 2), fishLine($short, 2)]])
        ->assertUnprocessable()
        ->assertJsonPath('success', false);

    expect(Transaction::count())->toBe(0)
        ->and(stockOf($enough))->toBe(10.0)
        ->and(stockOf($short))->toBe(1.0)
        ->and($arrival->refresh()->status)->toBe('active')
        ->and($order->refresh()->payment_status)->toBe('unpaid')
        ->and($voucher->refresh()->status)->toBe('unused')
        ->and($member->refresh()->total_points)->toBe(10);
});

it('menolak bila gabungan baris ikan yang sama melebihi stok', function () {
    $fish = makeFish(stockKg: 5);

    checkout(arriveMember(), ['fish_items' => [fishLine($fish, 3), fishLine($fish, 3)]])
        ->assertUnprocessable();

    expect(stockOf($fish))->toBe(5.0);
});

it('mengirim notifikasi stok menipis hanya saat stok melewati ambang', function () {
    $owner = User::factory()->owner()->create();
    $fish  = makeFish(stockKg: 10, thresholdKg: 5);
    $count = fn () => Notification::where('user_id', $owner->id)->where('type', 'low_stock')->count();

    checkout(arriveMember(), ['fish_items' => [fishLine($fish, 4)]])->assertCreated();
    expect($count())->toBe(0);

    checkout(arriveMember(), ['fish_items' => [fishLine($fish, 1)]])->assertCreated();
    expect($count())->toBe(1);

    checkout(arriveMember(), ['fish_items' => [fishLine($fish, 1)]])->assertCreated();
    expect($count())->toBe(1);
});

it('tidak meninggalkan file bukti bayar bila checkout dibatalkan', function () {
    $fish = makeFish(stockKg: 1);

    checkout(arriveMember(), [
        'fish_items'     => [fishLine($fish, 2)],
        'payment_method' => 'transfer',
        'payment_proof'  => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertUnprocessable();

    expect(Storage::disk('public')->allFiles('payment-proofs'))->toBeEmpty();
});
