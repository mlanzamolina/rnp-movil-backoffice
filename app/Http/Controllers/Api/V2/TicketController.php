<?php

namespace App\Http\Controllers\Api\V2;

use App\Facades\UtilityFacades;
use App\Http\Controllers\Controller;
use App\Mail\SendCloseTicket;
use App\Mail\SendTicketAdminReply;
use App\Models\Category;
use App\Models\Conversion;
use App\Models\CustomField;
use App\Models\StatusTicket;
use App\Models\Ticket;
use App\Traits\ApiResponser;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Tickets de soporte creados desde la app (nivel B; catálogos nivel C).
 *
 * Módulo heredado del sistema de tickets: conserva su envelope
 * { status, message, data } y sus errores de negocio con HTTP 200 y status 0.
 */
class TicketController extends Controller
{
    use ApiResponser;

    private const ADJUNTOS = 'mimes:zip,rar,jpeg,jpg,png,gif,svg,pdf,txt,doc,docx,application/octet-stream,audio/mpeg,mpga,mp3,wav|max:204800';

    public function categorias(): JsonResponse
    {
        $categorias = Category::select('id', 'name', 'parent_id', 'color')->orderBy('id', 'desc')->get();
        $categorias->each(function ($categoria) use ($categorias) {
            $categoria->parent_name = $categorias->firstWhere('id', $categoria->parent_id)?->name;
        });

        return $this->success(['category' => $categorias]);
    }

    public function estados(): JsonResponse
    {
        return $this->success(['status' => StatusTicket::select('id', 'name', 'color')->orderBy('id', 'desc')->get()]);
    }

    /** Primeros 10 tickets, 10 por estado y porcentajes del día. Filtros: search, period. */
    public function listar(Request $request): JsonResponse
    {
        $query = Ticket::query()
            ->select('tickets.id', 'tickets.ticket_id', 'tickets.name', 'tickets.email', 'tickets.is_assign', 'categories.name as category', 'categories.color as color', 'tickets.subject', 'tickets.status', 'tickets.description', 'tickets.mobile_no', 'tickets.note', 'tickets.attachments')
            ->join('categories', 'categories.id', '=', 'tickets.category_id');

        if ($request->filled('search')) {
            $buscar = $request->input('search');
            $query->where(fn ($q) => $q->where('tickets.name', 'like', "%{$buscar}%")->orWhere('tickets.ticket_id', 'like', "%{$buscar}%"));
        }

        $periodo = (string) $request->input('period');
        $dias = ['today' => 1, 'week' => 7, 'month' => 30][$periodo] ?? null;
        if ($dias !== null) {
            $query->whereDate('tickets.created_at', '>', Carbon::now()->subDays($dias)->toDateString());
        }
        $estado = ['progress' => 'In Progress', 'closed' => 'Closed', 'hold' => 'On Hold'][$periodo] ?? null;
        if ($estado !== null) {
            $query->where('tickets.status', $estado);
        }

        $tickets = $query->get()->each(function ($ticket) {
            $ticket->attachments = array_values(json_decode((string) $ticket->attachments, true) ?: []);
        });
        $porEstado = fn (string $estado) => $tickets->where('status', $estado)->take(10)->values()->all();

        $nuevos = Ticket::whereDate('created_at', Carbon::today())->count();
        $abiertos = Ticket::whereIn('status', ['On Hold', 'In Progress'])->count();
        $cerrados = Ticket::where('status', 'Closed')->count();
        $total = $nuevos + $abiertos + $cerrados;
        if ($total !== 0) {
            [$nuevos, $abiertos, $cerrados] = [round(100 * $nuevos / $total), round(100 * $abiertos / $total), round(100 * $cerrados / $total)];
        }

        return $this->success([
            'status' => [
                ['status' => 'New Ticket', 'ticket' => $porEstado('New Ticket')],
                ['status' => 'In Progress', 'ticket' => $porEstado('In Progress')],
                ['status' => 'On Hold', 'ticket' => $porEstado('On Hold')],
                ['status' => 'Resolved', 'ticket' => $porEstado('Resolved')],
                ['status' => 'Closed', 'ticket' => $porEstado('Closed')],
            ],
            'ticket' => $tickets->take(10)->values(),
            'analytics' => ['new_ticket' => $nuevos, 'open_ticket' => $abiertos, 'close_ticket' => $cerrados],
        ]);
    }

    public function crear(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|max:14',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'description' => 'required',
            'mobile_no' => 'required',
            'latitud' => 'required|string|max:255',
            'longitud' => 'required|string|max:255',
        ]);
        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 200);
        }

        $ticket = Ticket::create(array_merge($request->all(), [
            'created_by' => 1,
            'ticket_id' => 0,
            'is_assign' => 0,
            'status' => 1,
            'area_id' => 1,
            'type' => 'RNPMovil',
            'is_ticket_assign_to_agent' => 'Unassigned',
        ]));
        $ticket->ticket_id = $ticket->id;
        $ticket->save();

        // Adjunto opcional: una imagen en Base64 (con o sin prefijo data:image/...).
        if ($request->filled('attachments')) {
            $imagen = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $request->input('attachments')));
            if ($imagen === false) {
                return $this->error([], 'Base64 inválido', 200);
            }

            $carpeta = 'tickets/' . $ticket->ticket_id;
            $ruta = storage_path('app/' . $carpeta);
            if (!is_dir($ruta)) {
                mkdir($ruta, 0755, true);
            }
            $archivo = uniqid() . '.png';
            file_put_contents($ruta . '/' . $archivo, $imagen);

            $ticket->attachments = json_encode(['storage/app/' . $carpeta . '/' . $archivo]);
            $ticket->save();
        }

        try {
            UtilityFacades::manageCreateTicketPusher($ticket);
        } catch (Throwable $e) {
            report($e); // la notificación es de mejor esfuerzo
        }

        return $this->success(['ticket' => $ticket]);
    }

    public function actualizar(Request $request): JsonResponse
    {
        $reglas = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'category_id' => 'required|numeric',
            'is_assign' => 'required|numeric',
            'subject' => 'required|string|max:255',
            'status' => 'required',
            'description' => 'required',
            'mobile_no' => 'nullable|regex:/^\+\d{1,3}\d{9,13}$/',
        ];
        if ($request->hasFile('attachments')) {
            $reglas['attachments.*'] = self::ADJUNTOS;
        }
        $validator = Validator::make($request->all(), $reglas);
        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 200);
        }

        $ticket = Ticket::find($request->input('id'));
        if (!$ticket) {
            return $this->error(['ticket' => null], 'Ticket does not exist', 200);
        }

        $datos = $request->all();
        $datos['attachments'] = json_encode($this->guardarAdjuntos($request, 'attachments', $ticket->ticket_id));
        $ticket->update($datos);
        CustomField::saveData($ticket, $request->input('custom_field'));

        if ($ticket->status == 'Closed') {
            try {
                Mail::to($ticket->email)->send(new SendCloseTicket($ticket));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $this->success(['ticket' => $ticket]);
    }

    public function eliminar(Request $request): JsonResponse
    {
        $ticket = Ticket::find($request->input('id'));
        if (!$ticket) {
            return $this->error([], 'Ticket does not exist', 200);
        }

        $ticket->delete();

        return $this->success(['ticket' => []]);
    }

    /** Detalle del ticket con su conversación. */
    public function abrir(Request $request): JsonResponse
    {
        $ticket = Ticket::find($request->input('id'));
        if (!$ticket) {
            return $this->error([], 'Ticket does not exist', 200);
        }

        $conversacion = [];
        foreach ($ticket->conversions as $mensaje) {
            $conversacion[] = [
                'id' => $mensaje->id ?? '',
                'ticket_id' => $mensaje->ticket_id,
                'description' => $mensaje->description,
                'attachments' => array_values(json_decode((string) $mensaje->attachments, true) ?: []),
                'email' => $ticket->email,
            ];
        }

        return $this->success([
            'ticket' => [
                'id' => $ticket->id ?? '',
                'ticket_id' => $ticket->ticket_id,
                'name' => $ticket->name,
                'email' => $ticket->email,
                'mobile_no' => $ticket->mobile_no,
                'category' => $ticket->getCategory?->name,
                'color' => $ticket->getCategory?->color,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'description' => $ticket->description,
                'attachments' => array_values(json_decode((string) $ticket->attachments, true) ?: []),
                'note' => $ticket->note,
            ],
            'conversion' => $conversacion,
        ]);
    }

    /** Respuesta de un agente. Requiere usuario autenticado con permiso "ticket reply". */
    public function responder(Request $request): JsonResponse
    {
        $usuario = Auth::user();
        if (!$usuario || !$usuario->isAbleTo('ticket reply')) {
            return $this->error([], 'User does not exist', 200);
        }

        $ticket = Ticket::find($request->input('ticket_id'));
        if (!$ticket) {
            return $this->error([], 'Ticket does not exist', 200);
        }

        $reglas = ['reply_description' => 'required'];
        if ($request->hasFile('reply_attachments')) {
            $reglas['reply_attachments.*'] = self::ADJUNTOS;
        }
        $validator = Validator::make($request->all(), $reglas);
        if ($validator->fails()) {
            return $this->error([], $validator->errors()->first(), 200);
        }

        $respuesta = Conversion::create([
            'sender' => $usuario->id,
            'ticket_id' => $ticket->id,
            'description' => $request->input('reply_description'),
            'attachments' => json_encode($this->guardarAdjuntos($request, 'reply_attachments', $ticket->id)),
        ]);

        try {
            Mail::to($ticket->email)->send(new SendTicketAdminReply($ticket, $respuesta));
        } catch (Throwable $e) {
            report($e);
        }

        return $this->success(['replay' => $respuesta]);
    }

    /** @return string[] URLs de los archivos subidos en el campo indicado. */
    private function guardarAdjuntos(Request $request, string $campo, $carpetaTicket): array
    {
        $urls = [];
        foreach (Arr::wrap($request->file($campo)) as $archivo) {
            $nombre = pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME)
                . '_' . time() . '.' . $archivo->getClientOriginalExtension();
            $subida = multipleFileUpload($archivo, $campo, $nombre, 'tickets/' . $carpetaTicket);
            if (($subida['flag'] ?? 0) == 1) {
                $urls[] = $subida['url'];
            }
        }

        return $urls;
    }
}
