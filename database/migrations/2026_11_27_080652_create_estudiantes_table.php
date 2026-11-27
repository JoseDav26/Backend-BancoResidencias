<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->string('numero_control', 20)->unique();
            $table->string('nombre');
            $table->string('correo')->unique();
            $table->string('telefono', 20)->nullable();
            $table->foreignId('carrera_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('semestre');
            $table->text('conocimientos')->nullable();
            $table->text('intereses')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estudiantes');
    }
};
