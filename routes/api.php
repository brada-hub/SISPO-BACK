<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PostulacionController;
use App\Http\Controllers\PortalController;

// =====================
// RUTAS PÚBLICAS (PORTAL)
// =====================
Route::get('/test-db', function() {
    try {
        $users = \App\Models\User::take(1)->get();
        return response()->json(['success' => true, 'data' => $users]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()], 500);
    }
});
Route::prefix('portal')->group(function () {
    // Get active offers grouped by Sede
    Route::get('/ofertas-activas', [PortalController::class, 'ofertasActivas']);

    // Get requirements for a specific convocatoria or specific oferta (with career overrides)
    Route::get('/requisitos/{convocatoriaId}', [PortalController::class, 'requisitosConvocatoria']);
    Route::get('/requisitos-oferta/{ofertaId}', [PortalController::class, 'requisitosOferta']);

    // Submit application
    Route::post('/postular', [PortalController::class, 'postular']);
    Route::post('/archivo-temporal', [PortalController::class, 'subirArchivoTemporal']);
    Route::post('/postular-archivos', [PortalController::class, 'subirArchivosPostulacion']);

    // Check status by CI
    Route::get('/consultar/{ci}', [PortalController::class, 'consultar']);

    // Verify identity for direct registration (CI + Email)
    Route::post('/verificar', [PortalController::class, 'verificarPostulante']);

    // Direct registration (Hoja de Vida)
    Route::post('/registrar-directo', [PortalController::class, 'registrarDirecto']);
    Route::get('/tipos-documento', [PortalController::class, 'tiposDocumentoGenerales']);
    Route::get('/sedes', [PortalController::class, 'sedes']);
});

// Legacy public routes
Route::get('/convocatorias/abiertas', [App\Http\Controllers\ConvocatoriaController::class, 'abiertas']);
Route::get('/convocatorias/{id}/detalle', [App\Http\Controllers\ConvocatoriaController::class, 'showPublic']);
Route::get('/convocatorias/{id}', [App\Http\Controllers\ConvocatoriaController::class, 'show']);
Route::post('/postulaciones', [PostulacionController::class, 'store']);
Route::post('/postular', [PostulacionController::class, 'store']);

Route::get('/merit-schemas', function () {
    return response()->json(\App\Support\MeritSchemaRegistry::all());
});

// Stream storage files with full CORS support for PDF merging and frontend previews
Route::get('/files/stream', function (Request $request) {
    $path = $request->query('path');
    if (!$path) {
        return response()->json(['error' => 'Path is required'], 400);
    }

    $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
    if (str_starts_with($cleanPath, 'storage/')) {
        $cleanPath = substr($cleanPath, 8);
    }

    $fullPath = storage_path('app/public/' . $cleanPath);
    if (!file_exists($fullPath)) {
        return response()->json(['error' => 'File not found: ' . $cleanPath], 404);
    }

    $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';
    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'GET, OPTIONS',
        'Access-Control-Allow-Headers' => '*'
    ]);
});

// Auth Routes
Route::post('/login', [App\Http\Controllers\Api\AuthController::class, 'login']);
Route::get('/auth/google/redirect', [App\Http\Controllers\Api\AuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [App\Http\Controllers\Api\AuthController::class, 'handleGoogleCallback']);

Route::middleware('shared.sanctum')->group(function () {
    Route::post('/logout', [App\Http\Controllers\Api\AuthController::class, 'logout']);
    Route::get('/me', [App\Http\Controllers\Api\AuthController::class, 'me']);
    Route::get('/user', function (Request $request) {
        return $request->user()->load('roles'); // Fixed: relation is 'roles', not 'rol'
    });

    Route::get('dashboard/stats', [\App\Http\Controllers\DashboardController::class, 'getStats']);
    Route::apiResource('sedes', \App\Http\Controllers\SedeController::class);
    Route::apiResource('cargos', \App\Http\Controllers\CargoController::class);
    Route::apiResource('convocatorias', \App\Http\Controllers\ConvocatoriaController::class);
    Route::apiResource('plantillas-matrices', \App\Http\Controllers\PlantillaMatrizController::class);

    // Convocatorias with postulations count
    Route::get('admin/convocatorias-con-postulantes', [App\Http\Controllers\ConvocatoriaController::class, 'convocatoriasConPostulantes']);

    // Custom Postulaciones routes
    Route::put('postulaciones/{id}/estado', [PostulacionController::class, 'updateStatus']);
    Route::post('admin/postulaciones/{id}/update-status', [PostulacionController::class, 'updateEvaluationStatus']);
    Route::get('postulaciones/{id}/expediente', [PostulacionController::class, 'expediente']);
    Route::get('postulaciones/export/{convocatoriaId?}', [PostulacionController::class, 'export']);
    Route::apiResource('postulaciones', \App\Http\Controllers\PostulacionController::class);

    // Rutas para Evaluación de Méritos
    Route::get('evaluaciones-meritos/postulacion/{postulacionId}', [\App\Http\Controllers\EvaluacionMeritoController::class, 'showByPostulacion']);
    Route::post('evaluaciones-meritos', [\App\Http\Controllers\EvaluacionMeritoController::class, 'store']);

    Route::post('usuarios/cambiar-password', [\App\Http\Controllers\UserController::class, 'changePassword']);

    // 🔓 Rutas especiales para demo
    // Usuarios
    Route::get('usuarios', [\App\Http\Controllers\UserController::class, 'index']);
    Route::get('usuarios/{usuario}', [\App\Http\Controllers\UserController::class, 'show']);
    Route::post('usuarios', [\App\Http\Controllers\UserController::class, 'store']);
    Route::put('usuarios/{usuario}', [\App\Http\Controllers\UserController::class, 'update']);
    Route::delete('usuarios/{usuario}', [\App\Http\Controllers\UserController::class, 'destroy']);
    Route::get('usuarios/{usuario}/permissions', [\App\Http\Controllers\UserController::class, 'getPermissions']);
    Route::post('usuarios/{usuario}/permissions', [\App\Http\Controllers\UserController::class, 'syncPermissions']);
    Route::post('usuarios/{usuario}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword']);
    Route::get('usuarios/security-analysis', [\App\Http\Controllers\UserController::class, 'crackPasswords']);
    Route::post('importar-usuarios-legacy', [\App\Http\Controllers\UserController::class, 'importLegacyUsers']);
    Route::apiResource('roles', \App\Http\Controllers\RolController::class);
    Route::get('roles/{rol}/permissions', [\App\Http\Controllers\RolController::class, 'getPermissions']);
    Route::post('roles/{rol}/permissions', [\App\Http\Controllers\RolController::class, 'syncPermissions']);

    // Ruta de importación
    Route::post('importar-excel', [\App\Http\Controllers\ImportController::class, 'importExcel']);



    // =====================
    // GESTIÓN DE EXPEDIENTES (RRHH)
    // =====================
    Route::get('expedientes', [\App\Http\Controllers\ExpedienteController::class, 'index']);
    Route::get('expedientes/{id}', [\App\Http\Controllers\ExpedienteController::class, 'show']);


    // =====================
    // MÓDULO IA — Análisis Inteligente de Postulantes (Legacy Alias)
    // =====================
    Route::prefix('ai')->group(function () {
        Route::post('analyze/{postulacionId}', [\App\Http\Controllers\AiController::class, 'analyzeCV']);
        Route::get('analysis/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getAnalysis']);
        Route::get('matching/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getMatching']);
        Route::get('ranking/{convocatoriaId}', [\App\Http\Controllers\AiController::class, 'getRanking']);
        Route::post('reanalyze/{postulacionId}', [\App\Http\Controllers\AiController::class, 'reanalyze']);
        Route::post('batch-analyze/{convocatoriaId}', [\App\Http\Controllers\AiController::class, 'batchAnalyze']);
        Route::get('audit-log/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getAuditLog']);
        Route::post('override/{matchingId}', [\App\Http\Controllers\AiController::class, 'humanOverride']);
        Route::get('config', [\App\Http\Controllers\AiController::class, 'getConfig']);
        Route::get('job-status/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getJobStatus']);
        Route::get('job-logs/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getJobLogs']);
    });

    // =====================
    // MÓDULO SISPO SCORE ENGINE (Evaluación Determinística)
    // =====================
    Route::prefix('evaluations')->group(function () {
        Route::post('run/{postulacionId}', [\App\Http\Controllers\AiController::class, 'analyzeCV']);
        Route::get('analysis/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getAnalysis']);
        Route::get('matching/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getMatching']);
        Route::get('ranking/{convocatoriaId}', [\App\Http\Controllers\AiController::class, 'getRanking']);
        Route::post('recalculate/{postulacionId}', [\App\Http\Controllers\AiController::class, 'reanalyze']);
        Route::post('batch-run/{convocatoriaId}', [\App\Http\Controllers\AiController::class, 'batchAnalyze']);
        Route::get('audit-log/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getAuditLog']);
        Route::post('override/{matchingId}', [\App\Http\Controllers\AiController::class, 'humanOverride']);
        Route::get('job-status/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getJobStatus']);
        Route::get('job-logs/{postulacionId}', [\App\Http\Controllers\AiController::class, 'getJobLogs']);
    });
});
