<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('cashier_id')->constrained('users');
            $table->dateTime('opened_at');
            $table->dateTime('closed_at')->nullable();
            $table->unsignedBigInteger('opening_cash')->default(0);
            $table->bigInteger('system_cash')->nullable();
            $table->bigInteger('physical_cash')->nullable();
            $table->bigInteger('difference')->nullable();
            $table->string('status', 20)->default('open'); // open, closed
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('payment_method_id')->constrained('payment_methods');
            $table->foreignId('cash_session_id')->nullable()->constrained('cash_sessions');
            $table->string('payment_number', 50)->unique();
            $table->unsignedBigInteger('amount');
            $table->dateTime('paid_at');
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('posted');
            $table->foreignId('received_by')->constrained('users');
            $table->string('idempotency_key', 100)->unique();
            $table->timestamps();

            $table->index(['branch_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('cash_sessions');
    }
};
