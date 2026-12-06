<?php

// Helper data test flow kasir. Seluruh data fiktif.

use App\Models\Arrival;
use App\Models\FishStock;
use App\Models\FishType;
use App\Models\Member;
use App\Models\Menu;
use App\Models\PendingOrder;
use App\Models\RentalItem;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\MemberTierSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

/** Waktu dibekukan agar "hari ini" tidak bergantung pada jam test dijalankan. */
function setUpCashier(): User
{
    test()->travelTo('2026-03-10 10:00:00');
    test()->seed(MemberTierSeeder::class);
    Storage::fake('public');

    return actingAsEmployee();
}

function actingAsEmployee(): User
{
    $employee = User::factory()->employee()->create();
    Sanctum::actingAs($employee);

    return $employee;
}

function actingAsOwner(): User
{
    $owner = User::factory()->owner()->create();
    Sanctum::actingAs($owner);

    return $owner;
}

function makeMember(int $points = 0, array $userAttributes = []): Member
{
    $tierId = DB::table('member_tiers')
        ->where('min_points', '<=', $points)
        ->orderByDesc('min_points')
        ->value('id');

    return Member::create([
        'user_id'      => User::factory()->create($userAttributes)->id,
        'member_id'    => Member::generateMemberId(),
        'tier_id'      => $tierId,
        'total_points' => $points,
        'qr_code_hash' => Member::generateQRHash(),
        'approved_at'  => now(),
    ]);
}

function arriveMember(?Member $member = null, array $attributes = []): Arrival
{
    $member ??= makeMember();

    return Arrival::create(array_merge([
        'member_id'     => $member->id,
        'check_in_at'   => now(),
        'status'        => 'active',
        'checked_in_by' => User::factory()->employee()->create()->id,
    ], $attributes));
}

function arriveGuest(int $deposit = 50000, array $attributes = []): Arrival
{
    return Arrival::create(array_merge([
        'guest_name'     => 'Tamu Contoh',
        'deposit_amount' => $deposit,
        'check_in_at'    => now(),
        'status'         => 'active',
        'checked_in_by'  => User::factory()->employee()->create()->id,
    ], $attributes));
}

function makeFish(int $pricePerKg = 30000, float $stockKg = 100, float $thresholdKg = 0): FishType
{
    $fish = FishType::create([
        'name'         => 'Ikan ' . Str::random(8),
        'price_per_kg' => $pricePerKg,
        'is_active'    => true,
    ]);

    FishStock::create([
        'fish_type_id'       => $fish->id,
        'current_stock_kg'   => $stockKg,
        'alert_threshold_kg' => $thresholdKg,
    ]);

    return $fish;
}

function stockOf(FishType $fish): float
{
    return (float) FishStock::where('fish_type_id', $fish->id)->value('current_stock_kg');
}

function makeMenu(int $price = 15000, array $attributes = []): Menu
{
    return Menu::create(array_merge([
        'name'         => 'Menu ' . Str::random(8),
        'price'        => $price,
        'category'     => 'food',
        'availability' => 'available',
    ], $attributes));
}

function makeRental(int $price = 10000, array $attributes = []): RentalItem
{
    return RentalItem::create(array_merge([
        'name'           => 'Alat ' . Str::random(8),
        'price_per_unit' => $price,
        'unit_label'     => 'per unit',
        'is_active'      => true,
    ], $attributes));
}

function addOrder(Arrival $arrival, int $price = 15000, int $quantity = 1, string $status = 'done'): PendingOrder
{
    $menu = makeMenu($price);

    return PendingOrder::create([
        'arrival_id'          => $arrival->id,
        'item_type'           => 'menu',
        'item_id'             => $menu->id,
        'item_name_snapshot'  => $menu->name,
        'quantity'            => $quantity,
        'unit_price_snapshot' => $price,
        'subtotal'            => $price * $quantity,
        'payment_status'      => 'unpaid',
        'production_status'   => $status,
        'order_source'        => 'manual',
    ]);
}

function makeVoucher(Member $member, int $amount, int $month = 1, int $rank = 1): Voucher
{
    return Voucher::create([
        'member_id'    => $member->id,
        'amount'       => $amount,
        'source'       => 'leaderboard',
        'rank'         => $rank,
        'period_year'  => 2026,
        'period_month' => $month,
        'status'       => 'unused',
        'issued_at'    => now()->setDate(2026, $month, 1),
    ]);
}

/**
 * Menutup transaksi database yang ditinggalkan aplikasi agar tidak merusak test
 * berikutnya. Mengembalikan jumlah level yang tertinggal.
 */
function closeLeakedTransactions(int $expectedLevel): int
{
    $leaked = 0;

    while (DB::transactionLevel() > $expectedLevel) {
        DB::rollBack();
        $leaked++;
    }

    return $leaked;
}

function fishLine(FishType $fish, float $kg): array
{
    return ['item_id' => $fish->id, 'quantity' => $kg];
}

function penaltyLine(string $name = 'Pelampung Rusak', int $price = 5000, int $quantity = 1): array
{
    return ['name' => $name, 'quantity' => $quantity, 'unit_price' => $price];
}

function checkout(Arrival $arrival, array $payload = []): TestResponse
{
    return test()->postJson('/api/employee/checkout', array_merge([
        'arrival_id'     => $arrival->id,
        'payment_method' => 'cash',
    ], $payload));
}
