<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtencionCiudadanoReporte extends Model
{
    protected $table = 'atencion_ciudadano_reportes';

    protected $fillable = [
        'anonimo',
        'nombre_completo',
        'dni',
        'correo',
        'telefono',
        'sexo',
        'edad',
        'canal',

        'perfil_padre_madre',
        'perfil_maestro_docente',
        'perfil_tutor_encargado',
        'perfil_otro',
        'perfil_otro_texto',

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

        'fecha_incidente',
        'sede_lugar',
        'descripcion',
        'estado',
        'area_id',
        'ticket_id',
    ];

    protected $casts = [
        'anonimo' => 'boolean',

        'perfil_padre_madre' => 'boolean',
        'perfil_maestro_docente' => 'boolean',
        'perfil_tutor_encargado' => 'boolean',
        'perfil_otro' => 'boolean',

        'trato_inadecuado' => 'boolean',
        'ausencia_personal' => 'boolean',
        'tiempo_espera_excesivo' => 'boolean',
        'incumplimiento_horario_laboral' => 'boolean',

        'falla_tecnica_sistema' => 'boolean',
        'problemas_conectividad' => 'boolean',
        'lentitud_procesamiento' => 'boolean',
        'error_ingreso_informacion' => 'boolean',

        'falta_accesibilidad' => 'boolean',
        'condiciones_limpieza' => 'boolean',
        'riesgos_seguridad_salud' => 'boolean',

        'fecha_incidente' => 'date',
    ];

    public function mensajes()
    {
        return $this->hasMany(AtencionCiudadanoMensaje::class, 'reporte_id')->latest();
    }

    public function area()
    {
        return $this->belongsTo(AreasTicket::class, 'area_id');
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function messagesTicket()
    {
        return $this->hasMany(Conversion::class, 'ticket_id', 'ticket_id');
    }
}
