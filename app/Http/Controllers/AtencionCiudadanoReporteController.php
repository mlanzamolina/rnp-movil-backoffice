<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AtencionCiudadanoReporte;
use App\Models\AtencionCiudadanoMensaje;
use App\Models\AreasTicket;
use App\Exports\AtencionCiudadanoReportesExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use App\Models\Ticket;

class AtencionCiudadanoReporteController extends Controller
{
    public function index(Request $request)
    {
        $query = AtencionCiudadanoReporte::query()->with('mensajes.autor', 'area');

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('created_at', '>=', $request->fecha_inicio);
        }

        if ($request->filled('fecha_final')) {
            $query->whereDate('created_at', '<=', $request->fecha_final);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        $reportes = $query->latest()->paginate(20);

        $areas = ['' => __('Seleccione un departamento')];
        foreach (AreasTicket::orderBy('name')->get() as $area) {
            $areas[$area->id] = $area->name;
        }

        return view('atencion_ciudadano.index', compact('reportes', 'areas'));
    }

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
            'canal' => 'required|string|max:50|not_in:App,app,APP',

            'perfil_padre_madre' => 'nullable|boolean',
            'perfil_maestro_docente' => 'nullable|boolean',
            'perfil_tutor_encargado' => 'nullable|boolean',
            'perfil_otro' => 'nullable|boolean',
            'perfil_otro_texto' => 'required_if:perfil_otro,1|nullable|string|max:255',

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
            'estado' => 'nullable|string|max:50',
        ], [
            'canal.required' => 'El campo Canal es obligatorio.',
            'canal.not_in' => 'El canal App no se puede registrar desde esta pantalla.',
            'perfil_otro_texto.required_if' => 'El campo Detalle otro es obligatorio cuando selecciona Otro.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput()
                ->with('open_registro_modal', true);
        }

        $data = $validator->validated();

        foreach ($this->booleanFields() as $field) {
            $data[$field] = filter_var($request->input($field, false), FILTER_VALIDATE_BOOLEAN);
        }

        $data = $this->normalizeConditionalFields($data);
        $data['estado'] = $request->input('estado', 'pendiente');

        AtencionCiudadanoReporte::create($data);

        return redirect()
            ->route('atencion_ciudadano')
            ->with('success', __('Reporte registrado correctamente.'));
    }

    public function export(Request $request)
    {
        return Excel::download(
            new AtencionCiudadanoReportesExport($request),
            'reporte_atencion_ciudadano.xlsx'
        );
    }

    public function update(Request $request, AtencionCiudadanoReporte $reporte)
    {
        if (strtolower((string) $reporte->canal) === 'app') {
            return redirect()
                ->route('atencion_ciudadano')
                ->with('failed', __('No se puede modificar un registro cuyo canal es App.'));
        }

        $validator = Validator::make($request->all(), [
            'anonimo' => 'nullable|boolean',
            'nombre_completo' => 'nullable|string|max:255',
            'dni' => 'nullable|string|max:20',
            'correo' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'sexo' => 'nullable|in:F,M',
            'edad' => 'nullable|integer|min:0|max:120',
            'canal' => 'required|string|max:50|not_in:App,app,APP',

            'perfil_padre_madre' => 'nullable|boolean',
            'perfil_maestro_docente' => 'nullable|boolean',
            'perfil_tutor_encargado' => 'nullable|boolean',
            'perfil_otro' => 'nullable|boolean',
            'perfil_otro_texto' => 'required_if:perfil_otro,1|nullable|string|max:255',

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
        ], [
            'canal.required' => 'El campo Canal es obligatorio.',
            'canal.not_in' => 'El canal App no se puede asignar desde esta pantalla.',
            'perfil_otro_texto.required_if' => 'El campo Detalle otro es obligatorio cuando selecciona Otro.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'editarReporte')
                ->withInput()
                ->with('open_editar_modal', $reporte->id);
        }

        $data = $validator->validated();

        foreach ($this->booleanFields() as $field) {
            $data[$field] = filter_var($request->input($field, false), FILTER_VALIDATE_BOOLEAN);
        }

        $data = $this->normalizeConditionalFields($data);
        $reporte->update($data);

        return redirect()
            ->route('atencion_ciudadano')
            ->with('success', __('Reporte actualizado correctamente.'));
    }

    public function gestionar(Request $request, AtencionCiudadanoReporte $reporte)
    {
        $validator = Validator::make($request->all(), [
            'estado' => 'required|string|in:pendiente,en_proceso,resuelto,cerrado',
            'area_id' => 'nullable|exists:areas,id',
            'enviar_correo' => 'nullable|boolean',
            'comentario' => 'nullable|string',
            'correo_asunto' => 'required_if:enviar_correo,1|nullable|string|max:255',
            'correo_mensaje' => 'required_if:enviar_correo,1|nullable|string',
        ], [
            'estado.required' => 'El campo Estado es obligatorio.',
            'area_id.exists' => 'El departamento seleccionado no es válido.',
            'correo_asunto.required_if' => 'El asunto es obligatorio para enviar el correo.',
            'correo_mensaje.required_if' => 'El mensaje es obligatorio para enviar el correo.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'gestionReporte')
                ->withInput()
                ->with('open_gestion_modal', $reporte->id);
        }

        // Departamento responsable de la gestión.
        $areaAnteriorId = $reporte->area_id;
        $areaNuevoId = $request->input('area_id') ?: null;

        if ((string) $areaAnteriorId !== (string) $areaNuevoId) {
            $reporte->update(['area_id' => $areaNuevoId]);

            AtencionCiudadanoMensaje::create([
                'reporte_id' => $reporte->id,
                'tipo' => 'area',
                'area_anterior' => optional(AreasTicket::find($areaAnteriorId))->name,
                'area_nuevo' => optional(AreasTicket::find($areaNuevoId))->name,
                'enviado_por' => \Auth::id(),
            ]);
        }

        $estadoAnterior = $reporte->estado ?? 'pendiente';

        // Un reporte resuelto o cerrado no permite cambiar de estado.
        $estadoBloqueado = in_array($estadoAnterior, ['resuelto', 'cerrado']);
        $estadoNuevo = $estadoBloqueado ? $estadoAnterior : $request->input('estado');

        if (!$estadoBloqueado) {
            $reporte->update(['estado' => $estadoNuevo]);
        }

        if ($estadoAnterior !== $estadoNuevo) {
            AtencionCiudadanoMensaje::create([
                'reporte_id' => $reporte->id,
                'tipo' => 'estado',
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $estadoNuevo,
                'enviado_por' => \Auth::id(),
            ]);
        }

        $enviarCorreo = filter_var($request->input('enviar_correo', false), FILTER_VALIDATE_BOOLEAN);

        // Un reporte anónimo nunca envía correo, solo permite guardar comentarios.
        if ($reporte->anonimo) {
            $enviarCorreo = false;
        }

        if ($enviarCorreo) {
            if (empty($reporte->correo)) {
                return redirect()
                    ->route('atencion_ciudadano')
                    ->with('failed', __('El reporte no tiene un correo registrado para enviar el mensaje.'));
            }

            $data = [
                'reporte' => $reporte,
                'asunto' => $request->input('correo_asunto'),
                'cuerpo' => $request->input('correo_mensaje'),
            ];

            try {
                Mail::mailer('smtp_atencion2')->send('emails.atencion_ciudadano', $data, function ($message) use ($reporte, $data) {
                    $message->from(env('MAIL_FROM_ADDRESS_ATENCION2', 'atencion@rnp.hn'), env('MAIL_FROM_NAME_ATENCION2', config('app.name')))
                        ->to($reporte->correo)
                        ->subject($data['asunto']);
                });
            } catch (\Exception $e) {
                return redirect()
                    ->route('atencion_ciudadano')
                    ->with('failed', __('Estado actualizado, pero no se pudo enviar el correo: ') . $e->getMessage());
            }

            AtencionCiudadanoMensaje::create([
                'reporte_id' => $reporte->id,
                'tipo' => 'correo',
                'asunto' => $data['asunto'],
                'cuerpo' => $data['cuerpo'],
                'destinatario' => $reporte->correo,
                'enviado_por' => \Auth::id(),
            ]);

            return redirect()
                ->route('atencion_ciudadano')
                ->with('success', __('Estado actualizado y correo enviado correctamente.'));
        }

        // No se envía correo: se guarda el comentario como registro si se ingresó.
        $comentario = trim((string) $request->input('comentario'));

        if ($comentario !== '') {
            AtencionCiudadanoMensaje::create([
                'reporte_id' => $reporte->id,
                'tipo' => 'comentario',
                'cuerpo' => $comentario,
                'enviado_por' => \Auth::id(),
            ]);

            return redirect()
                ->route('atencion_ciudadano')
                ->with('success', __('Comentario guardado correctamente.'));
        }

        return redirect()
            ->route('atencion_ciudadano')
            ->with('success', __('Estado actualizado correctamente.'));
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

    private function normalizeConditionalFields(array $data)
    {
        if (!empty($data['anonimo'])) {
            $data['nombre_completo'] = null;
            $data['dni'] = null;
            $data['correo'] = null;
            $data['telefono'] = null;
            $data['sexo'] = null;
            $data['edad'] = null;
        }

        if (empty($data['perfil_otro'])) {
            $data['perfil_otro_texto'] = null;
        }

        return $data;
    }

    public function sendAtencionTicket(Request $request, $id)
    {
        $reporte = AtencionCiudadanoReporte::findOrFail($id);

        $ticket = new Ticket();
        $ticket->ticket_id = time();
        $ticket->dni = $reporte->dni;
        $ticket->name = $reporte->nombre_completo;
        $ticket->mobile_no = $reporte->telefono;
        $ticket->email = $reporte->correo;
        $ticket->category_id = null;
        $ticket->area_id = 1;
        $ticket->subject = $reporte->sede_lugar;
        $ticket->status = 2;
        $ticket->description = $reporte->descripcion;
        $ticket->type = "LiveChat";
        $ticket->is_ticket_assign_to_agent = "Assigned";
        $ticket->latitud = null;
        $ticket->longitud = null;
        $ticket->created_by = Auth::check() ? Auth::id() : UtilityFacades::creatorId();
        $ticket->attachments = "[]";
        $ticket->save();

        $ticket->ticket_id = $ticket->id;
        $ticket->save();

        $reporte->ticket_id = $ticket->id;
        $reporte->estado = "cerrado";
        $reporte->save();

        AtencionCiudadanoMensaje::create([
            'reporte_id' => $reporte->id,
            'tipo' => 'comentario',
            'cuerpo' => "Ticket generado No.: {$ticket->ticket_id}",
            'enviado_por' => Auth::id(),
        ]);

        return redirect()
            ->back()
            ->with('success', 'El ticket fue generado correctamente. Ticket No. '.$ticket->ticket_id);
    }
}
