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
        if (Schema::hasTable('assesment') && !Schema::hasColumn('assesment', 'id_kurikulum')) {
            Schema::table('assesment', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kurikulum')->nullable()->after('program_id')->index();
            });
        }

        if (Schema::hasTable('bobot_assesment') && !Schema::hasColumn('bobot_assesment', 'id_kurikulum')) {
            Schema::table('bobot_assesment', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kurikulum')->nullable()->after('program_id')->index();
            });
        }

        if (Schema::hasTable('nilai_assesment') && !Schema::hasColumn('nilai_assesment', 'id_kurikulum')) {
            Schema::table('nilai_assesment', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kurikulum')->nullable()->after('program_id')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('assesment') && Schema::hasColumn('assesment', 'id_kurikulum')) {
            Schema::table('assesment', function (Blueprint $table) {
                $table->dropIndex(['id_kurikulum']);
                $table->dropColumn('id_kurikulum');
            });
        }

        if (Schema::hasTable('bobot_assesment') && Schema::hasColumn('bobot_assesment', 'id_kurikulum')) {
            Schema::table('bobot_assesment', function (Blueprint $table) {
                $table->dropIndex(['id_kurikulum']);
                $table->dropColumn('id_kurikulum');
            });
        }

        if (Schema::hasTable('nilai_assesment') && Schema::hasColumn('nilai_assesment', 'id_kurikulum')) {
            Schema::table('nilai_assesment', function (Blueprint $table) {
                $table->dropIndex(['id_kurikulum']);
                $table->dropColumn('id_kurikulum');
            });
        }
    }
};
