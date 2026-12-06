<?php

// Tunggakan = kunjungan hari sebelumnya yang masih aktif dan punya pesanan belum dibayar.

use App\Models\Arrival;
use App\Models\PendingOrder;
use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => setUpCashier());

const COVERED_BY_DEPOSIT = 'Tagihan tamu ini tertutup deposit. Proses lewat halaman Pembayaran agar tercatat sebagai transaksi.';
const OWNER_ONLY_CANCEL  = 'Pesanan kunjungan hari sebelumnya hanya bisa dibatalkan oleh owner.';

/** Member yang datang kemarin dan belum membayar. */
function owingMember(int $bill = 20000, array $attributes = []): Arrival
{
    $arrival = arriveMember(attributes: array_merge(['check_in_at' => '2026-03-09 15:00:00'], $attributes));
    addOrder($arrival, price: $bill);

    return $arrival;
}

/** Tamu yang datang kemarin dan belum membayar. */
function owingGuest(int $bill = 60000, int $deposit = 50000): Arrival
{
    $arrival = arriveGuest(deposit: $deposit, attributes: ['check_in_at' => '2026-03-09 14:00:00']);
    addOrder($arrival, price: $bill);

    return $arrival;
}

function debts(): array
{
    return test()->getJson('/api/owner/debts')->assertOk()->json('data');
}

function writeOff(Arrival $arrival, mixed $reason = 'Pulang tanpa membayar')
{
    return test()->postJson("/api/owner/debts/{$arrival->id}/write-off", ['reason' => $reason]);
}

function ownerCancel(PendingOrder $order, mixed $reason = 'Salah input')
{
    return test()->postJson("/api/owner/debts/orders/{$order->id}/cancel", ['reason' => $reason]);
}

function employeeSetStatus(PendingOrder $order, string $status, ?string $reason = null)
{
    return test()->patchJson("/api/employee/pending-orders/{$order->id}/status", [
        'status'              => $status,
        'cancellation_reason' => $reason,
    ]);
}

// ── Daftar tunggakan owner ──────────────────────────────────────

it('menampilkan kunjungan hari sebelumnya yang belum dibayar beserta rinciannya', function () {
    $member = owingMember(bill: 20000);
    addOrder($member, price: 5000, quantity: 2);
    addOrder($member, price: 99000, status: 'cancelled');
    $guest = owingGuest(bill: 60000, deposit: 50000);

    // Bukan tunggakan: hari ini, tanpa pesanan, semua pesanan batal, sudah selesai.
    addOrder(arriveMember());
    arriveMember(attributes: ['check_in_at' => '2026-03-09 10:00:00']);
    addOrder(arriveGuest(attributes: ['check_in_at' => '2026-03-09 10:00:00']), status: 'cancelled');
    $paid = owingGuest();
    checkout($paid)->assertCreated();

    actingAsOwner();
    $data = debts();
    $rows = collect($data['outstanding'])->keyBy('arrival_id');

    expect($rows->keys()->sort()->values()->all())->toBe([$member->id, $guest->id])
        ->and($data['written_off'])->toBe([])
        ->and($rows[$member->id])->toMatchArray([
            'customer_name'  => $member->member->user->name,
            'is_guest'       => false,
            'member_code'    => $member->member->member_id,
            'total'          => 30000,
            'deposit_held'   => 0,
            'remaining'      => 30000,
            'can_write_off'  => true,
        ])
        ->and($rows[$member->id]['orders'])->toHaveCount(2)
        ->and($rows[$guest->id])->toMatchArray([
            'is_guest'       => true,
            'member_code'    => null,
            'total'          => 60000,
            'deposit_amount' => 50000,
            'deposit_held'   => 50000,
            'remaining'      => 10000,
            'can_write_off'  => true,
        ])
        ->and($data['summary'])->toMatchArray([
            'outstanding_count'  => 2,
            'outstanding_total'  => 40000,
            'written_off_count'  => 0,
            'written_off_total'  => 0,
            'deposit_held_total' => 0,
        ]);
});

it('menandai tagihan tamu yang tertutup deposit tidak bisa dihapus', function (int $bill) {
    $guest = owingGuest(bill: $bill, deposit: 50000);

    actingAsOwner();

    expect(debts()['outstanding'][0])->toMatchArray([
        'total'         => $bill,
        'deposit_held'  => $bill,
        'remaining'     => 0,
        'can_write_off' => false,
    ]);

    writeOff($guest)->assertUnprocessable()->assertJsonPath('message', COVERED_BY_DEPOSIT);

    expect($guest->refresh()->status)->toBe('active')
        ->and($guest->written_off_at)->toBeNull();
})->with(['di bawah deposit' => 30000, 'sama dengan deposit' => 50000]);

// ── Hapus tunggakan ─────────────────────────────────────────────

it('menghapus tunggakan tanpa membuat transaksi', function () {
    $arrival = owingMember(bill: 20000);
    $owner   = actingAsOwner();

    writeOff($arrival, 'Tidak bisa dihubungi')->assertOk();

    $arrival->refresh();
    expect($arrival->status)->toBe('completed')
        ->and($arrival->check_out_at->format('Y-m-d H:i:s'))->toBe('2026-03-09 19:00:00')
        ->and($arrival->written_off_at->format('Y-m-d H:i:s'))->toBe('2026-03-10 10:00:00')
        ->and($arrival->written_off_by)->toBe($owner->id)
        ->and($arrival->write_off_reason)->toBe('Tidak bisa dihubungi')
        ->and($arrival->pendingOrders()->sole()->payment_status)->toBe('unpaid')
        ->and($arrival->pendingOrders()->sole()->production_status)->toBe('done')
        ->and(Transaction::count())->toBe(0);

    $data = debts();
    expect($data['outstanding'])->toBe([])
        ->and($data['written_off'][0])->toMatchArray([
            'arrival_id'          => $arrival->id,
            'total'               => 20000,
            'remaining'           => 20000,
            'can_write_off'       => false,
            'written_off_by_name' => $owner->name,
            'write_off_reason'    => 'Tidak bisa dihubungi',
        ])
        ->and($data['summary'])->toMatchArray([
            'outstanding_count' => 0,
            'written_off_count' => 1,
            'written_off_total' => 20000,
        ]);

    // Tidak masuk laporan keuangan.
    $this->getJson('/api/owner/reports/summary?period=monthly')
        ->assertJsonPath('data.total_transactions', 0)
        ->assertJsonPath('data.net_revenue', 0);
});

it('menahan deposit tamu kabur dan hanya menghitung sisanya sebagai hilang', function () {
    $guest = owingGuest(bill: 60000, deposit: 50000);
    actingAsOwner();

    writeOff($guest)->assertOk();

    $data = debts();
    expect($data['written_off'][0])->toMatchArray(['total' => 60000, 'deposit_held' => 50000, 'remaining' => 10000])
        ->and($data['summary'])->toMatchArray(['written_off_total' => 10000, 'deposit_held_total' => 50000]);
});

it('mewajibkan alasan penghapusan', function (mixed $reason) {
    $arrival = owingMember();
    actingAsOwner();

    writeOff($arrival, $reason)->assertUnprocessable()->assertJsonValidationErrorFor('reason');

    expect($arrival->refresh()->status)->toBe('active');
})->with(['tidak diisi' => null, 'kosong' => '', 'spasi saja' => '   ', 'terlalu panjang' => str_repeat('a', 256)]);

it('menolak menghapus kunjungan yang bukan tunggakan', function (Closure $make) {
    $arrival = $make();
    $before  = $arrival->refresh()->only(['status', 'check_out_at', 'written_off_at']);
    actingAsOwner();

    writeOff($arrival)->assertUnprocessable();

    expect($arrival->refresh()->only(['status', 'check_out_at', 'written_off_at']))->toEqual($before);
})->with([
    'kunjungan hari ini' => [fn () => tap(arriveMember(), fn ($a) => addOrder($a))],
    'sudah selesai'      => [fn () => arriveMember(attributes: ['check_in_at' => '2026-03-09 10:00:00', 'status' => 'completed'])],
    'tanpa pesanan'      => [fn () => arriveMember(attributes: ['check_in_at' => '2026-03-09 10:00:00'])],
]);

it('tidak bisa menghapus tunggakan yang sama dua kali', function () {
    $arrival = owingMember();
    actingAsOwner();

    writeOff($arrival, 'Alasan pertama')->assertOk();
    writeOff($arrival, 'Alasan kedua')->assertUnprocessable();

    expect($arrival->refresh()->write_off_reason)->toBe('Alasan pertama');
});

it('menjawab 404 untuk kunjungan atau pesanan yang tidak ada', function () {
    actingAsOwner();

    $this->postJson('/api/owner/debts/999999/write-off', ['reason' => 'x'])->assertNotFound();
    $this->postJson('/api/owner/debts/orders/999999/cancel', ['reason' => 'x'])->assertNotFound();
});

it('hanya mengizinkan owner mengelola tunggakan', function (string $role) {
    $arrival = owingMember();
    Sanctum::actingAs(User::factory()->create(['role' => $role]));

    $this->getJson('/api/owner/debts')->assertForbidden();
    writeOff($arrival)->assertForbidden();
    ownerCancel($arrival->pendingOrders()->sole())->assertForbidden();

    expect($arrival->refresh()->status)->toBe('active');
})->with(['employee', 'member']);

it('mengizinkan member check-in lagi setelah tunggakannya dihapus', function () {
    $arrival = owingMember();
    $checkIn = fn () => $this->postJson('/api/employee/check-in', ['type' => 'member', 'member_id' => $arrival->member_id]);
    $checkIn()->assertUnprocessable();

    actingAsOwner();
    writeOff($arrival)->assertOk();

    actingAsEmployee();
    $checkIn()->assertCreated();
});

it('tidak bisa dibayar atau diubah lagi setelah dihapus', function () {
    $arrival = owingMember(bill: 20000);
    $order   = $arrival->pendingOrders()->sole();
    actingAsOwner();
    writeOff($arrival)->assertOk();
    ownerCancel($order)->assertUnprocessable();

    actingAsEmployee();
    checkout($arrival)->assertUnprocessable();
    employeeSetStatus($order, 'cancelled', 'Salah pesan')->assertUnprocessable();
    employeeSetStatus($order, 'pending')->assertUnprocessable();

    expect($order->refresh()->production_status)->toBe('done')
        ->and(Transaction::count())->toBe(0);
});

// ── Batalkan pesanan hari sebelumnya ────────────────────────────

it('mengizinkan owner membatalkan pesanan hari sebelumnya', function () {
    $arrival = owingMember(bill: 20000);
    $second  = addOrder($arrival, price: 7000);
    $first   = $arrival->pendingOrders()->orderBy('id')->first();
    actingAsOwner();

    ownerCancel($first, 'Tidak jadi diantar')->assertOk();

    expect($first->refresh()->production_status)->toBe('cancelled')
        ->and($first->cancellation_reason)->toBe('Tidak jadi diantar')
        ->and(debts()['outstanding'][0]['total'])->toBe(7000);

    ownerCancel($second)->assertOk();

    // Tanpa tagihan bukan lagi tunggakan; pegawai menutupnya lewat check-out manual.
    expect(debts()['outstanding'])->toBe([])
        ->and($arrival->refresh()->status)->toBe('active');

    actingAsEmployee();
    $this->postJson("/api/employee/check-out/{$arrival->id}", ['notes' => 'Pesanan dibatalkan owner'])->assertOk();
});

it('mewajibkan alasan pembatalan dari owner', function () {
    $order = owingMember()->pendingOrders()->sole();
    actingAsOwner();

    ownerCancel($order, '')->assertUnprocessable()->assertJsonValidationErrorFor('reason');

    expect($order->refresh()->production_status)->toBe('done');
});

it('membatasi pembatalan owner pada tagihan hari sebelumnya', function (Closure $make) {
    $order  = $make();
    $before = $order->refresh()->only(['production_status', 'cancellation_reason']);
    actingAsOwner();

    ownerCancel($order)->assertUnprocessable();

    expect($order->refresh()->only(['production_status', 'cancellation_reason']))->toBe($before);
})->with([
    'pesanan hari ini'  => [fn () => addOrder(arriveMember())],
    'sudah dibayar'     => [function () {
        $arrival = owingMember();
        checkout($arrival)->assertCreated();

        return $arrival->pendingOrders()->sole();
    }],
    'sudah dibatalkan' => [fn () => addOrder(owingMember(), status: 'cancelled')],
]);

// ── Batasan pegawai ─────────────────────────────────────────────

it('menolak pegawai membatalkan pesanan hari sebelumnya', function () {
    $order = owingMember()->pendingOrders()->sole();

    employeeSetStatus($order, 'cancelled', 'Salah pesan')
        ->assertUnprocessable()
        ->assertJsonPath('message', OWNER_ONLY_CANCEL);

    expect($order->refresh()->production_status)->toBe('done');
});

it('tetap mengizinkan pegawai memajukan status pesanan hari sebelumnya', function () {
    $order = addOrder(owingMember(), status: 'pending');

    employeeSetStatus($order, 'done')->assertOk();
});

it('menolak pegawai mengaktifkan lagi pesanan lama yang sudah dibatalkan', function () {
    $order = addOrder(owingMember(), status: 'cancelled');

    employeeSetStatus($order, 'pending')->assertUnprocessable();

    expect($order->refresh()->production_status)->toBe('cancelled');
});

it('tetap mengizinkan pegawai membatalkan pesanan hari ini', function () {
    $order = addOrder(arriveMember(), status: 'pending');

    employeeSetStatus($order, 'cancelled', 'Salah pesan')->assertOk();
});

it('tetap mengizinkan pegawai menerima pembayaran tunggakan', function () {
    $arrival = owingMember(bill: 20000);

    checkout($arrival)->assertCreated();

    actingAsOwner();
    expect(debts()['outstanding'])->toBe([])
        ->and(debts()['written_off'])->toBe([]);
});

it('memberi tahu layar pegawai bahwa pesanan berasal dari hari sebelumnya', function () {
    $old   = owingMember();
    $today = arriveMember();
    addOrder($today);

    $flags = collect($this->getJson('/api/employee/pending-orders')->assertOk()->json('data.orders'))
        ->pluck('is_overdue', 'arrival_id')->all();

    expect($flags)->toEqual([$old->id => true, $today->id => false]);

    $this->getJson("/api/employee/pending-orders/{$old->id}")->assertJsonPath('data.is_overdue', true);
    $this->getJson("/api/employee/pending-orders/{$today->id}")->assertJsonPath('data.is_overdue', false);
});

// ── Dashboard member ────────────────────────────────────────────

it('menampilkan tunggakan milik member sendiri', function () {
    $member = makeMember();
    $old    = arriveMember($member, ['check_in_at' => '2026-03-09 15:00:00']);
    addOrder($old, price: 10000, quantity: 2);
    addOrder($old, price: 99000, status: 'cancelled');
    addOrder(arriveMember($member), price: 5000);
    owingMember(bill: 70000);

    Sanctum::actingAs($member->user);

    $data = $this->getJson('/api/member/debts')->assertOk()->json('data');

    expect($data['total'])->toBe(20000)
        ->and($data['visits'])->toHaveCount(1)
        ->and($data['visits'][0]['arrival_id'])->toBe($old->id)
        ->and($data['visits'][0]['total'])->toBe(20000)
        ->and($data['visits'][0]['orders'])->toHaveCount(1);
});

it('tidak menampilkan tunggakan yang sudah dihapus kepada member', function () {
    $arrival = owingMember();
    actingAsOwner();
    writeOff($arrival)->assertOk();

    Sanctum::actingAs($arrival->member->user);

    $this->getJson('/api/member/debts')
        ->assertOk()
        ->assertJsonPath('data.total', 0)
        ->assertJsonCount(0, 'data.visits');
});

it('hanya membuka tunggakan member untuk role member', function () {
    $this->getJson('/api/member/debts')->assertForbidden();
});

// ── Peringatan saat registrasi ──────────────────────────────────

it('memberi tahu pegawai bahwa member pernah pulang tanpa membayar', function () {
    $arrival = owingMember(bill: 20000);
    $member  = $arrival->member;
    $clean   = makeMember();
    $search  = fn ($m) => $this->getJson("/api/employee/search-member?query={$m->member_id}")
        ->assertOk()->json('data.members.0.write_off_history');
    $scan    = fn ($m) => $this->postJson('/api/employee/resolve-qr', ['qr_hash' => $m->qr_code_hash, 'member_id' => $m->member_id])
        ->assertOk()->json('data.write_off_history');

    // Tunggakan yang masih bisa dibayar bukan riwayat penghapusan.
    expect($search($member))->toBeNull()->and($scan($member))->toBeNull();

    actingAsOwner();
    writeOff($arrival)->assertOk();
    actingAsEmployee();

    $expected = ['count' => 1, 'total' => 20000, 'last_visit_date' => '2026-03-09'];

    expect($search($member))->toBe($expected)
        ->and($scan($member))->toBe($expected)
        ->and($search($clean))->toBeNull()
        ->and($scan($clean))->toBeNull();

    // Hanya peringatan: registrasi tetap bisa.
    $this->postJson('/api/employee/check-in', ['type' => 'member', 'member_id' => $member->id])->assertCreated();
});
