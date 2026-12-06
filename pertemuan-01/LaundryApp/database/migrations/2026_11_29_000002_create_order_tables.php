<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penomoran aman dari race condition (dikunci dengan lockForUpdate).
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->foreignId('branch_id')->constrained('branches');
            $table->date('seq_date');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['type', 'branch_id', 'seq_date'], 'uq_number_sequence');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('order_number', 50)->unique();
            $table->dateTime('received_at');
            $table->dateTime('estimated_completion_at')->nullable();
            $table->string('status', 20)->default('received');
            $table->string('payment_status', 20)->default('unpaid');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('additional_fee')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->unsignedInteger('print_count')->default(0);
            $table->timestamps();

            $table->index(['branch_id', 'received_at']);
            $table->index(['branch_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('service_id')->constrained('services');
            $table->string('service_name_snapshot', 150);
            $table->string('unit_snapshot', 20);
            $table->decimal('quantity', 12, 3);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('additional_fee')->default(0);
            $table->unsignedBigInteger('subtotal');
            $table->string('status', 20)->default('received');
            $table->string('item_notes', 255)->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('item_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->constrained('users');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('number_sequences');
    }
};
