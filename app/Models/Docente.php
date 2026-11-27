<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Docente extends Model
{
    protected $fillable = ['nombre', 'correo', 'telefono', 'departamento_id'];

    public function departamento()
    {
        return $this->belongsTo(Departamento::class);
    }

    public function proyectos()
    {
        return $this->hasMany(Proyecto::class, 'docente_asesor_id');
    }

    /** Cuenta con la que el docente inicia sesión; guarda también sus carreras. */
    public function usuario()
    {
        return $this->hasOne(User::class);
    }
}
