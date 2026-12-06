<?php

namespace Database\Seeders;

use App\Models\OperationalConfig;
use Illuminate\Database\Seeder;

class OperationalConfigSeeder extends Seeder
{
    /**
     * Run the database seeds. Jam tutup yang sudah diatur owner tidak ditimpa.
     */
    public function run(): void
    {
        OperationalConfig::current();
    }
}
