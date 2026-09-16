<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kurikulum_matkul')) {
            Schema::create('kurikulum_matkul', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_kurikulum');        // FK ke tabel kurikulum
                $table->string('id_prodi');                        // prodi pemilik
                $table->string('kode_mk');                         // kode MK unik dalam kurikulum ini
                $table->string('nama_mk');
                $table->integer('sks')->default(0);
                $table->integer('semester')->default(1);
                $table->string('jenis')->default('Wajib');
                $table->boolean('is_aktif')->default(true);
                $table->unsignedBigInteger('id_matkul')->nullable(); // referensi ke matkuls (SIAKAD)
                $table->timestamps();

                // Satu kurikulum tidak boleh punya kode MK & semester duplikat yang sama
                $table->unique(['id_kurikulum', 'kode_mk', 'semester'], 'unique_kurikulum_mk_sem');

                $table->foreign('id_kurikulum')->references('id')->on('kurikulum')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kurikulum_matkul');
    }
};
