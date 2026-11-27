<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organismos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nombre_comercial')->nullable();
            $table->string('rfc', 13)->nullable();
            $table->string('sector', 30);
            $table->string('giro', 40)->nullable();
            $table->string('direccion')->nullable();
            $table->string('municipio', 100)->nullable();
            $table->string('estado_republica', 40)->nullable();
            $table->string('contacto');
            $table->string('cargo_contacto', 100)->nullable();
            $table->string('correo')->unique();
            $table->string('telefono', 20)->nullable();
            $table->text('descripcion')->nullable();
            $table->boolean('validado')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organismos');
    }
};
