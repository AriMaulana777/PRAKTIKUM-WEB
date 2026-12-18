<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pertemuan 4 — menyamakan tabel item_status_histories dengan modul 4:
// kolom status 30 karakter (sama dengan order_items.status) dan indeks idx_ish_item_date.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_status_histories', function (Blueprint $table) {
            $table->string('from_status', 30)->nullable()->change();
            $table->string('to_status', 30)->change();
            $table->index(['order_item_id', 'created_at'], 'idx_ish_item_date');
        });
    }

    public function down(): void
    {
        Schema::table('item_status_histories', function (Blueprint $table) {
            $table->dropIndex('idx_ish_item_date');
            $table->string('from_status', 20)->nullable()->change();
            $table->string('to_status', 20)->change();
        });
    }
};
