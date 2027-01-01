<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggaran', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun');
            $table->string('version_type', 20);
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->restrictOnDelete();
            $table->string('kode_pok', 50);
            $table->decimal('pagu', 15, 2)->default(0);
            $table->decimal('realisasi', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['tahun', 'version_type']);
            $table->index('kegiatan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggaran');
    }
};
