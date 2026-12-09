<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price');
            $table->dateTime('effective_from');
            $table->dateTime('effective_until')->nullable();
            $table->timestamps();

            $table->index(
                ['branch_id', 'service_id', 'effective_from'],
                'idx_bsp_branch_service_effective'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_service_prices');
    }
};
