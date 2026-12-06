<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operational_configs', function (Blueprint $table) {
            $table->id();
            $table->string('closing_time', 5)->default('19:00');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_configs');
    }
};
