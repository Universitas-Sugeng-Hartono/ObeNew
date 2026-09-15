<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel mk_cpl: Menyimpan bobot langsung Mata Kuliah → CPL
     * Sesuai Sheet "MK-CPL" pada file Excel Pembobotan OBE USH.
     *
     * Formula: SUM(bobot CPL per MK) = 1.00 (100%)
     * Digunakan oleh: Sheet "CPL Studi 100%" untuk normalisasi berbasis SKS.
     */
    public function up(): void
    {
        if (!Schema::hasTable('mk_cpl')) {
            Schema::create('mk_cpl', function (Blueprint $table) {
                $table->id();
                // FK ke tabel matakuliah
                $table->unsignedBigInteger('id_mk');
                // FK ke tabel cpl
                $table->unsignedBigInteger('id_cpl');
                // Bobot MK terhadap CPL ini (format desimal: 0.0000 – 1.0000)
                // Contoh: 0.2500 = 25%, sesuai format Excel
                $table->decimal('bobot', 8, 4)->default(0);
                // Kurikulum yang berlaku
                $table->unsignedBigInteger('id_kurikulum')->nullable();
                // Program studi
                $table->unsignedBigInteger('program_id')->nullable();
                // Konteks waktu
                $table->string('tahun_akademik', 10)->nullable();
                $table->string('semester', 10)->nullable();
                $table->timestamps();

                // Unique: 1 MK hanya punya 1 bobot per CPL per program+kurikulum
                $table->unique(
                    ['id_mk', 'id_cpl', 'program_id', 'id_kurikulum'],
                    'uk_mk_cpl_program_kurikulum'
                );

                // Index untuk query umum
                $table->index('id_mk');
                $table->index('id_cpl');
                $table->index('program_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mk_cpl');
    }
};
