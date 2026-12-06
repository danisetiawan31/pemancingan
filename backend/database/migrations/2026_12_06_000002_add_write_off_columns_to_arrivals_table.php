<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Penghapusan tunggakan oleh owner. Pesanan kunjungannya tetap "unpaid". */
    public function up(): void
    {
        Schema::table('arrivals', function (Blueprint $table) {
            $table->timestamp('written_off_at')->nullable()->after('check_out_at');
            $table->foreignId('written_off_by')->nullable()->after('written_off_at')
                ->constrained('users')->nullOnDelete();
            $table->string('write_off_reason')->nullable()->after('written_off_by');
        });
    }

    public function down(): void
    {
        Schema::table('arrivals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('written_off_by');
            $table->dropColumn(['written_off_at', 'write_off_reason']);
        });
    }
};
