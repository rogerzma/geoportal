<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PoligonoController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


// Rutas públicas: solo lo que necesita el mapa de inicio
Route::get('/mapa-inicial', [PoligonoController::class, 'mapaInicial']);
Route::get('/poligonos/total', [PoligonoController::class, 'poligonosTotales']);
Route::get('/poligonos/hectareas-totales', [PoligonoController::class, 'hectareasTotales']);
Route::get('/poligonos/hectareas-por-cultivo', [PoligonoController::class, 'hectareasPorCultivo']);

// Rutas privadas: usan la sesión del sitio.
// POST y DELETE requieren el encabezado X-CSRF-TOKEN.
Route::middleware(['web', 'auth'])->group(function () {
    // Polígonos
    Route::get('/poligonos', [PoligonoController::class, 'index'])->name('poligonos.index');
    Route::get('/poligonos/up/{up_id}', [PoligonoController::class, 'porUP']);
    Route::get('/poligonos/otras-up/{up_id}', [PoligonoController::class, 'poligonosOtrasUP']);
    Route::get('/poligonos/hectareas-totales-usuario', [PoligonoController::class, 'hectareasTotalesUsuario']);
    Route::post('/poligonos', [PoligonoController::class, 'store']);
    Route::post('/poligonos/verificar-solapamiento', [PoligonoController::class, 'verificarSolapamiento']);
    Route::delete('/poligonos/{id}', [PoligonoController::class, 'destroy']);

    // Usuarios
    Route::delete('/usuarios/{id}', [UserController::class, 'destroy']);
});
