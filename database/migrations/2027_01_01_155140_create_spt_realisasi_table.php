<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spt_realisasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spt_pegawai_id')->unique()->constrained('spt_pegawai')->cascadeOnDelete();
            $table->decimal('real_tiket_pesawat', 15, 2)->default(0);
            $table->decimal('real_uh', 15, 2)->default(0);
            $table->decimal('real_uh_tujuan_1', 15, 2)->default(0);
            $table->decimal('real_uh_tujuan_2', 15, 2)->default(0);
            $table->decimal('real_diklat', 15, 2)->default(0);
            $table->decimal('real_hotel_per_malam', 15, 2)->default(0);
            $table->decimal('real_transport_darat', 15, 2)->default(0);
            $table->decimal('real_transport_bandara', 15, 2)->default(0);
            $table->decimal('real_total', 15, 2)->default(0);
            $table->decimal('selisih_total', 15, 2)->default(0);
            $table->text('alasan_melebihi_standar')->nullable();
            $table->string('status_verifikasi', 20)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();

            $table->index('status_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spt_realisasi');
    }
};
