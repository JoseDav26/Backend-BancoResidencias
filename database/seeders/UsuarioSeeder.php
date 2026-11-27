<?php

namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Organismo;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /**
     * Contraseña de las cuentas de prueba. En producción solo el administrador la usa;
     * los demás entran con Microsoft. Cámbiela antes de usar el sistema con datos reales.
     */
    const CLAVE = 'Residencias2026!';

    public function run(): void
    {
        $this->crear(['name' => 'Administrador del sistema', 'email' => 'admin@salinacruz.tecnm.mx', 'rol' => User::ADMIN]);
        $this->crear(['name' => 'Gestión Tecnológica y Vinculación', 'email' => config('app.correo_vinculacion'), 'rol' => User::VINCULACION]);
        $this->crear(['name' => 'M.T.I. Claudia Isabel Morales Zárate', 'email' => 'division.estudios@salinacruz.tecnm.mx', 'rol' => User::DIVISION]);

        // Jefaturas: una o varias carreras cada una.
        $jefes = [
            ['M.C. Carlos Alberto Mendoza Ríos', 'sistemas@salinacruz.tecnm.mx', ['ITIC']],
            ['Ing. Roberto Antonio López Castellanos', 'electrica.mecanica@salinacruz.tecnm.mx', ['IELC', 'IMEC']],
            ['Jefatura de Ingeniería Química y Bioquímica', 'quimica@salinacruz.tecnm.mx', ['IQUI', 'IACU']],
            ['Jefatura de Ciencias Económico-Administrativas', 'economico.administrativas@salinacruz.tecnm.mx', ['IGEM']],
        ];
        foreach ($jefes as [$nombre, $correo, $carreras]) {
            $jefe = $this->crear(['name' => $nombre, 'email' => $correo, 'rol' => User::JEFE_CARRERA]);
            $jefe->carreras()->sync(Carrera::whereIn('clave', $carreras)->pluck('id'));
        }

        // Cada docente tiene una sola carrera, la indicada en PersonaSeeder::DOCENTES.
        foreach (PersonaSeeder::DOCENTES as [, $correo, , $clave]) {
            $d = Docente::where('correo', $correo)->firstOrFail();
            $docente = $this->crear(['name' => $d->nombre, 'email' => $d->correo, 'rol' => User::DOCENTE, 'docente_id' => $d->id]);
            $docente->carreras()->sync(Carrera::where('clave', $clave)->pluck('id'));
        }
        foreach (Organismo::all() as $o) {
            $this->crear(['name' => $o->nombre, 'email' => $o->correo, 'rol' => User::EMPRESA, 'organismo_id' => $o->id]);
        }
        foreach (Estudiante::all() as $e) {
            $this->crear(['name' => $e->nombre, 'email' => $e->correo, 'rol' => User::ALUMNO, 'estudiante_id' => $e->id]);
        }

        // Dueño de cada proyecto de prueba: su docente (interno) o su organismo (externo).
        foreach (Proyecto::all() as $p) {
            $dueno = $p->tipo === Proyecto::EXTERNO
                ? User::where('organismo_id', $p->organismo_id)->value('id')
                : User::where('docente_id', $p->docente_asesor_id)->value('id');
            $p->forceFill(['creado_por' => $dueno])->saveQuietly();
        }
    }

    private function crear(array $datos): User
    {
        $usuario = User::create($datos + ['password' => self::CLAVE]);
        $usuario->forceFill(['email_verified_at' => now()])->save();

        return $usuario;
    }
}