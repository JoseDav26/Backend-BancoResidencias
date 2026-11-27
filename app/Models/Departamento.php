<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Departamento extends Model
{
    protected $fillable = ['clave', 'nombre'];

    public function carreras()
    {
        return $this->hasMany(Carrera::class);
    }

    public function docentes()
    {
        return $this->hasMany(Docente::class);
    }
}
