<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->index();
            $table->string('phone', 30)->unique();
            $table->text('address')->nullable();
            $table->string('type', 20)->default('umum'); // umum, member, korporat
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('service_categories');
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('unit', 20); // kg, pcs, pasang, m2
            $table->unsignedBigInteger('base_price')->default(0); // rupiah (integer)
            $table->decimal('minimum_quantity', 12, 3)->default(1);
            $table->decimal('quantity_step', 8, 3)->default(1);
            $table->unsignedInteger('estimated_hours')->default(48);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('branch_service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('service_id')->constrained('services');
            $table->unsignedBigInteger('price');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['branch_id', 'service_id', 'effective_from'], 'uq_branch_service_start');
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 80);
            $table->string('type', 20)->default('cash'); // cash, transfer, qris
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('branch_service_prices');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('customers');
    }
};
