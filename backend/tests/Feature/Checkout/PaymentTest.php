<?php

use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    setUpCashier();
    $this->arrival = arriveMember();
    addOrder($this->arrival, price: 30000);
});

it('memproses pembayaran cash tanpa bukti', function () {
    checkout($this->arrival)->assertCreated()->assertJsonPath('data.transaction.payment_method', 'cash');
});

it('mewajibkan bukti pembayaran untuk transfer dan QRIS', function (string $method) {
    checkout($this->arrival, ['payment_method' => $method])->assertUnprocessable();

    expect(Transaction::count())->toBe(0)
        ->and($this->arrival->refresh()->status)->toBe('active');
})->with(['transfer', 'qris']);

it('menyimpan file bukti pembayaran', function (string $method) {
    checkout($this->arrival, [
        'payment_method' => $method,
        'payment_proof'  => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertCreated();

    Storage::disk('public')->assertExists('payment-proofs/' . Transaction::sole()->payment_proof);
})->with(['transfer', 'qris']);

it('menolak bukti pembayaran dengan tipe atau ukuran yang salah', function (Closure $file) {
    checkout($this->arrival, ['payment_method' => 'transfer', 'payment_proof' => $file()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('payment_proof');
})->with([
    'bukan gambar' => [fn () => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')],
    'lebih dari 5MB' => [fn () => UploadedFile::fake()->image('bukti.jpg')->size(6000)],
]);

it('menolak metode pembayaran yang tidak dikenal', function () {
    checkout($this->arrival, ['payment_method' => 'utang'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('payment_method');
});

it('tidak meminta bukti bila tagihan tertutup deposit', function () {
    $arrival = arriveGuest(deposit: 50000);
    addOrder($arrival, price: 30000);

    checkout($arrival, ['payment_method' => 'transfer'])->assertCreated();
});

// Perilaku saat ini: server mengisi "cash" bila metode tidak dikirim.
it('mencatat cash bila metode pembayaran tidak dikirim', function () {
    checkout($this->arrival, ['payment_method' => null])
        ->assertCreated()
        ->assertJsonPath('data.transaction.payment_method', 'cash');
});

it('menyimpan tips tanpa menambahkannya ke total tagihan', function () {
    checkout($this->arrival, ['tips' => 5000])
        ->assertCreated()
        ->assertJsonPath('data.transaction.final_amount', 30000);

    expect((float) Transaction::sole()->tips)->toBe(5000.0);
});
