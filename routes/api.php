<?php

use App\Http\Controllers\AgenteController;
use App\Http\Controllers\AsistenteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\DocenteController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\EstudianteController;
use App\Http\Controllers\InteligenciaController;
use App\Http\Controllers\MicrosoftController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\OrganismoController;
use App\Http\Controllers\PostulacionController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VerificacionController;
use Illuminate\Support\Facades\Route;

// Públicas
Route::post('auth/login', [AuthController::class, 'login']);              // solo administrador
Route::get('auth/microsoft', [MicrosoftController::class, 'redireccionar']); // todos los demás roles
Route::get('auth/microsoft/callback', [MicrosoftController::class, 'callback']);
Route::get('catalogos', [CatalogoController::class, 'index']);
Route::get('verificar/{token}', [VerificacionController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    // Cualquier usuario con sesión
    Route::get('auth/yo', [AuthController::class, 'yo']);
    Route::post('auth/salir', [AuthController::class, 'salir']);
    Route::post('auth/completar-perfil', [AuthController::class, 'completarPerfil']);
    Route::get('notificacion', [NotificacionController::class, 'index']);
    Route::patch('notificacion/{notificacion}/leer', [NotificacionController::class, 'leer']);
    Route::post('agente/chat', [AgenteController::class, 'chat'])->middleware('throttle:20,1');

    // Consulta y flujo: el controlador revisa qué puede ver y mover cada rol
    Route::get('proyecto', [ProyectoController::class, 'index']);
    Route::get('proyecto/{proyecto}', [ProyectoController::class, 'show']);
    Route::get('proyecto/{proyecto}/pdf', [ProyectoController::class, 'pdf']);
    Route::post('proyecto/{proyecto}/transicion', [ProyectoController::class, 'transicion']);
    Route::post('proyecto/{proyecto}/asignacion', [ProyectoController::class, 'asignacion'])->middleware('rol:jefe_carrera');
    Route::get('asignacion/sugerida', [InteligenciaController::class, 'asignacionSugerida'])->middleware('rol:jefe_carrera');
    Route::get('proyecto/{proyecto}/postulacion', [PostulacionController::class, 'index'])
        ->middleware('rol:jefe_carrera,vinculacion,division,docente,empresa');
    Route::get('documento/{documento}', [DocumentoController::class, 'show']);

    // Docentes y empresas: sus propuestas
    Route::middleware('rol:docente,empresa')->group(function () {
        Route::post('proyecto', [ProyectoController::class, 'store']);
        Route::match(['put', 'patch'], 'proyecto/{proyecto}', [ProyectoController::class, 'update']);
        Route::delete('proyecto/{proyecto}', [ProyectoController::class, 'destroy']);
        Route::post('proyecto/{proyecto}/documento', [DocumentoController::class, 'store']);
        Route::delete('documento/{documento}', [DocumentoController::class, 'destroy']);
        Route::post('asistente/revisar', [AsistenteController::class, 'revisar']);
        Route::post('asistente/sugerir', [AsistenteController::class, 'sugerir']);
    });

    // Alumnos: perfil, recomendaciones y postulaciones
    Route::middleware('rol:alumno')->group(function () {
        Route::patch('auth/perfil', [AuthController::class, 'perfil']);
        Route::get('estudiante/{estudiante}/postulaciones', [EstudianteController::class, 'postulaciones']);
        Route::get('estudiante/{estudiante}/recomendaciones', [EstudianteController::class, 'recomendaciones']);
        Route::post('proyecto/{proyecto}/postulacion', [PostulacionController::class, 'store']);
        Route::delete('postulacion/{postulacion}', [PostulacionController::class, 'destroy']);
        Route::get('guardados', [ProyectoController::class, 'guardados']);
        Route::post('proyecto/{proyecto}/guardar', [ProyectoController::class, 'guardar']);
        Route::delete('proyecto/{proyecto}/guardar', [ProyectoController::class, 'quitarGuardado']);
    });

    // Indicadores y reportes
    Route::middleware('rol:jefe_carrera,vinculacion,division')->group(function () {
        Route::get('reporte/indicadores', [ReporteController::class, 'indicadores']);
        Route::get('reporte/excel', [ReporteController::class, 'excel']);
        Route::get('reporte/pdf', [ReporteController::class, 'pdf']);
        Route::get('reporte/tendencias', [InteligenciaController::class, 'tendencias']);
    });

    // Vinculación da de alta a las empresas; la empresa consulta sus propios datos
    Route::get('organismo/{organismo}', [OrganismoController::class, 'show'])->middleware('rol:vinculacion,empresa');
    Route::apiResource('organismo', OrganismoController::class)->except(['show'])->middleware('rol:vinculacion');

    // La jefatura consulta a los alumnos de sus carreras (el administrador, a todos)
    Route::get('estudiante', [EstudianteController::class, 'index'])->middleware('rol:jefe_carrera');

    // Solo el Administrador
    Route::middleware('rol:admin')->group(function () {
        Route::apiResource('docente', DocenteController::class);
        Route::apiResource('estudiante', EstudianteController::class)->except(['index']);
        Route::apiResource('usuario', UsuarioController::class);
    });
});