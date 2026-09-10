<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `pl` MODIFY `deskripsi_pl` TEXT NULL");
        DB::statement("ALTER TABLE `pl` MODIFY `capaian_pl` TEXT NULL");
        DB::statement("ALTER TABLE `cpl` MODIFY `deskripsi_cpl` TEXT NULL");
        DB::statement("ALTER TABLE `cpmk` MODIFY `deskripsi` TEXT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `pl` MODIFY `deskripsi_pl` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `pl` MODIFY `capaian_pl` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `cpl` MODIFY `deskripsi_cpl` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `cpmk` MODIFY `deskripsi` VARCHAR(255) NULL");
    }
};
