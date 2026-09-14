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
        if (Schema::hasTable('cpmk_cpl') && !Schema::hasColumn('cpmk_cpl', 'id_kurikulum')) {
            Schema::table('cpmk_cpl', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kurikulum')->nullable()->after('program_id');
            });
        }

        if (Schema::hasTable('cpl_pl') && !Schema::hasColumn('cpl_pl', 'id_kurikulum')) {
            Schema::table('cpl_pl', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kurikulum')->nullable()->after('program_id');
            });
        }

        if (Schema::hasTable('mk_cpmk') && !Schema::hasColumn('mk_cpmk', 'id_kurikulum')) {
            Schema::table('mk_cpmk', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kurikulum')->nullable()->after('program_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cpmk_cpl') && Schema::hasColumn('cpmk_cpl', 'id_kurikulum')) {
            Schema::table('cpmk_cpl', function (Blueprint $table) {
                $table->dropColumn('id_kurikulum');
            });
        }

        if (Schema::hasTable('cpl_pl') && Schema::hasColumn('cpl_pl', 'id_kurikulum')) {
            Schema::table('cpl_pl', function (Blueprint $table) {
                $table->dropColumn('id_kurikulum');
            });
        }

        if (Schema::hasTable('mk_cpmk') && Schema::hasColumn('mk_cpmk', 'id_kurikulum')) {
            Schema::table('mk_cpmk', function (Blueprint $table) {
                $table->dropColumn('id_kurikulum');
            });
        }
    }
};
