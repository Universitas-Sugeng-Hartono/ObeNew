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
        Schema::create('sub_cpmk', function (Blueprint $table) {
            $table->id();
            $table->string('kode_sub_cpmk')->nullable();
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('id_cpmk');
            $table->unsignedBigInteger('id_matkul')->nullable();
            $table->string('tahun_akademik', 20)->nullable();
            $table->string('semester', 10)->nullable();
            $table->unsignedBigInteger('program_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_cpmk');
    }
};
