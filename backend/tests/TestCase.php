<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase / DatabaseMigrations menghapus isi database, jadi nama
     * database diperiksa sebelum trait tersebut dijalankan.
     */
    protected function setUpTraits()
    {
        $this->guardTestDatabase();

        return parent::setUpTraits();
    }

    private function guardTestDatabase(): void
    {
        $connection = config('database.default');
        $database   = config("database.connections.{$connection}.database");
        $url        = config("database.connections.{$connection}.url");

        if (!$this->app->environment('testing') || !empty($url) || !in_array($database, [':memory:', 'testing'], true)) {
            throw new RuntimeException(
                "Test dihentikan: database '{$database}' (koneksi {$connection}) bukan database test. "
                . 'Jalankan "php artisan config:clear" dan periksa phpunit.xml.'
            );
        }
    }
}
