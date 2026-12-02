<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\VallaController;
use App\Http\Controllers\ProvinciaController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\ListaEsperaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ContratoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\AvisoController;
use App\Http\Controllers\MiDiaController;
use App\Http\Controllers\PortafolioController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\PagoPortalController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SolicitudPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// A partir de aca se agregan las rutas de los demas modulos
// (vallas, reservas, contratos, clientes, etc.), todas protegidas
// con el middleware auth:sanctum salvo que se indique lo contrario.

Route::middleware('auth:sanctum')->get('/dashboard', [DashboardController::class, 'index']);

Route::middleware('auth:sanctum')->get('/provincias', [ProvinciaController::class, 'index']);

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Dueño'])->prefix('vallas')->group(function () {
    Route::get('/', [VallaController::class, 'index']);
    Route::get('/resumen', [VallaController::class, 'resumen']);
    Route::get('/mapa', [VallaController::class, 'mapa']);
    Route::get('/{valla}', [VallaController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Ejecutivo'])->prefix('vallas')->group(function () {
    Route::post('/', [VallaController::class, 'store']);
});

// Editar y archivar vallas: solo el Administrador del Sistema
Route::middleware(['auth:sanctum', 'role:Administrador Sistema'])->prefix('vallas')->group(function () {
    Route::put('/{valla}', [VallaController::class, 'update']);
    Route::patch('/{valla}/estado', [VallaController::class, 'cambiarEstado']);
});


Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Dueño'])->prefix('reservas')->group(function () {
    Route::get('/', [ReservaController::class, 'index']);
    Route::get('/resumen', [ReservaController::class, 'resumen']);
    Route::get('/parametros', [ReservaController::class, 'parametros']);
    Route::get('/{reserva}', [ReservaController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'vende'])->prefix('reservas')->group(function () {
    Route::post('/', [ReservaController::class, 'store']);
    Route::patch('/{reserva}/cancelar', [ReservaController::class, 'cancelar']);
    Route::patch('/{reserva}/convertir', [ReservaController::class, 'convertir']);
});

// Lista de espera: la ve cualquier usuario del sistema; solo administrador y ejecutivos la modifican
Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Dueño,Contable'])->prefix('lista-espera')->group(function () {
    Route::get('/', [ListaEsperaController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'vende'])->prefix('lista-espera')->group(function () {
    Route::post('/', [ListaEsperaController::class, 'store']);
    Route::patch('/{listaEspera}/cancelar', [ListaEsperaController::class, 'cancelar']);
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Dueño,Contable'])->prefix('clientes')->group(function () {
    Route::get('/', [ClienteController::class, 'index']);
    Route::get('/resumen', [ClienteController::class, 'resumen']);
    Route::get('/{cliente}', [ClienteController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'vende'])->prefix('clientes')->group(function () {
    Route::post('/', [ClienteController::class, 'store']);
    Route::put('/{cliente}', [ClienteController::class, 'update']);
});

// Asignar ejecutivo a los contratos: solo los dos administradores
Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa'])->prefix('contratos')->group(function () {
    Route::patch('/{contrato}/ejecutivo', [ContratoController::class, 'asignarEjecutivo']);
});

// La lista de ejecutivos (para filtrar contratos y clientes) también la ve el Dueño
Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Dueño'])->get('/contratos/ejecutivos', [ContratoController::class, 'ejecutivos']);

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Dueño,Contable'])->prefix('contratos')->group(function () {
    Route::get('/', [ContratoController::class, 'index']);
    Route::get('/resumen', [ContratoController::class, 'resumen']);
    Route::get('/{contrato}', [ContratoController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'vende'])->prefix('contratos')->group(function () {
    Route::post('/', [ContratoController::class, 'store']);
    Route::patch('/{contrato}/finalizar', [ContratoController::class, 'finalizar']);
    Route::patch('/{contrato}/renovar', [ContratoController::class, 'renovar']);
    Route::delete('/{contrato}', [ContratoController::class, 'destroy']);
});

// Portafolio en PDF (todos menos el Contable)
Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Dueño'])->prefix('portafolio')->group(function () {
    Route::post('/pdf', [PortafolioController::class, 'pdf']);
});

// "Mi día": lo que cada ejecutivo (o administrador que vende) tiene que atender, solo con lo suyo
Route::middleware(['auth:sanctum', 'vende'])->get('/mi-dia', [MiDiaController::class, 'index']);

// Centro de avisos (campanita): cada usuario ve solo lo suyo según su rol
Route::middleware('auth:sanctum')->prefix('avisos')->group(function () {
    Route::get('/', [AvisoController::class, 'index']);
    Route::post('/leer', [AvisoController::class, 'leer']);
    Route::post('/leer-todos', [AvisoController::class, 'leerTodos']);
});

Route::middleware('auth:sanctum')->get('/roles', [RolController::class, 'index']);

Route::middleware(['auth:sanctum', 'role:Administrador Sistema'])->prefix('usuarios')->group(function () {
    Route::get('/', [UsuarioController::class, 'index']);
    Route::get('/resumen', [UsuarioController::class, 'resumen']);
    Route::post('/', [UsuarioController::class, 'store']);
    Route::get('/{usuario}', [UsuarioController::class, 'show']);
    Route::put('/{usuario}', [UsuarioController::class, 'update']);
});

Route::middleware('auth:sanctum')->prefix('perfil')->group(function () {
    Route::put('/', [PerfilController::class, 'update']);
    Route::patch('/password', [PerfilController::class, 'cambiarPassword']);
    Route::get('/estadisticas', [PerfilController::class, 'estadisticas']);
    Route::get('/actividad', [PerfilController::class, 'actividad']);
    Route::get('/actividad/exportar', [PerfilController::class, 'exportarActividad']);
    Route::get('/sesiones', [PerfilController::class, 'sesiones']);
    Route::delete('/sesiones/{tokenId}', [PerfilController::class, 'revocarSesion']);
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Contable,Dueño'])->prefix('reportes')->group(function () {
    Route::get('/', [ReporteController::class, 'index']);
    Route::get('/resumen', [ReporteController::class, 'resumen']);
    Route::get('/tipos', [ReporteController::class, 'tipos']);
    Route::get('/{reporte}/descargar/{formato}', [ReporteController::class, 'descargar']);
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Contable'])->prefix('reportes')->group(function () {
    Route::post('/', [ReporteController::class, 'store']);
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa'])->prefix('configuracion')->group(function () {
    Route::get('/', [ConfiguracionController::class, 'show']);
    Route::get('/salud', [ConfiguracionController::class, 'salud']);
    // El Administrador de Empresa edita la configuración, menos Notificaciones (se ignoran) y modo mantenimiento.
    Route::put('/', [ConfiguracionController::class, 'update']);
    Route::post('/logo', [ConfiguracionController::class, 'actualizarLogo']);
    Route::post('/tipo-cambio/actualizar', [ConfiguracionController::class, 'actualizarTipoCambio']);
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema'])->prefix('configuracion')->group(function () {
    Route::post('/mantenimiento', [ConfiguracionController::class, 'mantenimiento']);
});

// Portal de clientes: rutas PUBLICAS (sin login), solo lectura salvo la solicitud.
Route::prefix('portal')->group(function () {
    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/vallas', [PortalController::class, 'vallas']);
        Route::get('/vallas/{valla}', [PortalController::class, 'valla'])->name('portal.vallas.show');
        Route::get('/provincias', [PortalController::class, 'provincias']);
    });

    // Pagos en linea (solo responden si PAGOS_HABILITADOS=true)
    Route::get('/configuracion', [PagoPortalController::class, 'configuracion'])->middleware('throttle:120,1');
    Route::get('/solicitudes/{token}/pago', [PagoPortalController::class, 'opciones'])->middleware('throttle:60,1');
    Route::post('/solicitudes/{token}/pago', [PagoPortalController::class, 'iniciar'])->middleware('throttle:10,10');
    Route::post('/pagos/aviso/{pasarela}', [PagoPortalController::class, 'aviso'])->middleware('throttle:300,1');

    // Limite estricto contra abuso: 5 solicitudes cada 10 minutos por IP
    Route::post('/solicitudes', [PortalController::class, 'crearSolicitud'])->middleware('throttle:5,10');
});

// Bandeja de solicitudes del portal dentro del SIGC
Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo,Dueño'])->prefix('solicitudes')->group(function () {
    Route::get('/', [SolicitudPortalController::class, 'index']);
    Route::get('/resumen', [SolicitudPortalController::class, 'resumen']);
    Route::get('/{solicitud}', [SolicitudPortalController::class, 'show'])->whereNumber('solicitud');
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa,Ejecutivo'])->prefix('solicitudes')->group(function () {
    Route::patch('/{solicitud}/estado', [SolicitudPortalController::class, 'cambiarEstado']);
});

Route::middleware(['auth:sanctum', 'role:Administrador Sistema,Administrador Empresa'])->prefix('solicitudes')->group(function () {
    Route::get('/ejecutivos', [SolicitudPortalController::class, 'ejecutivos']);
    Route::patch('/{solicitud}/reasignar', [SolicitudPortalController::class, 'reasignar']);
});
