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
        Schema::create('bobot_assesment', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_assesment');
            $table->unsignedBigInteger('id_sub_cpmk');
            $table->decimal('bobot', 5, 2)->default(0);
            $table->string('tahun_akademik', 20)->nullable();
            $table->string('semester', 10)->nullable();
            $table->unsignedBigInteger('program_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bobot_assesment');
    }
};
