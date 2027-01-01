<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spt', function (Blueprint $table) {
            $table->id();
            $table->string('no_spt', 50)->unique();
            $table->integer('tahun');
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->restrictOnDelete();
            $table->string('kategori_dinas', 50);
            $table->string('tujuan_1', 255);
            $table->string('tujuan_2', 255)->nullable();
            $table->string('tujuan_dalam_daerah', 255)->nullable();
            $table->date('dari_tanggal');
            $table->date('sampai_tanggal');
            $table->integer('lama');
            $table->string('status_spt', 20)->default('panjar');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tahun');
            $table->index('dari_tanggal');
            $table->index('status_spt');
            $table->index('kegiatan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spt');
    }
};
