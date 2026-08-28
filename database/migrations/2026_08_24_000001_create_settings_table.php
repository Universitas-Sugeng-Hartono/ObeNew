<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Insert default values
        DB::table('settings')->insert([
            ['key' => 'aktif_tahun_ajaran', 'value' => '2023/2024', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'aktif_semester', 'value' => 'Ganjil', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'status_pengisian_nilai', 'value' => 'Buka', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'rumus_nilai_akhir', 'value' => 'obe', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
