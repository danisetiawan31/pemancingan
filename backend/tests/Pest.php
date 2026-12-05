<?php

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

require_once __DIR__ . '/Support/helpers.php';

uses(TestCase::class, RefreshDatabase::class)->in('Feature');

// Test konkurensi butuh data yang benar-benar ter-commit agar terlihat proses lain.
uses(TestCase::class, DatabaseMigrations::class)->in('Concurrency');
