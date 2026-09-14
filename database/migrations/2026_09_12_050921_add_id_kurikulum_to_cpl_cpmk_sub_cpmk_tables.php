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
        Schema::table('cpl', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kurikulum')->nullable()->after('id_pl');
        });

        Schema::table('cpmk', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kurikulum')->nullable()->after('id_cpmk');
        });

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kurikulum')->nullable()->after('id_cpmk');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cpl', function (Blueprint $table) {
            $table->dropColumn('id_kurikulum');
        });

        Schema::table('cpmk', function (Blueprint $table) {
            $table->dropColumn('id_kurikulum');
        });

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->dropColumn('id_kurikulum');
        });
    }
};
