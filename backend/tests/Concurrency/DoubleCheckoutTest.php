<?php

use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\MemberTierSeeder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

// Koneksi "pesaing" berperan sebagai checkout pertama yang sedang berjalan.
it('menolak checkout yang berjalan bersamaan pada kedatangan yang sama', function () {
    $this->seed(MemberTierSeeder::class);
    $arrival = arriveMember();
    addOrder($arrival);
    $token = User::factory()->employee()->create()->createToken('test')->plainTextToken;

    config(['database.connections.rival' => config('database.connections.mysql')]);
    $rival = DB::connection('rival');
    $rival->beginTransaction();
    $rival->table('arrivals')->where('id', $arrival->id)->lockForUpdate()->first();

    $worker = new Process(
        [PHP_BINARY, __DIR__ . '/checkout_worker.php', (string) $arrival->id],
        base_path(),
        ['CHECKOUT_TOKEN' => $token],
        timeout: 60,
    );

    try {
        $worker->start();

        // Tunggu sampai worker tertahan oleh kunci milik pesaing.
        $deadline = microtime(true) + 30;
        while ($worker->isRunning() && microtime(true) < $deadline) {
            if (DB::selectOne('select count(*) as total from performance_schema.data_lock_waits')->total > 0) {
                break;
            }
            usleep(100_000);
        }

        $rival->table('arrivals')->where('id', $arrival->id)->update(['status' => 'completed']);
        $rival->commit();

        $worker->wait();
    } finally {
        if ($rival->transactionLevel() > 0) {
            $rival->rollBack();
        }
        $worker->stop(0);
    }

    expect($worker->getOutput())->toBe('422')
        ->and(Transaction::count())->toBe(0);
})->group('mysql');
