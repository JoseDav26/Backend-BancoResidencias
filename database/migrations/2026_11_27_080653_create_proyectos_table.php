<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proyectos', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 30)->nullable()->unique();
            $table->uuid('token_verificacion')->unique();
            $table->string('periodo', 10)->index();
            $table->enum('tipo', ['interno', 'externo']);
            $table->string('estado', 30)->default('registrado')->index();
            $table->string('titulo');
            $table->foreignId('departamento_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // Carrera principal (la primera elegida). Todas las carreras van en carrera_proyecto.
            $table->foreignId('carrera_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('organismo_id')->nullable()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('docente_asesor_id')->nullable()->constrained('docentes')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('clasificacion', ['basico', 'aplicado', 'desarrollo_tecnologico']);
            $table->string('colaboradores', 500)->nullable();
            $table->string('area_conocimiento', 40);
            $table->string('area_otra', 100)->nullable();
            $table->text('perfil_requerido');
            $table->unsignedTinyInteger('num_estudiantes');
            $table->string('modalidad', 15)->default('presencial');
            $table->string('ubicacion', 150)->nullable();
            $table->text('objetivo');
            $table->text('planteamiento');
            $table->text('justificacion');
            $table->text('alcances');
            $table->text('limitaciones');
            $table->text('actividades')->nullable();
            $table->text('resultados_esperados')->nullable();
            $table->text('observaciones')->nullable();
            // Cuenta de quien registró la propuesta: el docente o la empresa.
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyectos');
    }
};
