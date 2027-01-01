<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pejabat_ttd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $table->string('sebagai', 50);
            $table->date('dari_tanggal');
            $table->date('sampai_tanggal');
            $table->string('ket', 255)->nullable();
            $table->timestamps();

            $table->index(['sebagai', 'dari_tanggal', 'sampai_tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pejabat_ttd');
    }
};
