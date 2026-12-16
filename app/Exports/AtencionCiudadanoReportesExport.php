<?php

namespace App\Exports;

use App\Models\AtencionCiudadanoReporte;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AtencionCiudadanoReportesExport implements FromCollection, WithHeadings
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function collection(): \Illuminate\Support\Enumerable
    {
        $query = AtencionCiudadanoReporte::query();

        if ($this->request->filled('fecha_inicio')) {
            $query->whereDate('created_at', '>=', $this->request->fecha_inicio);
        }

        if ($this->request->filled('fecha_final')) {
            $query->whereDate('created_at', '<=', $this->request->fecha_final);
        }

        return $query->latest()->get()->map(function ($r) {
            return [
                $r->id,                
                $r->anonimo ? 'Si' : 'No',
                $r->nombre_completo,
                $r->dni,
                $r->correo,
                $r->telefono,
                $r->sexo,
                $r->edad,
                $r->canal,

                $r->perfil_padre_madre ? 'X' : '',
                $r->perfil_maestro_docente ? 'X' : '',
                $r->perfil_tutor_encargado ? 'X' : '',
                $r->perfil_otro ? 'X' : '',
                $r->perfil_otro_texto,

                $r->trato_inadecuado ? 'X' : '',
                $r->ausencia_personal ? 'X' : '',
                $r->tiempo_espera_excesivo ? 'X' : '',
                $r->incumplimiento_horario_laboral ? 'X' : '',

                $r->falla_tecnica_sistema ? 'X' : '',
                $r->problemas_conectividad ? 'X' : '',
                $r->lentitud_procesamiento ? 'X' : '',
                $r->error_ingreso_informacion ? 'X' : '',

                $r->falta_accesibilidad ? 'X' : '',
                $r->condiciones_limpieza ? 'X' : '',
                $r->riesgos_seguridad_salud ? 'X' : '',

                optional($r->fecha_incidente)->format('d/m/Y'),
                $r->sede_lugar,
                $r->descripcion,
                $r->estado,
                $r->created_at->format('d/m/Y H:i'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',            
            'Anónimo',
            'Nombre completo',
            'DNI',
            'Correo',
            'Teléfono',
            'Sexo',
            'Edad',
            'Canal',

            'Padre/Madre de familia',
            'Maestro/Docente',
            'Tutor/Encargado',
            'Otro perfil',
            'Otro perfil texto',

            'Trato inadecuado',
            'Ausencia de personal',
            'Tiempo de espera excesivo',
            'Incumplimiento horario laboral',

            'Falla técnica sistema',
            'Problemas conectividad',
            'Lentitud procesamiento',
            'Error ingreso información',

            'Falta accesibilidad',
            'Condiciones limpieza',
            'Riesgos seguridad salud',

            'Fecha incidente',
            'Sede/Lugar',
            'Descripción',
            'Estado',
            'Fecha registro',
        ];
    }
}
