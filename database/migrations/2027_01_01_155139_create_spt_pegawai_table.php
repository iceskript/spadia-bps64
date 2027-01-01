<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spt_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spt_id')->constrained('spt')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->restrictOnDelete();
            $table->integer('nomor_urut');
            $table->string('golongan', 20);
            $table->string('jabatan', 255);
            $table->decimal('acuan_tiket_pesawat', 15, 2)->default(0);
            $table->decimal('acuan_uh', 15, 2)->default(0);
            $table->decimal('acuan_uh_tujuan_1', 15, 2)->default(0);
            $table->decimal('acuan_uh_tujuan_2', 15, 2)->default(0);
            $table->decimal('acuan_diklat', 15, 2)->default(0);
            $table->decimal('acuan_hotel_per_malam', 15, 2)->default(0);
            $table->decimal('acuan_transport_darat', 15, 2)->default(0);
            $table->decimal('acuan_transport_bandara', 15, 2)->default(0);
            $table->decimal('acuan_total', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index('spt_id');
            $table->index('pegawai_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spt_pegawai');
    }
};
