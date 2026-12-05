<?php

// Menjalankan satu request checkout di proses terpisah untuk DoubleCheckoutTest.
// Argumen: <arrival_id>. Token dibaca dari env CHECKOUT_TOKEN.

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

if (!$app->environment('testing') || config('database.connections.' . config('database.default') . '.database') !== 'testing') {
    fwrite(STDERR, 'Worker hanya boleh berjalan pada database testing.');
    exit(1);
}

$request = Request::create('/api/employee/checkout', 'POST', [
    'arrival_id'     => (int) $argv[1],
    'payment_method' => 'cash',
], server: [
    'HTTP_ACCEPT'        => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer ' . getenv('CHECKOUT_TOKEN'),
]);

echo $app->make(HttpKernel::class)->handle($request)->getStatusCode();
