<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_lain', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->string('golongan', 20);
            $table->decimal('tarif', 15, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index(['jenis', 'golongan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_lain');
    }
};
