<?php

namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Organismo;
use App\Models\Postulacion;
use App\Models\Proyecto;
use Illuminate\Database\Seeder;

class ProyectoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Interno · ITIC · publicado: los alumnos de ITIC ya pueden postularse.
        $p1 = $this->crear([
            'tipo' => 'interno', 'docente' => 'susana.rn', 'carreras' => ['ITIC'], 'num_estudiantes' => 2,
            'titulo' => 'Sistema de Gestión e Inventario Bibliográfico y Catálogo OPAC para el ITSAL',
            'clasificacion' => 'desarrollo_tecnologico',
            'area_otra' => 'Ingeniería de Software, Administración de Redes y Bases de Datos',
            'perfil_requerido' => 'Conocimientos en PHP, MySQL/MariaDB, servidores web Linux (Nginx/Apache), configuración DNS, certificados SSL/TLS y seguridad perimetral.',
            'objetivo' => 'Implementar una plataforma web centralizada con catálogo en línea (OPAC) y control de inventario en tiempo real para optimizar el préstamo y consulta del acervo bibliográfico del ITSAL.',
            'planteamiento' => 'El control manual y la ausencia de un catálogo accesible en la red interna dificultan que estudiantes y docentes verifiquen la disponibilidad inmediata de ejemplares físicos en el Centro de Información.',
            'justificacion' => 'Digitalizar el inventario reduce tiempos de búsqueda, evita pérdidas de ejemplares mediante identificadores únicos y fortalece la infraestructura tecnológica interna del plantel.',
            'alcances' => 'Desarrollo del módulo web de consulta y administración, configuración de servidor de base de datos con usuarios de privilegios mínimos, respaldo automatizado diario y despliegue en entorno Linux con HTTPS.',
            'limitaciones' => 'En su primera etapa operará exclusivamente dentro de la red institucional local (itsal.local) sin integración con sistemas externos de bibliotecas nacionales.',
            'actividades' => "1. Levantamiento de requerimientos\n2. Diseño del esquema relacional MySQL\n3. Configuración de servidores Nginx/PHP-FPM y dnsmasq\n4. Desarrollo de vistas de consulta\n5. Pruebas de carga\n6. Elaboración de manual técnico",
            'resultados_esperados' => 'Sistema web funcional en producción interna, base de datos normalizada con respaldos programados y manual de operación para el personal bibliotecario.',
            'modalidad' => 'presencial',
            'ubicacion' => 'Centro de Información / Laboratorio de Redes, Instituto Tecnológico de Salina Cruz, Salina Cruz, Oaxaca.',
        ]);
        $this->recorrer($p1, ['publicado'], 'Dra. Susana Mónica Román Nájera');

        // 2. Interno · ITIC · en revisión académica: la jefatura de Sistemas lo aprueba en las pruebas.
        $p2 = $this->crear([
            'tipo' => 'interno', 'docente' => 'alfonso.me', 'carreras' => ['ITIC'], 'num_estudiantes' => 2,
            'titulo' => 'Plataforma Web y Móvil para el Control y Préstamo de Equipo de Cómputo y Laboratorio',
            'clasificacion' => 'desarrollo_tecnologico',
            'area_otra' => 'Desarrollo Web Full-Stack, Aplicaciones Móviles e IoT/Identificación',
            'perfil_requerido' => 'Desarrollo de APIs RESTful (Laravel/PHP o Node.js), frameworks móviles híbridos (Ionic/Angular), bases de datos MySQL y control de versiones con Git.',
            'objetivo' => 'Desarrollar un ecosistema multiplataforma (API REST + aplicación móvil Android) para automatizar el registro, asignación, préstamo y devolución de equipos de laboratorio y cómputo.',
            'planteamiento' => 'Los préstamos de proyectores, laptops y equipos de red en los laboratorios se registran en bitácoras de papel, provocando demoras en la entrega y falta de trazabilidad sobre el estado físico de los activos.',
            'justificacion' => 'Agiliza el flujo de atención a docentes y alumnos, genera historial auditado de resguardos y previene extravíos de equipo institucional.',
            'alcances' => 'Backend API con autenticación por roles, aplicación móvil compilada en APK para Android, historial de préstamos activos/vencidos y reportes de inventario.',
            'limitaciones' => 'Requiere conectividad Wi-Fi interna dentro de los edificios académicos y no contempla lectores biométricos en esta fase.',
            'actividades' => "1. Modelado de base de datos\n2. Construcción de endpoints REST en Laravel\n3. Desarrollo de interfaz móvil en Ionic Angular\n4. Pruebas de integración\n5. Despliegue en servidor local",
            'resultados_esperados' => 'API REST documentada, aplicación móvil funcional instalada en dispositivos de control de laboratorio y reducción del 70% en tiempos de registro de préstamos.',
            'modalidad' => 'presencial',
            'ubicacion' => 'Edificio de Laboratorios de Sistemas y Electrónica, ITSAL, Salina Cruz, Oaxaca.',
        ]);
        $this->recorrer($p2, ['publicado', 'en_revision_academica'], 'Jefatura del Departamento de Sistemas y Computación');

        // 3. Interno · ITIC e IGEM · asignado en el periodo actual.
        $p3 = $this->crear([
            'tipo' => 'interno', 'docente' => 'patricia.fc', 'carreras' => ['ITIC', 'IGEM'], 'num_estudiantes' => 3, 'periodo' => '2026-2',
            'titulo' => 'Sistema Digital con Asistencia de IA para la Canalización Temprana del Bienestar Psicoemocional Estudiantil',
            'clasificacion' => 'aplicado',
            'area_otra' => 'Ciencia de Datos, Desarrollo Web, Psicopedagogía y Gestión Institucional',
            'perfil_requerido' => 'Programación web, análisis de encuestas y estadística descriptiva, manejo de APIs de procesamiento de lenguaje, diseño centrado en el usuario y ética en privacidad de datos.',
            'objetivo' => 'Diseñar e implementar una herramienta digital confidencial que analice indicadores de estrés y agotamiento académico para canalizar oportunamente a estudiantes hacia orientación psicológica institucional.',
            'planteamiento' => 'Muchos estudiantes evitan solicitar apoyo psicológico presencial por temor al estigma o desconocimiento de los canales de atención disponibles en el tecnológico.',
            'justificacion' => 'Permite una detección preventiva y anónima de factores de riesgo psicoemocional, facilitando el primer contacto entre el alumno y el departamento de tutorías o psicología.',
            'alcances' => 'Cuestionario interactivo de tamizaje, motor de clasificación de riesgo, panel anónimo de métricas para tutorías y módulo de agendamiento confidencial de citas.',
            'limitaciones' => 'La herramienta ofrece orientación preventiva y canalización; no emite diagnósticos clínicos médicos ni sustituye la terapia profesional.',
            'actividades' => "1. Análisis de resultados del diagnóstico previo aplicado a la comunidad ITSAL\n2. Diseño de arquitectura con anonimización de datos\n3. Desarrollo del portal web\n4. Pruebas piloto con grupos tutorados",
            'resultados_esperados' => 'Plataforma web operativa, protocolo de privacidad de datos personales y reporte estadístico de indicadores por semestre y carrera.',
            'modalidad' => 'hibrida',
            'ubicacion' => 'Departamento de Desarrollo Académico / Coordinación de Tutorías, ITSAL, Salina Cruz, Oaxaca.',
        ]);
        $this->recorrer($p3, ['publicado', 'en_revision_academica', 'aprobado', 'asignado'], 'Jefatura del Departamento de Sistemas y Computación');

        // 4. Externo · ASIPONA · ITIC · esperando la revisión de Vinculación.
        $p4 = $this->crear([
            'tipo' => 'externo', 'organismo' => 'sistemas@puertosalinacruz.com.mx', 'carreras' => ['ITIC'], 'num_estudiantes' => 2,
            'titulo' => 'Tablero Web de Seguimiento de Arribos y Maniobras de Buques en el Puerto de Salina Cruz',
            'clasificacion' => 'desarrollo_tecnologico',
            'area_conocimiento' => 'ingenieria_tecnologia',
            'perfil_requerido' => 'Desarrollo web con Laravel o Node.js, bases de datos relacionales, consumo de APIs REST y visualización de datos.',
            'objetivo' => 'Desarrollar un tablero web que concentre la programación de arribos, el estado de las maniobras y la ocupación de muelles para apoyar la toma de decisiones de la Subgerencia de TIC.',
            'planteamiento' => 'La programación de arribos y el avance de las maniobras se consultan en hojas de cálculo y correos separados, lo que retrasa la actualización de la información para las áreas operativas.',
            'justificacion' => 'Un tablero único reduce el tiempo de consulta, evita versiones contradictorias de la información y permite generar indicadores de ocupación de muelles.',
            'alcances' => 'Módulo de captura de arribos, tablero de maniobras en tiempo real, indicadores de ocupación y exportación de reportes.',
            'limitaciones' => 'Opera con datos capturados por el personal; no se integra con los sistemas aduanales ni con la ventanilla única en esta etapa.',
            'actividades' => "1. Levantamiento de requerimientos con la Subgerencia de TIC\n2. Diseño de la base de datos\n3. Desarrollo de la API y del tablero\n4. Pruebas con usuarios operativos\n5. Documentación",
            'resultados_esperados' => 'Tablero web funcional, manual de usuario e informe técnico de residencia.',
            'modalidad' => 'hibrida',
            'ubicacion' => 'Subgerencia de TIC, ASIPONA Salina Cruz, Interior Recinto Fiscal s/n, Salina Cruz, Oaxaca.',
        ]);
        $this->recorrer($p4, ['en_revision_vinculacion'], 'ASIPONA Salina Cruz');

        // 5. Externo · PEMEX · IMEC e IELC · publicado tras Vinculación y División.
        $p5 = $this->crear([
            'tipo' => 'externo', 'organismo' => 'laura.dominguez@pemex.com', 'carreras' => ['IMEC', 'IELC'], 'num_estudiantes' => 2,
            'titulo' => 'Monitoreo de Vibraciones para el Mantenimiento Predictivo de Bombas Centrífugas en la Refinería Salina Cruz',
            'clasificacion' => 'aplicado',
            'area_conocimiento' => 'ingenieria_tecnologia',
            'perfil_requerido' => 'Mantenimiento industrial, análisis de vibraciones, instrumentación y sensores, microcontroladores y manejo de hojas de cálculo.',
            'objetivo' => 'Implementar un sistema de adquisición y análisis de vibraciones que permita anticipar fallas en bombas centrífugas de proceso y programar su mantenimiento.',
            'planteamiento' => 'El mantenimiento de las bombas se programa por calendario o tras una falla, lo que provoca paros no programados y costos de reparación elevados.',
            'justificacion' => 'Detectar tendencias de vibración permite intervenir antes de una falla, reducir paros no programados y prolongar la vida útil de los equipos.',
            'alcances' => 'Selección e instalación de sensores en un grupo piloto de bombas, adquisición de datos, análisis espectral básico y propuesta de rutina de mantenimiento predictivo.',
            'limitaciones' => 'El piloto se limita a equipos fuera de áreas clasificadas y a los instrumentos disponibles en la Superintendencia; no incluye la compra de equipo.',
            'actividades' => "1. Inducción de seguridad industrial\n2. Inventario y selección de bombas piloto\n3. Instalación de sensores y adquisición de datos\n4. Análisis de vibraciones\n5. Propuesta de rutina de mantenimiento",
            'resultados_esperados' => 'Base de datos de vibraciones, reporte de condición de los equipos piloto y procedimiento de mantenimiento predictivo.',
            'modalidad' => 'presencial',
            'ubicacion' => 'Superintendencia de Control e Instrumentación, Refinería «Ing. Antonio Dovalí Jaime», Salina Cruz, Oaxaca.',
        ]);
        $this->recorrer($p5, ['en_revision_vinculacion', 'en_validacion_division', 'publicado'], 'División de Estudios Profesionales');

        // 6. Interno · IQUI e IACU · borrador registrado por la docente.
        $p6 = $this->crear([
            'tipo' => 'interno', 'docente' => 'teresa.cs', 'carreras' => ['IQUI', 'IACU'], 'num_estudiantes' => 2,
            'titulo' => 'Caracterización Fisicoquímica del Agua de la Laguna Superior para su Aprovechamiento en Cultivos Acuícolas',
            'clasificacion' => 'aplicado',
            'area_otra' => 'Química Analítica y Calidad del Agua',
            'perfil_requerido' => 'Química analítica, muestreo de agua, manejo de equipo de laboratorio, estadística básica y redacción de reportes técnicos.',
            'objetivo' => 'Determinar los parámetros fisicoquímicos del agua en puntos de muestreo de la Laguna Superior para evaluar su aptitud en el cultivo de especies acuícolas de la región.',
            'planteamiento' => 'Los productores acuícolas de la región no cuentan con información actualizada sobre la calidad del agua, lo que aumenta la mortalidad de los cultivos.',
            'justificacion' => 'Contar con datos confiables de calidad del agua orienta la selección de especies y de sitios de cultivo, y vincula al Instituto con el sector pesquero.',
            'alcances' => 'Plan de muestreo, análisis de pH, oxígeno disuelto, salinidad, temperatura, nitritos y amonio, y reporte de aptitud por punto de muestreo.',
            'limitaciones' => 'Los análisis se realizan con el equipo del laboratorio de Química del ITSAL; no incluye análisis microbiológicos.',
            'actividades' => "1. Diseño del plan de muestreo\n2. Muestreo en campo\n3. Análisis de laboratorio\n4. Análisis estadístico\n5. Reporte técnico",
            'resultados_esperados' => 'Base de datos de calidad del agua, mapa de puntos de muestreo y reporte técnico de aptitud acuícola.',
            'modalidad' => 'presencial',
            'ubicacion' => 'Laboratorio de Química, ITSAL, y Laguna Superior, Istmo de Tehuantepec, Oaxaca.',
        ]);
        $this->recorrer($p6, [], 'Dra. Teresa de Jesús Cruz Salinas');

        $estudiante = fn (string $control) => Estudiante::where('numero_control', $control)->value('id');

        Postulacion::create(['proyecto_id' => $p1->id, 'estudiante_id' => $estudiante('231020133'), 'afinidad' => 88, 'motivacion' => 'Administro servidores Linux y bases de datos MySQL, y me interesa la infraestructura del plantel.']);
        Postulacion::create(['proyecto_id' => $p1->id, 'estudiante_id' => $estudiante('231020071'), 'afinidad' => 74]);
        Postulacion::create(['proyecto_id' => $p2->id, 'estudiante_id' => $estudiante('231020154'), 'afinidad' => 85, 'motivacion' => 'Tengo experiencia en aplicaciones móviles y diseño UI/UX.']);
        Postulacion::create(['proyecto_id' => $p3->id, 'estudiante_id' => $estudiante('221020232'), 'afinidad' => 82, 'estado' => Postulacion::ACEPTADA]);
    }

    /** Crea un proyecto con los campos del formato institucional y las carreras que solicita. */
    private function crear(array $datos): Proyecto
    {
        $carreras = Carrera::whereIn('clave', $datos['carreras'])->get()->sortBy(fn ($c) => array_search($c->clave, $datos['carreras']));
        $principal = $carreras->first();
        $docente = isset($datos['docente']) ? Docente::where('correo', "{$datos['docente']}@salinacruz.tecnm.mx")->first() : null;

        $proyecto = Proyecto::create([
            'periodo' => $datos['periodo'] ?? '2027-1',
            'tipo' => $datos['tipo'],
            'titulo' => $datos['titulo'],
            // Interno: el departamento del docente. Externo: el de la carrera principal.
            'departamento_id' => $docente?->departamento_id ?? $principal->departamento_id,
            'carrera_id' => $principal->id,
            'organismo_id' => isset($datos['organismo']) ? Organismo::where('correo', $datos['organismo'])->value('id') : null,
            'docente_asesor_id' => $docente?->id,
            'clasificacion' => $datos['clasificacion'],
            // El docente escribe su área; la empresa la elige de la lista.
            'area_conocimiento' => $datos['area_conocimiento'] ?? 'otra',
            'area_otra' => $datos['area_otra'] ?? null,
            'perfil_requerido' => $datos['perfil_requerido'],
            'num_estudiantes' => $datos['num_estudiantes'],
            'modalidad' => $datos['modalidad'],
            'ubicacion' => $datos['ubicacion'],
            'objetivo' => $datos['objetivo'],
            'planteamiento' => $datos['planteamiento'],
            'justificacion' => $datos['justificacion'],
            'alcances' => $datos['alcances'],
            'limitaciones' => $datos['limitaciones'],
            'actividades' => $datos['actividades'],
            'resultados_esperados' => $datos['resultados_esperados'],
        ]);

        $proyecto->carreras()->sync($carreras->pluck('id'));

        return $proyecto;
    }

    /** Registra el alta y avanza el proyecto por los estados indicados, dejando historial. */
    private function recorrer(Proyecto $proyecto, array $estados, string $responsable): void
    {
        $proyecto->registrarHistorial(null, Proyecto::REGISTRADO, $responsable, 'Propuesta registrada');
        $anterior = Proyecto::REGISTRADO;

        foreach ($estados as $estado) {
            $proyecto->registrarHistorial($anterior, $estado, $responsable, null,
                in_array($estado, ['aprobado', 'asignado'], true) ? '2026-11-20' : null);
            $anterior = $estado;
        }

        $proyecto->forceFill(['estado' => $anterior])->save();
    }
}