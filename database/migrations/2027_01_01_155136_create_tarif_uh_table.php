<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_uh', function (Blueprint $table) {
            $table->id();
            $table->string('golongan', 20)->unique();
            $table->decimal('dalam_daerah', 15, 2)->default(0);
            $table->decimal('luar_daerah', 15, 2)->default(0);
            $table->decimal('tujuan_1', 15, 2)->default(0);
            $table->decimal('tujuan_2', 15, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_uh');
    }
};
