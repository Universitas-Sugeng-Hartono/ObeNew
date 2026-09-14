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
        if (Schema::hasTable('matakuliah') && !Schema::hasColumn('matakuliah', 'is_locked')) {
            Schema::table('matakuliah', function (Blueprint $table) {
                $table->boolean('is_locked')->default(false)->after('id_kurikulum');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('matakuliah') && Schema::hasColumn('matakuliah', 'is_locked')) {
            Schema::table('matakuliah', function (Blueprint $table) {
                $table->dropColumn('is_locked');
            });
        }
    }
};
