<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organismo extends Model
{
    const SECTORES = ['publico', 'privado', 'social', 'educativo'];

    /** Giro de la empresa u organismo. */
    const GIROS = [
        'industria' => 'Industria',
        'comercio' => 'Comercio',
        'servicios' => 'Servicios',
        'tecnologias_informacion' => 'Tecnologías de la información',
        'energia_petroleo' => 'Energía y petróleo',
        'portuario_logistica' => 'Portuario y logística',
        'construccion' => 'Construcción',
        'salud' => 'Salud',
        'educacion' => 'Educación',
        'gobierno' => 'Gobierno',
        'agropecuario_pesca' => 'Agropecuario y pesca',
        'turismo' => 'Turismo',
        'otro' => 'Otro',
    ];

    const ESTADOS_REPUBLICA = [
        'Aguascalientes', 'Baja California', 'Baja California Sur', 'Campeche', 'Chiapas', 'Chihuahua',
        'Ciudad de México', 'Coahuila', 'Colima', 'Durango', 'Estado de México', 'Guanajuato', 'Guerrero',
        'Hidalgo', 'Jalisco', 'Michoacán', 'Morelos', 'Nayarit', 'Nuevo León', 'Oaxaca', 'Puebla',
        'Querétaro', 'Quintana Roo', 'San Luis Potosí', 'Sinaloa', 'Sonora', 'Tabasco', 'Tamaulipas',
        'Tlaxcala', 'Veracruz', 'Yucatán', 'Zacatecas',
    ];

    protected $fillable = [
        'nombre', 'nombre_comercial', 'rfc', 'sector', 'giro', 'direccion', 'municipio', 'estado_republica',
        'contacto', 'cargo_contacto', 'correo', 'telefono', 'descripcion', 'validado',
    ];

    protected $casts = ['validado' => 'boolean'];

    public function proyectos()
    {
        return $this->hasMany(Proyecto::class);
    }
}
