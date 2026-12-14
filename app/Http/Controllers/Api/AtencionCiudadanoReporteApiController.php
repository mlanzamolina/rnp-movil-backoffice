<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AtencionCiudadanoReporte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AtencionCiudadanoReporteApiController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'anonimo' => 'nullable|boolean',
            'nombre_completo' => 'nullable|string|max:255',
            'dni' => 'nullable|string|max:20',
            'correo' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'sexo' => 'nullable|in:F,M',
            'edad' => 'nullable|integer|min:0|max:120',

            'perfil_padre_madre' => 'nullable|boolean',
            'perfil_maestro_docente' => 'nullable|boolean',
            'perfil_tutor_encargado' => 'nullable|boolean',
            'perfil_otro' => 'nullable|boolean',
            'perfil_otro_texto' => 'nullable|string|max:255',

            'trato_inadecuado' => 'nullable|boolean',
            'ausencia_personal' => 'nullable|boolean',
            'tiempo_espera_excesivo' => 'nullable|boolean',
            'incumplimiento_horario_laboral' => 'nullable|boolean',

            'falla_tecnica_sistema' => 'nullable|boolean',
            'problemas_conectividad' => 'nullable|boolean',
            'lentitud_procesamiento' => 'nullable|boolean',
            'error_ingreso_informacion' => 'nullable|boolean',

            'falta_accesibilidad' => 'nullable|boolean',
            'condiciones_limpieza' => 'nullable|boolean',
            'riesgos_seguridad_salud' => 'nullable|boolean',

            'fecha_incidente' => 'nullable|date',
            'sede_lugar' => 'nullable|string|max:255',
            'descripcion' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        foreach ($this->booleanFields() as $field) {
            $data[$field] = filter_var($request->input($field, false), FILTER_VALIDATE_BOOLEAN);
        }

        $reporte = AtencionCiudadanoReporte::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Reporte registrado correctamente',
            'data' => $reporte,
        ], 201);
    }

    private function booleanFields()
    {
        return [
            'anonimo',
            'perfil_padre_madre',
            'perfil_maestro_docente',
            'perfil_tutor_encargado',
            'perfil_otro',

            'trato_inadecuado',
            'ausencia_personal',
            'tiempo_espera_excesivo',
            'incumplimiento_horario_laboral',

            'falla_tecnica_sistema',
            'problemas_conectividad',
            'lentitud_procesamiento',
            'error_ingreso_informacion',

            'falta_accesibilidad',
            'condiciones_limpieza',
            'riesgos_seguridad_salud',
        ];
    }
}