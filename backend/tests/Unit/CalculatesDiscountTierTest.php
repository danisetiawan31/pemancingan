<?php

use App\Traits\CalculatesDiscountTier;

function splitDiscount(array $items, float $discount): array
{
    $calculator = new class {
        use CalculatesDiscountTier;
    };

    return $calculator->calculateDiscountTierItems($items, $discount);
}

it('membagi diskon ke item ikan sesuai proporsi subtotal', function () {
    $result = splitDiscount([
        ['item_type' => 'fish', 'subtotal' => 75000],
        ['item_type' => 'fish', 'subtotal' => 25000],
    ], 1000);

    expect(array_column($result, 'discount_tier_item'))->toBe([750.0, 250.0]);
});

it('memberikan sisa pembulatan ke item ikan terakhir sehingga totalnya tetap', function () {
    $result = splitDiscount([
        ['item_type' => 'fish', 'subtotal' => 10000],
        ['item_type' => 'fish', 'subtotal' => 10000],
        ['item_type' => 'fish', 'subtotal' => 10000],
    ], 100);

    $shares = array_column($result, 'discount_tier_item');

    expect($shares)->toBe([33.33, 33.33, 33.34])
        ->and(round(array_sum($shares), 2))->toBe(100.0);
});

it('tidak memberi diskon pada item selain ikan', function () {
    $result = splitDiscount([
        ['item_type' => 'menu', 'subtotal' => 30000],
        ['item_type' => 'fish', 'subtotal' => 50000],
        ['item_type' => 'penalty', 'subtotal' => 5000],
    ], 500);

    $byType = array_column($result, 'discount_tier_item', 'item_type');

    expect((float) $byType['fish'])->toBe(500.0)
        ->and($byType['menu'])->toBe(0)
        ->and($byType['penalty'])->toBe(0);
});
