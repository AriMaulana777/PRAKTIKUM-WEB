<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kolom tambahan untuk fitur Pertemuan 5 (total dibayar) dan Pertemuan 7 (pembatalan).
// Tidak ada pada tabel orders modul 3, sehingga dipisah agar tabel modul 3 tetap persis.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('paid_amount')->default(0)->after('total_amount');
            $table->dateTime('cancelled_at')->nullable()->after('picked_up_at');
            $table->text('cancel_reason')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['paid_amount', 'cancelled_at', 'cancel_reason']);
        });
    }
};
