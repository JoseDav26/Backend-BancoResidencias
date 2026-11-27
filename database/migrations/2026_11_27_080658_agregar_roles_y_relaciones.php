<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rol, estado, vínculo con el alumno, docente u organismo, y cuenta Microsoft.
        Schema::table('users', function (Blueprint $table) {
            $table->string('microsoft_id')->nullable()->unique()->after('email');
            $table->string('password')->nullable()->change();
            $table->string('rol', 20)->default('alumno')->after('password');
            $table->boolean('activo')->default(true)->after('rol');
            $table->foreignId('estudiante_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('docente_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('organismo_id')->nullable()->unique()->constrained()->nullOnDelete();
        });

        // Carreras asignadas: varias para el jefe de carrera, una para el docente.
        Schema::create('carrera_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('carrera_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'carrera_id']);
        });

        // Carreras de las que cada proyecto solicita alumnos.
        Schema::create('carrera_proyecto', function (Blueprint $table) {
            $table->foreignId('proyecto_id')->constrained()->cascadeOnDelete();
            $table->foreignId('carrera_id')->constrained()->cascadeOnDelete();
            $table->primary(['proyecto_id', 'carrera_id']);
        });

        // Proyectos que el alumno guarda para revisarlos después.
        Schema::create('proyecto_guardado', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('proyecto_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'proyecto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyecto_guardado');
        Schema::dropIfExists('carrera_proyecto');
        Schema::dropIfExists('carrera_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organismo_id');
            $table->dropConstrainedForeignId('docente_id');
            $table->dropConstrainedForeignId('estudiante_id');
            $table->dropUnique(['microsoft_id']);
            $table->dropColumn(['microsoft_id', 'rol', 'activo']);
        });
    }
};
