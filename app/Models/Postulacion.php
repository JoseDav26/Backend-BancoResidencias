<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Postulacion extends Model
{
    const EN_REVISION = 'en_revision';
    const ACEPTADA = 'aceptada';
    const RECHAZADA = 'rechazada';

    protected $table = 'postulaciones';

    protected $fillable = ['proyecto_id', 'estudiante_id', 'motivacion', 'afinidad', 'estado', 'observaciones'];

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }
}
