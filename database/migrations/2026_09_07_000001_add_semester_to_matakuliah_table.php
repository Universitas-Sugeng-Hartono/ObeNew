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
        if (!Schema::hasColumn('matakuliah', 'semester')) {
            Schema::table('matakuliah', function (Blueprint $table) {
                $table->string('semester')->nullable()->after('sks');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('matakuliah', 'semester')) {
            Schema::table('matakuliah', function (Blueprint $table) {
                $table->dropColumn('semester');
            });
        }
    }
};
