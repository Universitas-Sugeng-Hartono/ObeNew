<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('skala_nilai', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_siakad')->nullable();
            $table->string('nilai_huruf');
            $table->decimal('batas_bawah', 5, 2);
            $table->decimal('batas_atas', 5, 2);
            $table->decimal('nilai_angka', 4, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skala_nilai');
    }
};
