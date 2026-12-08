<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perangkat_dikenal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sidik', 64);
            $table->string('label', 100);
            $table->string('ip', 45)->nullable();
            $table->timestamp('pertama_at');
            $table->timestamp('terakhir_at');
            $table->unique(['user_id', 'sidik']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perangkat_dikenal');
    }
};