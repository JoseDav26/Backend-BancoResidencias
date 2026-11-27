<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estudiante extends Model
{
    protected $fillable = [
        'numero_control', 'nombre', 'correo', 'telefono',
        'carrera_id', 'semestre', 'conocimientos', 'intereses',
    ];

    public function carrera()
    {
        return $this->belongsTo(Carrera::class);
    }

    public function postulaciones()
    {
        return $this->hasMany(Postulacion::class);
    }
}
