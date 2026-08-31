<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assesment', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('bobot');
        });

        // Tambah kolom rumus_na di tabel settings tidak perlu,
        // rumus disimpan dengan key dinamis di tabel settings yang sudah ada.
    }

    public function down(): void
    {
        Schema::table('assesment', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
