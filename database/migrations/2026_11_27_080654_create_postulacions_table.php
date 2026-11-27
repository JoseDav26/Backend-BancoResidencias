<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('postulaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->text('motivacion')->nullable();
            $table->unsignedTinyInteger('afinidad')->default(0);
            $table->enum('estado', ['en_revision', 'aceptada', 'rechazada'])->default('en_revision');
            $table->string('observaciones')->nullable();
            $table->unique(['proyecto_id', 'estudiante_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('postulaciones');
    }
};
