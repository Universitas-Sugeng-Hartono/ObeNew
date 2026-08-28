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
        Schema::create('statistik_cpl_cpmk', function (Blueprint $table) {
            $table->id();
            $table->string('id_cpmk');
            $table->string('id_cpl');
            $table->double('rata_rata_cpmk');
            $table->double('rata_rata_cpl');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statistik_cpl_cpmk');
    }
};
