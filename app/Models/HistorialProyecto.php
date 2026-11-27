<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistorialProyecto extends Model
{
    protected $table = 'historial_proyectos';

    protected $fillable = ['proyecto_id', 'estado_anterior', 'estado_nuevo', 'responsable', 'observaciones', 'fecha_reunion'];

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class);
    }
}