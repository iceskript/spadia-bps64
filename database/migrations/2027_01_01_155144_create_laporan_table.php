<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spt_id')->constrained('spt')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $table->text('konten');
            $table->string('template_id', 50)->nullable();
            $table->boolean('ai_generated')->default(false);
            $table->timestamps();

            $table->index(['spt_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
