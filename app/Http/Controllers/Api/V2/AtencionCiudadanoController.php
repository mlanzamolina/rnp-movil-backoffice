<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AtencionCiudadanoReporte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Reportes de atención al ciudadano enviados desde la app (nivel B). */
class AtencionCiudadanoController extends Controller
{
    private const BOOLEANOS = [
        'anonimo',
        'perfil_padre_madre', 'perfil_maestro_docente', 'perfil_tutor_encargado', 'perfil_otro',
        'trato_inadecuado', 'ausencia_personal', 'tiempo_espera_excesivo', 'incumplimiento_horario_laboral',
        'falla_tecnica_sistema', 'problemas_conectividad', 'lentitud_procesamiento', 'error_ingreso_informacion',
        'falta_accesibilidad', 'condiciones_limpieza', 'riesgos_seguridad_salud',
    ];

    public function crear(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre_completo' => 'nullable|string|max:255',
            'dni' => 'nullable|string|max:20',
            'correo' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'sexo' => 'nullable|in:F,M',
            'edad' => 'nullable|integer|min:0|max:120',
            'perfil_otro_texto' => 'nullable|string|max:255',
            'fecha_incidente' => 'nullable|date',
            'sede_lugar' => 'nullable|string|max:255',
            'descripcion' => 'nullable|string',
        ] + array_fill_keys(self::BOOLEANOS, 'nullable|boolean'));

        foreach (self::BOOLEANOS as $campo) {
            $datos[$campo] = filter_var($request->input($campo, false), FILTER_VALIDATE_BOOLEAN);
        }

        $reporte = AtencionCiudadanoReporte::create($datos);

        return response()->json([
            'success' => true,
            'message' => 'Reporte registrado correctamente',
            'data' => $reporte,
        ], 201);
    }
}
