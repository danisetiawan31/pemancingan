<?php

// Pendapatan Bersih = tagihan setelah diskon, termasuk bagian yang dibayar dari deposit tamu.

beforeEach(fn () => setUpCashier());

function reportSummary(): array
{
    return test()->getJson('/api/owner/reports/summary?period=daily')->assertOk()->json('data');
}

function reportTrendToday(): array
{
    return collect(test()->getJson('/api/owner/reports/daily-trend')->assertOk()->json('data'))
        ->firstWhere('date', '2026-03-10');
}

it('memasukkan bagian tagihan yang dibayar dari deposit', function (int $bill, int $paid, int $fromDeposit) {
    $arrival = arriveGuest(deposit: 50000);
    addOrder($arrival, price: $bill);
    checkout($arrival)->assertCreated();

    actingAsOwner();
    $summary = reportSummary();

    expect((int) $summary['net_revenue'])->toBe($bill)
        ->and((int) $summary['total_deposit_used'])->toBe($fromDeposit)
        ->and((int) $summary['net_revenue'] - (int) $summary['total_deposit_used'])->toBe($paid)
        ->and((int) reportTrendToday()['net_revenue'])->toBe($bill);

    // Rincian metode pembayaran tetap berisi uang yang dibayar saat checkout.
    $this->getJson('/api/owner/reports/breakdown?period=daily')
        ->assertOk()
        ->assertJsonPath('data.by_payment_method.0.total_final_amount', $paid);
})->with([
    'tagihan di bawah deposit' => [33000, 0, 33000],
    'tagihan di atas deposit'  => [80000, 30000, 50000],
]);

it('mengurangi diskon tier dari pendapatan bersih', function () {
    $arrival = arriveMember(makeMember(points: 500));
    $fish    = makeFish(pricePerKg: 100000);
    checkout($arrival, ['fish_items' => [fishLine($fish, 1)]])->assertCreated();

    actingAsOwner();
    $summary = reportSummary();

    expect((int) $summary['total_discount_tier'])->toBeGreaterThan(0)
        ->and((int) $summary['net_revenue'])->toBe(100000 - (int) $summary['total_discount_tier'])
        ->and((int) $summary['total_deposit_used'])->toBe(0);
});

it('tidak membuat pendapatan bersih minus saat voucher melebihi tagihan', function () {
    $member = makeMember();
    makeVoucher($member, amount: 100000);
    $withVoucher = arriveMember($member);
    addOrder($withVoucher, price: 30000);
    checkout($withVoucher)->assertCreated();

    $regular = arriveMember();
    addOrder($regular, price: 20000);
    checkout($regular)->assertCreated();

    actingAsOwner();
    $summary = reportSummary();

    expect((int) $summary['total_gross_revenue'])->toBe(50000)
        ->and((int) $summary['net_revenue'])->toBe(20000)
        ->and((int) $summary['total_deposit_used'])->toBe(0)
        ->and((int) reportTrendToday()['net_revenue'])->toBe(20000);
});

it('mengembalikan nol saat belum ada transaksi', function () {
    actingAsOwner();
    $summary = reportSummary();

    expect((int) $summary['net_revenue'])->toBe(0)
        ->and((int) $summary['total_deposit_used'])->toBe(0)
        ->and((int) reportTrendToday()['net_revenue'])->toBe(0);
});
