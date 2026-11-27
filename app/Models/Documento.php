<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Documento extends Model
{
    protected $fillable = ['proyecto_id', 'nombre_original', 'ruta', 'tamano'];

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class);
    }
}