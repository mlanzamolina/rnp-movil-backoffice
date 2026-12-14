<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;

/**
 * Documentación de la API Móvil, leída dentro del panel.
 *
 * El manual es esta vista y nada más: un Markdown con el mismo contenido son
 * dos copias que terminan diciendo cosas distintas, y quien administra el
 * sistema abre el panel, no el repositorio.
 */
class DocumentacionApiMovilController extends Controller
{
    /**
     * Secciones del índice lateral: [id de ancla (sin el prefijo `sec-`), título, icono].
     *
     * Es la única lista: la vista la recorre para pintar el índice y una prueba
     * verifica que cada entrada tenga su tarjeta.
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    public const SECCIONES = [
        ['para-que-sirve', 'Para qué sirve y qué no cubre', 'ti ti-help'],
        ['convenciones', 'Cómo leer estas pantallas', 'ti ti-bolt'],
        ['paso-llave', 'Paso 1 · Crear la llave (Apikey)', 'ti ti-key'],
        ['paso-secretos', 'Paso 2 · Archivos secretos en el servidor', 'ti ti-lock'],
        ['paso-seguridad', 'Paso 3 · Pantalla Seguridad API Móvil', 'ti ti-shield-lock'],
        ['paso-activacion', 'Paso 4 · Orden de activación', 'ti ti-stairs-up'],
        ['paso-postman', 'Paso 5 · Probar con Postman', 'ti ti-send'],
        ['paso-bitacora', 'Paso 6 · Bitácora y alertas', 'ti ti-list-search'],
        ['paso-kioskos', 'Paso 7 · Kioskos y otras integraciones', 'ti ti-device-desktop'],
        ['apptest', 'apptest y producción', 'ti ti-flask'],
        ['rotacion', 'Rotar llaves y secretos', 'ti ti-refresh'],
        ['preguntas', 'Preguntas frecuentes', 'ti ti-message-circle'],
    ];

    public function __invoke(): Renderable
    {
        if (!\Auth::user()->can('manage-setting')) {
            abort(403);
        }

        return view('documentacion.api-movil.index', ['secciones' => self::SECCIONES]);
    }
}
