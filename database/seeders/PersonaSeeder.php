<?php

namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Departamento;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Organismo;
use Illuminate\Database\Seeder;

class PersonaSeeder extends Seeder
{
    /** Docentes: nombre, correo, departamento y su ÚNICA carrera (UsuarioSeeder la asigna a su cuenta). */
    const DOCENTES = [
        ['Dra. Susana Mónica Román Nájera', 'susana.rn@salinacruz.tecnm.mx', 'SC', 'ITIC'],
        ['Ing. Alfonso Miguel Escobar', 'alfonso.me@salinacruz.tecnm.mx', 'IEE', 'ITIC'],
        ['M.C. Jorge Luis Villalobos Pérez', 'jorge.vp@salinacruz.tecnm.mx', 'MM', 'IMEC'],
        ['Dra. Teresa de Jesús Cruz Salinas', 'teresa.cs@salinacruz.tecnm.mx', 'IQB', 'IQUI'],
        ['M.A. Patricia Elena Fuentes Cabrera', 'patricia.fc@salinacruz.tecnm.mx', 'CEA', 'IGEM'],
    ];

    public function run(): void
    {
        $depto = fn (string $clave) => Departamento::where('clave', $clave)->value('id');
        $carrera = fn (string $clave) => Carrera::where('clave', $clave)->value('id');

        foreach (self::DOCENTES as [$nombre, $correo, $departamento]) {
            Docente::create(['nombre' => $nombre, 'correo' => $correo, 'departamento_id' => $depto($departamento)]);
        }

        Organismo::create([
            'nombre' => 'Administración del Sistema Portuario Nacional Salina Cruz, S.A. de C.V.',
            'nombre_comercial' => 'ASIPONA Salina Cruz (Puerto de Salina Cruz)',
            'rfc' => 'API940722274',
            'sector' => 'publico',
            'giro' => 'portuario_logistica',
            'direccion' => 'Interior Recinto Fiscal s/n, Col. Cantarranas, C.P. 70680',
            'municipio' => 'Salina Cruz',
            'estado_republica' => 'Oaxaca',
            'contacto' => 'Ing. Héctor Manuel Osorio Pineda',
            'cargo_contacto' => 'Subgerente de Tecnologías de la Información y Comunicaciones',
            'correo' => 'sistemas@puertosalinacruz.com.mx',
            'telefono' => '9717141325',
            'descripcion' => 'Administración portuaria integral, logística marítima y comercio exterior.',
            'validado' => true,
        ]);

        Organismo::create([
            'nombre' => 'Petróleos Mexicanos – Refinería «Ing. Antonio Dovalí Jaime»',
            'nombre_comercial' => 'PEMEX Transformación Industrial – Refinería Salina Cruz',
            'rfc' => 'PTI151101TE5',
            'sector' => 'publico',
            'giro' => 'energia_petroleo',
            'direccion' => 'Calzada Refinería s/n, Col. Parque Industrial, C.P. 70620',
            'municipio' => 'Salina Cruz',
            'estado_republica' => 'Oaxaca',
            'contacto' => 'Ing. Laura Beatriz Domínguez Gallegos',
            'cargo_contacto' => 'Superintendencia de Control e Instrumentación / Vinculación Técnica',
            'correo' => 'laura.dominguez@pemex.com',
            'telefono' => '9717149000',
            'descripcion' => 'Refinación de hidrocarburos, petroquímica y energía.',
            'validado' => true,
        ]);

        Estudiante::create([
            'numero_control' => '231020133', 'nombre' => 'José David Moreno González', 'correo' => 'L231020133@salinacruz.tecnm.mx',
            'carrera_id' => $carrera('ITIC'), 'semestre' => 7,
            'conocimientos' => 'Administración de servidores Linux, redes Cisco (VLANs, EtherChannel), Laravel, Node.js, Ionic Angular, MySQL, ciberseguridad',
            'intereses' => 'Infraestructura de TI, redes, ciberseguridad, desarrollo web',
        ]);

        Estudiante::create([
            'numero_control' => '231020071', 'nombre' => 'María Fernanda Díaz Espinosa', 'correo' => 'L231020071@salinacruz.tecnm.mx',
            'carrera_id' => $carrera('ITIC'), 'semestre' => 7,
            'conocimientos' => 'Desarrollo web frontend y backend, diseño de bases de datos relacionales, ingeniería de software',
            'intereses' => 'Gestión de proyectos TI, desarrollo web, bases de datos',
        ]);

        Estudiante::create([
            'numero_control' => '231020154', 'nombre' => 'Betsy Desire García González', 'correo' => 'L231020154@salinacruz.tecnm.mx',
            'carrera_id' => $carrera('ITIC'), 'semestre' => 7,
            'conocimientos' => 'Análisis de datos, desarrollo de aplicaciones móviles, experiencia de usuario (UI/UX)',
            'intereses' => 'Aplicaciones móviles, administración de sistemas de información, análisis de datos',
        ]);

        Estudiante::create([
            'numero_control' => '221020232', 'nombre' => 'Manuel Alejandro Montero Torres', 'correo' => 'L221020232@salinacruz.tecnm.mx',
            'carrera_id' => $carrera('IGEM'), 'semestre' => 9,
            'conocimientos' => 'Planeación estratégica, gestión del talento humano, optimización de procesos administrativos, evaluación de proyectos',
            'intereses' => 'Gestión institucional, mejora de procesos, bienestar y talento humano',
        ]);
    }
}