<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spt_pejabat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spt_id')->constrained('spt')->cascadeOnDelete();
            $table->foreignId('pejabat_ttd_id')->constrained('pejabat_ttd')->restrictOnDelete();
            $table->string('sebagai', 50);
            $table->integer('urutan')->default(1);
            $table->timestamps();

            $table->index('spt_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spt_pejabat');
    }
};
