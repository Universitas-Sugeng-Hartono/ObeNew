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
        Schema::table('sub_cpmk', function (Blueprint $table) {
            if (!Schema::hasColumn('sub_cpmk', 'id_matkul')) {
                $table->unsignedBigInteger('id_matkul')->nullable()->after('id_cpmk');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sub_cpmk', function (Blueprint $table) {
            if (Schema::hasColumn('sub_cpmk', 'id_matkul')) {
                $table->dropColumn('id_matkul');
            }
        });
    }
};
