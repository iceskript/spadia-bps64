<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 30)->unique();
            $table->string('nama', 255);
            $table->string('golongan', 20);
            $table->foreignId('jabatan_id')->nullable()->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('bagian_id')->nullable()->constrained('bagian')->restrictOnDelete();
            $table->string('eselon', 20)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('bagian_id');
            $table->index('golongan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
