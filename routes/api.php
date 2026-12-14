<?php

use App\Http\Controllers\Api\V2\AtencionCiudadanoController;
use App\Http\Controllers\Api\V2\CatalogoController;
use App\Http\Controllers\Api\V2\CertificadoController;
use App\Http\Controllers\Api\V2\ConsultaController;
use App\Http\Controllers\Api\V2\CorreoController;
use App\Http\Controllers\Api\V2\DispositivoController;
use App\Http\Controllers\Api\V2\ExpedienteController;
use App\Http\Controllers\Api\V2\HuellaController;
use App\Http\Controllers\Api\V2\InscripcionController;
use App\Http\Controllers\Api\V2\KioskoController;
use App\Http\Controllers\Api\V2\NoticiaController;
use App\Http\Controllers\Api\V2\ParametroController;
use App\Http\Controllers\Api\V2\PreRegistroNnaController;
use App\Http\Controllers\Api\V2\PushController;
use App\Http\Controllers\Api\V2\RcmController;
use App\Http\Controllers\Api\V2\RevisionArbolController;
use App\Http\Controllers\Api\V2\TicketController;
use App\Http\Controllers\Api\V2\TokenConsultaController;
use App\Http\Controllers\Api\V2\TrasladoController;
use App\Http\Controllers\Api\V2\WalletController;
use App\Http\Middleware\ValidateApiKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API RNP MÓVIL
|--------------------------------------------------------------------------
|
| Toda ruta lleva X-API-KEY (autoriza por nombre de ruta), límite por
| instalación/IP (throttle) y sesión de dispositivo (sesion:NIVEL).
| Nivel A = datos personales y acciones con impacto, B = escritura,
| C = catálogos y contenido. El modo estricto se activa en config/movil.php.
|
| v2 (/api/v2/...) es la API vigente: las mismas rutas históricas (mismo
| nombre, verbo y parámetros) más la sesión de dispositivo y el token por
| escaneo. v1 (/api/...) responde igual para las instalaciones que aún no
| actualizan la app; se retira borrando la última línea de este archivo.
| Contrato en docs/API-V2.md; colección Postman y tabla de rutas con
| php artisan api:postman.
|
*/

Route::middleware('auth:sanctum')->get('/user', fn (Request $request) => $request->user());

// Rutas históricas, idénticas en v1 y v2 (solo cambia el prefijo).
$rutas = function () {

    // Nivel C: catálogos y contenido.
    Route::middleware(['sesion:C', 'throttle:nivel-c'])->group(function () {
        Route::get('category', [TicketController::class, 'categorias'])->name('category');
        Route::get('ticketstatus', [TicketController::class, 'estados'])->name('ticketstatus');

        Route::get('obtenerParametros', [ParametroController::class, 'index'])->name('obtenerParametros');
        Route::get('obtenerValorParametro/{nombre}', [ParametroController::class, 'show'])->name('obtenerValorParametro');

        Route::get('obtenerListaRCM', [RcmController::class, 'index'])->name('obtenerListaRCM');
        Route::get('obtenerDeptosRCM', [RcmController::class, 'departamentos'])->name('obtenerDeptosRCM');
        Route::get('obtenerMunicipiosRCM/{codigoDepto}', [RcmController::class, 'municipios'])->name('obtenerMunicipiosRCM');
        Route::get('obtenerClasificacionRCM', [RcmController::class, 'clasificaciones'])->name('obtenerClasificacionRCM');

        Route::get('obtenerNoticias', [NoticiaController::class, 'index'])->name('obtenerNoticias');
        Route::get('obtenerCategorias', [NoticiaController::class, 'categorias'])->name('obtenerCategorias');
        Route::get('noticia/{id}', [NoticiaController::class, 'show'])->whereNumber('id')->name('noticia');

        Route::controller(CatalogoController::class)->group(function () {
            Route::post('obtenerPaises', 'paises')->name('obtenerPaises');
            Route::post('obtenerDepartamentos', 'departamentos')->name('obtenerDepartamentos');
            Route::post('obtenerMunicipios', 'municipios')->name('obtenerMunicipios');
            Route::post('obtenerBarrios', 'barrios')->name('obtenerBarrios');
            Route::post('obtenerGrupoEtnicos', 'gruposEtnicos')->name('obtenerGrupoEtnicos');
            Route::post('obtenerParentesco', 'parentescos')->name('obtenerParentesco');
            Route::post('obtenerCentrosDeEntrega', 'centrosEntrega')->name('obtenerCentrosDeEntrega');
        });

        Route::get('obtenerValidarCertificado/{guid}', [CertificadoController::class, 'validar'])->name('obtenerValidarCertificado');
        Route::get('obtenerValidarCertificadoSinMarca/{guid}', [CertificadoController::class, 'validarOriginal'])->name('obtenerValidarCertificadoSinMarca');
    });

    // Nivel B: escritura.
    Route::middleware(['sesion:B', 'throttle:nivel-b'])->group(function () {
        Route::post('post_atencion_ciudadano', [AtencionCiudadanoController::class, 'crear'])->name('post_atencion_ciudadano');
        Route::post('PushToken', [PushController::class, 'token'])->name('PushToken');

        Route::controller(TicketController::class)->group(function () {
            Route::post('ticket', 'listar')->name('ticket');
            Route::post('ticket_create', 'crear')->name('ticket_create');
            Route::post('ticket_update', 'actualizar')->name('ticket_update');
            Route::post('ticket_delete', 'eliminar')->name('ticket_delete');
            Route::post('openticket', 'abrir')->name('openticket');
            Route::post('replayticket', 'responder')->name('replayticket');
        });

        Route::post('preregistro', [PreRegistroNnaController::class, 'crear'])->name('preregistro');
        Route::post('traslado', [TrasladoController::class, 'crear'])->name('traslado');
        Route::post('ActualizarRevisionArbolGen', [RevisionArbolController::class, 'actualizar'])->name('ActualizarRevisionArbolGen');
    });

    // Nivel A: datos personales por DNI y acciones con impacto.
    Route::middleware(['sesion:A', 'throttle:nivel-b'])
        ->post('obtenerIdentidadxCodigoBarras', [InscripcionController::class, 'codigoBarras'])->name('obtenerIdentidadxCodigoBarras');

    Route::middleware(['sesion:A', 'throttle:nivel-a'])->group(function () {
        Route::controller(InscripcionController::class)->group(function () {
            Route::get('obtenerInscripcionNacimiento/{dni}', 'nacimiento')->name('obtenerInscripcionNacimiento');
            Route::get('obtenerCertificadoNacimiento/{dni}', 'certificadoNacimiento')->name('obtenerCertificadoNacimiento');
            Route::get('obtenerInfoCompletaInscripcion/{dni}', 'completa')->name('obtenerInfoCompletaInscripcion');
            Route::get('obtenerArbolGenealogico/{dni}', 'arbolGenealogico')->name('obtenerArbolGenealogico');
            Route::get('obtenerArbolGenNuclear/{dni}', 'arbolGenNuclear')->name('obtenerArbolGenNuclear');
            // Variante POST histórica: el DNI viene en el cuerpo y consulta el árbol nuclear.
            Route::post('obtenerArbolGenealogico', fn (Request $request, InscripcionController $inscripciones) => $inscripciones->arbolGenNuclear((string) $request->input('dni')))->name('obtenerArbolGenealogico');
            Route::get('obtenerDNIParaTraslado/{dni}', 'dniParaTraslado')->name('obtenerDNIParaTraslado');
            Route::get('validaciondni/{codigo}', 'carnet')->name('validaciondni');
            Route::post('obtenerComparaFotoInscrito', 'compararFoto')->name('obtenerComparaFotoInscrito');
            Route::post('obtenerCiudadano', 'ciudadano')->name('obtenerCiudadano');
        });
        Route::post('validarhuella', [HuellaController::class, 'validar'])->name('validarhuella');

        Route::get('obtenerPreRegistroNNA/{dni}', [PreRegistroNnaController::class, 'ver'])->name('obtenerPreRegistroNNA');
        Route::get('obtenerTraslado/{dni}', [TrasladoController::class, 'ver'])->name('obtenerTraslado');
        Route::get('RevisionArbolxPadre/{dni}', [RevisionArbolController::class, 'padre'])->name('RevisionArbolxPadre');
        Route::get('RevisionArbolxInscripcion/{dni}', [RevisionArbolController::class, 'inscripcion'])->name('RevisionArbolxInscripcion');
        Route::post('ObtenerExpedientes', [ExpedienteController::class, 'consultar'])->name('ObtenerExpedientes');

        Route::get('obtenerPaseWalletNacimiento/{dni}', [WalletController::class, 'nacimiento'])->name('obtenerPaseWalletNacimiento');
        Route::get('wallet/pkpass/{file}', [WalletController::class, 'pkpass'])->where('file', '[A-Za-z0-9_.\-]+')->name('obtenerPkpassWalletNacimiento');

        Route::post('PushNotification', [PushController::class, 'notificaciones'])->name('PushNotification');
        Route::post('sendmail', [CorreoController::class, 'enviar'])->name('sendmail');

        Route::prefix('kiosko')->controller(KioskoController::class)->group(function () {
            Route::get('listakioskos', 'listaKioskos')->name('listakioskos');
            Route::get('defunciones/{dni}', 'defunciones')->name('defunciones');
            Route::get('matrimonios/{dni}', 'matrimonios')->name('matrimonios');
            Route::get('ArbolGenealogico/{dni}', 'arbolGenealogico')->name('ArbolGenealogico');
            Route::get('lugaresentregadni/{codigoKiosko}', 'lugaresEntregaDni')->name('lugaresentregadni');
            Route::get('RecuperarUltimoDNI/{dni}', 'ultimoDni')->name('RecuperarUltimoDNI');
            Route::post('ComparaFotoInscrito', 'compararFoto')->name('ComparaFotoInscrito');
            Route::post('ComparaHuellaInscrito', 'compararHuella')->name('ComparaHuellaInscrito');
            Route::post('CertificadoMatrimonio', 'certificadoMatrimonio')->name('CertificadoMatrimonio');
            Route::post('CertificadoDefuncion', 'certificadoDefuncion')->name('CertificadoDefuncion');
            Route::post('crearReciboTGR', 'crearReciboTgr')->name('crearReciboTGR');
            Route::post('RecuperarReciboTGR', 'recuperarReciboTgr')->name('RecuperarReciboTGR');
            Route::post('ValidarReciboTGR1ConOrigen', 'validarReciboTgrConOrigen')->name('ValidarReciboTGR1ConOrigen');
            Route::post('ComprobanteReposicionDNI', 'comprobanteReposicionDni')->name('ComprobanteReposicionDNI');
            Route::post('ReimpresionReposicionDNI', 'reimpresionReposicionDni')->name('ReimpresionReposicionDNI');
        });
    });
};

Route::middleware(ValidateApiKey::class)->group(function () use ($rutas) {

    // v2: API vigente. Todo {dni} debe ser de 13 dígitos.
    Route::prefix('v2')->name('v2.')->where(['dni' => '[0-9]{13}'])->group(function () use ($rutas) {

        // Sesión de dispositivo y token por escaneo (medidas 2A y 2B), solo en v2.
        Route::get('dispositivo/desafio', [DispositivoController::class, 'desafio'])->middleware('throttle:desafio')->name('dispositivo.desafio');
        Route::post('dispositivo/sesion', [DispositivoController::class, 'sesion'])->middleware('throttle:sesion')->name('dispositivo.sesion');
        Route::post('token', [TokenConsultaController::class, 'emitir'])->middleware(['sesion:A', 'throttle:token'])->name('token');

        Route::middleware(['sesion:A', 'throttle:nivel-a'])->group(function () {
            Route::get('certificadoNacimiento', [ConsultaController::class, 'certificadoNacimiento'])->middleware('token.consulta:certificado')->name('certificadoNacimiento');
            Route::get('arbolGenNuclear', [ConsultaController::class, 'arbolGenNuclear'])->middleware('token.consulta:arbol')->name('arbolGenNuclear');
            Route::get('paseWallet', [ConsultaController::class, 'paseWallet'])->middleware('token.consulta:wallet')->name('paseWallet');
        });

        $rutas();
    });

    // v1 (obsoleta): las mismas rutas sin prefijo, para las instalaciones que aún no actualizan la app.
    $rutas();
});
