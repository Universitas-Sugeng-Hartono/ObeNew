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
        Schema::table('cpmk', function (Blueprint $table) {
            if (!Schema::hasColumn('cpmk', 'kode_cpmk')) {
                $table->string('kode_cpmk')->nullable()->after('id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cpmk', function (Blueprint $table) {
            if (Schema::hasColumn('cpmk', 'kode_cpmk')) {
                $table->dropColumn('kode_cpmk');
            }
        });
    }
};
