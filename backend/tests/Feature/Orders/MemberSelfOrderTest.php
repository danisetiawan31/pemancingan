<?php

use App\Models\PendingOrder;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => setUpCashier());

it('menerima pesanan mandiri member yang sedang check-in dan menolaknya setelah check-out', function () {
    $member  = makeMember();
    $arrival = arriveMember($member);
    $menu    = makeMenu(15000);
    Sanctum::actingAs($member->user);
    $order = fn () => $this->postJson('/api/member/orders', ['items' => [['menu_id' => $menu->id, 'quantity' => 2]]]);

    $order()->assertCreated();
    $arrival->update(['status' => 'completed']);
    $order()->assertUnprocessable();

    expect(PendingOrder::count())->toBe(1)
        ->and(PendingOrder::sole()->order_source)->toBe('self');
});
