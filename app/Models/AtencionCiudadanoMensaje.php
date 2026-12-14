<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtencionCiudadanoMensaje extends Model
{
    protected $table = 'atencion_ciudadano_mensajes';

    protected $fillable = [
        'reporte_id',
        'tipo',
        'asunto',
        'cuerpo',
        'estado_anterior',
        'estado_nuevo',
        'area_anterior',
        'area_nuevo',
        'destinatario',
        'enviado_por',
    ];

    public function reporte()
    {
        return $this->belongsTo(AtencionCiudadanoReporte::class, 'reporte_id');
    }

    public function autor()
    {
        return $this->belongsTo(User::class, 'enviado_por');
    }
}
