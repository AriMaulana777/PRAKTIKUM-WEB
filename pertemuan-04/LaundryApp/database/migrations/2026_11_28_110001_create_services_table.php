<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('service_categories')
                ->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('unit', 20); // kg, pcs, pasang, m2
            $table->unsignedBigInteger('base_price')->default(0); // rupiah integer
            $table->decimal('minimum_quantity', 12, 3)->default(0);
            $table->decimal('quantity_step', 12, 3)->default(1);
            $table->unsignedSmallInteger('estimated_hours')->default(48);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
