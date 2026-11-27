<?php

namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Departamento;
use Illuminate\Database\Seeder;

class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        // Departamentos académicos del ITSAL.
        $departamentos = [
            'SC' => 'Departamento de Sistemas y Computación',
            'IEE' => 'Departamento de Ingeniería Eléctrica y Electrónica',
            'MM' => 'Departamento de Metal-Mecánica',
            'IQB' => 'Departamento de Ingeniería Química y Bioquímica',
            'ING' => 'Departamento de Ingenierías',
            'CEA' => 'Departamento de Ciencias Económico-Administrativas',
        ];

        foreach ($departamentos as $clave => $nombre) {
            Departamento::create(['clave' => $clave, 'nombre' => $nombre]);
        }

        // Oferta educativa del ITSAL: clave, nombre y departamento.
        $carreras = [
            ['ITIC', 'Ingeniería en Tecnologías de la Información y Comunicaciones', 'SC'],
            ['IMEC', 'Ingeniería Mecánica', 'MM'],
            ['IELC', 'Ingeniería Electrónica', 'IEE'],
            ['IQUI', 'Ingeniería Química', 'IQB'],
            ['IACU', 'Ingeniería en Acuicultura', 'ING'],
            ['IGEM', 'Ingeniería en Gestión Empresarial', 'CEA'],
        ];

        foreach ($carreras as [$clave, $nombre, $depto]) {
            Carrera::create([
                'clave' => $clave,
                'nombre' => $nombre,
                'departamento_id' => Departamento::where('clave', $depto)->value('id'),
            ]);
        }
    }
}