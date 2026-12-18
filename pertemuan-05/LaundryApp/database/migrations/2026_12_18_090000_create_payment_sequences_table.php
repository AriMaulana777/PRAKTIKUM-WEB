<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('period', 8); // YYYYMMDD
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['branch_id', 'period']);
        });

        // Lanjutkan penomoran lama agar payment_number tidak bentrok.
        foreach (DB::table('number_sequences')->where('type', 'payment')->get() as $row) {
            DB::table('payment_sequences')->insert([
                'branch_id' => $row->branch_id,
                'period' => str_replace('-', '', substr($row->seq_date, 0, 10)),
                'last_number' => $row->last_number,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_sequences');
    }
};
