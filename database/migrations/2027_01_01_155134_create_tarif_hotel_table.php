<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_hotel', function (Blueprint $table) {
            $table->id();
            $table->string('provinsi', 100);
            $table->decimal('walkot_kdprd', 15, 2)->default(0);
            $table->decimal('eselon_2', 15, 2)->default(0);
            $table->decimal('eselon_3', 15, 2)->default(0);
            $table->decimal('eselon_4', 15, 2)->default(0);
            $table->decimal('gol_4', 15, 2)->default(0);
            $table->decimal('gol_3', 15, 2)->default(0);
            $table->decimal('gol_2_1', 15, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index('provinsi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_hotel');
    }
};
