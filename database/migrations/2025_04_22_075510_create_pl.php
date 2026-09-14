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
        Schema::create('pl', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pl')->nullable();
            $table->unsignedBigInteger('id_kurikulum')->nullable();
            $table->text('deskripsi_pl')->nullable();
            $table->text('capaian_pl')->nullable();
            $table->string('jenis_pl')->nullable();
            $table->unsignedBigInteger('program_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pl');
    }
};
