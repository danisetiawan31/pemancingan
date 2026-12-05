<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * pending_orders.item_id berisi ID menu ATAU ID alat rental (dibedakan oleh
     * item_type), sehingga tidak boleh ber-foreign key hanya ke tabel menus.
     */
    public function up(): void
    {
        Schema::table('pending_orders', function (Blueprint $table) {
            $table->dropForeign(['item_id']);
        });
    }

    public function down(): void
    {
        // Akan gagal bila sudah ada pesanan rental yang ID-nya tidak ada di menus.
        Schema::table('pending_orders', function (Blueprint $table) {
            $table->foreign('item_id')->references('id')->on('menus')->onDelete('set null');
        });
    }
};
