<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Pertemuan 6: index komposit untuk query laporan.
 | Orders   : WHERE branch_id = ? AND received_at BETWEEN ? AND ? AND status != 'cancelled'
 | Payments : WHERE branch_id = ? AND paid_at BETWEEN ? AND ? AND status = 'posted'
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['branch_id', 'received_at', 'status'], 'idx_orders_report');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['branch_id', 'paid_at', 'status'], 'idx_payments_report');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_report');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_payments_report');
        });
    }
};
