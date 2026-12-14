<?php

namespace App\Http\Controllers;

use App\Events\TicketReply;
use App\Events\UpdateTicketStatus;
use App\Models\Category;
use App\Models\Conversion;
use App\Models\CustomField;
use App\Models\Priority;
use App\Models\StatusTicket;
use App\Models\AreasTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Workdo\TicketNumber\Entities\TicketNumber;
use App\Facades\UtilityFacades;
use App\Mail\SendEmailApp;
use Illuminate\Support\Facades\Mail;


class TicketConversionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (\Auth::user()->can('manage-ticket')) {
            $tikcettype = Ticket::getTicketTypes();
            $settings = UtilityFacades::getCompanyAllSettings();

            if (Auth::user()->hasRole('Admin') || Auth::user()->hasRole('Ticket_Auxiliar_SAC') || Auth::user()->hasRole('Ticket_Supervisor_SAC')) {
                $tickets = Ticket::with('getAgentDetails', 'getCategory', 'getPriority', 'getTicketCreatedBy');
            } elseif (Auth::user()->hasRole('customer')) {
                $tickets = Ticket::with('getAgentDetails', 'getCategory', 'getPriority', 'getTicketCreatedBy')->where('email', Auth::user()->email);
            } else {
                if (empty(UtilityFacades::getsettings('ticket_mode')) || UtilityFacades::getsettings('ticket_mode') == '0') {
                    // por departamento
                    $tickets = Ticket::with('getAgentDetails', 'getCategory', 'getPriority', 'getTicketCreatedBy')->where(function ($query) {
                        $query->where('area_id', Auth::user()->area_id);
                    });
                } else {
                // por agente
                    $tickets = Ticket::with('getAgentDetails', 'getCategory', 'getPriority', 'getTicketCreatedBy')->where(function ($query) {
                        $query->where('is_assign', Auth::user()->id)
                            ->orWhere('created_by', Auth::user()->id);
                    });
                }
            }


        

            if ($request->tikcettype != null) {
                if ($request->tikcettype == "Unassigned" || $request->tikcettype == "Assigned") {
                    $tickets->where('is_ticket_assign_to_agent', $request->tikcettype);
                } else {
                    $tickets->where('status', $request->tikcettype);
                }
            }

            if ($request->priority != null) {
                $tickets->where('priority', $request->priority);
            }

            if ($request->status != null) {
                $tickets->where('status', $request->status);
            }

            if ($request->area_id != null) {
                $tickets->where('area_id', $request->area_id);
            }

            if ($request->tags != null) {
                $tickets->whereRaw("FIND_IN_SET(?, tags_id)", [$request->tags]);
            }


            $perPage = 8;
            $page = $request->input('page');

            // si venimos con ?ticket_id=, ubicar la pagina donde esta ese ticket
            if (!$page && $request->ticket_id) {
                $before = (clone $tickets)->where('id', '>', $request->ticket_id)->count();
                $page = intdiv($before, $perPage) + 1;
            }

            $tickets = $tickets->orderBy('id', 'desc')->paginate($perPage, ['*'], 'page', $page)->withQueryString();

            $totalticket = $tickets->total();
            $tickets->getCollection()->transform(function ($ticket) {
                $latestMessage = $ticket->latestMessages($ticket->id);
                $unreadMessageCount = $ticket->unreadMessge($ticket->id)->count();
                $ticket->tag = $ticket->getTagsAttribute();
                $ticket->latest_message = $latestMessage;
                $ticket->unread = $unreadMessageCount;
                $ticket->ticket_id = $ticket->ticket_id;

                // 👉 AÑADIR COLOR DEL STATUS
                $ticket->color = $ticket->getStatus ? $ticket->getStatus->color : '#888';
                return $ticket;
            });

            if ($request->ajax()) {
                return response()->json([
                    'html' => view('admin.chats.ticket-items', compact('tickets'))->render(),
                    'pagination' => (string) $tickets->onEachSide(0)->links('admin.chats.ticket-pagination'),
                    'total' => $totalticket,
                ]);
            }
            $priorities = Priority::where('created_by', UtilityFacades::creatorId())->get();
            $areas = AreasTicket::where('created_by', UtilityFacades::creatorId())->get();
            $statusTickets = StatusTicket::where('created_by', UtilityFacades::creatorId())->get();

            return view('admin.chats.new-chat', compact('tickets', 'tikcettype', 'totalticket', 'settings', 'priorities', 'areas', 'statusTickets'));
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }


    public function getticketDetails($ticket_id)
    {


        $ticket = Ticket::with('conversions')->find($ticket_id);

        if ($ticket) {
            $conversions = Conversion::where('ticket_id', $ticket_id)->get();
            foreach ($conversions as $conversion) {

                $conversion = Conversion::find($conversion->id);
                $conversion->is_read = 1;
                $conversion->update();
            }
            $ticket->color = $ticket->getStatus ? $ticket->getStatus->color : '#888';


            $status = $ticket->status;
            $users = User::whereIn('type', ['agent', 'Ticket_Auxiliar_SAC', 'Ticket_Supervisor_SAC', 'Ticket_Apoyo_SAC'])->get();
            $categories = Category::where('created_by', UtilityFacades::creatorId())->get();
            $categoryTree = UtilityFacades::buildCategoryTree($categories);
            $priorities = Priority::where('created_by', UtilityFacades::creatorId())->get();
            $areas = AreasTicket::where('created_by', UtilityFacades::creatorId())->get();
            $tikcettype = Ticket::getTicketTypes();
            $customFields = CustomField::where('id', '>', '7')->get();
            $settings = UtilityFacades::getCompanyAllSettings();

            $ticketNumber = $ticket->ticket_id;

            $tickethtml = view('admin.chats.new-chat-messge', compact('ticket', 'users', 'categoryTree', 'priorities', 'areas', 'tikcettype', 'customFields', 'settings'))->render();


            $response = [
                'tickethtml' => $tickethtml,
                'status' => $status,
                'unread_message_count' => $ticket->unreadMessge($ticket_id)->count(),
                'tag' => $ticket->getTagsAttribute(),
                'ticketNumber' => $ticketNumber,
                'currentTicket' => $ticket,
                'encryptedTicketId' => encrypt($ticket->ticket_id),
            ];
            return json_encode($response);
        } else {
            $response['status'] = 'error';
            $response['message'] = __('Ticket not found');
            return $response;
        }
    }

    public function statusChange(Request $request, $id)
    {
        $user = Auth::user();
        if (\Auth::user()->can('edit-ticket')) { 
            $status = $request->status;
            $ticket = Ticket::find($id);
            $detalle = Conversion::where('ticket_id', $ticket->ticket_id)->first();
            $estado = StatusTicket::where('id', $request->status)->first();

            if ($ticket->category_id == null && $status == 4) {
                $data['status'] = 'error';
                $data['message'] = __('Debe asignar una categoria al Ticket.');
                return $data;
            }

            //die($detalle);
            $settings = UtilityFacades::getCompanyAllSettings();
            if ($ticket) {
                $conversion = new Conversion();
                $conversion->sender = Auth::user()->id;
                $conversion->ticket_id = $ticket->ticket_id;
                $conversion->description = "Estado anterior: ".$ticket->getStatus->name. " - Nuevo estado: ".$estado->name;
                $conversion->created_by = Auth::user()->id;
                $conversion->area_id = Auth::user()->area_id;
                $conversion->save();

                $ticket->status = $status;
                $ticket->fecha_ult_mov = now();
                $ticket->user_ult_mov = Auth::user()->id;

                // 4 Atendido (Cerrado)
                if ($status == 4) {
                    $ticket->reslove_at = now();
                }
                $ticket->save();
                event(new UpdateTicketStatus($ticket, $request));
                if ($status == 4) {
                    // 4 Atendido (Cerrado)
                    // Send Email To The Ticket User
                    $error_msg = '';
                    $ticket->reslove_at = now();
                    UtilityFacades::sendTicketEmail('Ticket Cerrado', $settings, $ticket, $ticket, $error_msg);
                }

                $color = $ticket->getStatus ? $ticket->getStatus->color : '#888';
            
                return response()->json([
                    'success' => true,
                    'message' => 'El estado del ticket cambió exitosamente.',
                    'color' => $color,
                    'converstation' => $conversion,
                    'new_message' => $conversion->description ?? '',
                    'timestamp' => $conversion->replyBy()->name ." - ".\Carbon\Carbon::parse($conversion->created_at)
                                    ->timezone('America/Tegucigalpa')
                                    ->locale('es')
                                    ->translatedFormat('l h:ia'),
                    'sender_name' => $conversion->replyBy()->name,
                    'attachments' => json_decode($conversion->attachments),
                    'baseUrl' => env('APP_URL'),
                ]);

                /*$data['status'] = 'success';
                $data['message'] = __('El estado del ticket cambió exitosamente.');
                return $data;*/
            } else {
                $data['status'] = 'error';
                $data['message'] = __('Ticket no encontrado');
                return $data;
            }
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Permission Denied.');
            return $data;
        }
    }


    public function replystore(Request $request, $ticket_id)
    {
        $user = Auth::user();

            $ticket = Ticket::find($ticket_id);
            $description = $request->reply_description;

            if ($ticket) {
                if ($description !== null || $request->hasfile('reply_attachments')) {
                        if ($request->hasfile('reply_attachments')) {
                            $validation['reply_attachments.*'] = 'mimes:zip,rar,jpeg,jpg,png,gif,svg,pdf,txt,doc,docx,application/octet-stream,audio/mpeg,mpga,mp3,wav|max:204800';
                            $this->validate($request, $validation);
                        }

                        $conversion = new Conversion();
                        $conversion->sender = isset($user) ? $user->id : 'user';
                        $conversion->ticket_id = $ticket->id;
                        $conversion->description = $request->reply_description;
                        $conversion->created_by = Auth::user()->id;
                        $conversion->area_id = Auth::user()->area_id;

                        if ($request->hasfile('reply_attachments')) {
                            $attachment = $this->handleFileUpload($request, $ticket);
                            if (isset($attachment['status']) && $attachment['status'] == 'error') {
                                return response()->json([
                                    'status' => 'error',
                                    'message' => $attachment['message'],
                                ]);
                            }
                            $conversion->attachments = isset($attachment) ? json_encode($attachment) : '';
                        }

                        $conversion->save();

                        //Conversion::change_status($ticket_id);

                        event(new TicketReply($conversion, $request));
                        $settings = UtilityFacades::getCompanyAllSettings();
                        // Manage Pusher
                        UtilityFacades::manageAdminToFrontPusher($conversion, $ticket);

                        // **Email Notifications**
                        $error_msg = '';
                        if ($ticket->type != 'Mail') {
                            UtilityFacades::sendTicketEmail('Responder correo al Usuario', $settings, $ticket, $request, $error_msg);
                        }

                        return response()->json([
                            'converstation' => $conversion,
                            'new_message' => $conversion->description ?? '',
                            'timestamp' => $conversion->replyBy()->name ." - ".\Carbon\Carbon::parse($conversion->created_at)
                                            ->timezone('America/Tegucigalpa')
                                            ->locale('es')
                                            ->translatedFormat('l h:ia'),
                            'sender_name' => $conversion->replyBy()->name,
                            'attachments' => json_decode($conversion->attachments),
                            'baseUrl' => env('APP_URL'),
                        ]);
                    
                }
            } else {
                $data['status'] = 'error';
                $data['message'] = __('Ticket Not Found.');
                return $data;
            }
    }


    // Handle File Uploading
    protected function handleFileUpload(Request $request, $ticket)
    {
        $data = [];
        $errors = [];
        if ($request->hasfile('reply_attachments')) {
            foreach ($request->file('reply_attachments') as $file) {
                $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $ext = $file->getClientOriginalExtension();
                $filenameToStore = $fileName . '_' . time() . '.' . $ext;

                $dir = 'tickets/' . $ticket->ticket_id;
                $path = UtilityFacades::multipleFileUpload($file, 'reply_attachments', $filenameToStore, $dir);

                if ($path['flag'] == 1) {
                    $data[] = $path['url'];
                } elseif ($path['flag'] == 0) {
                    $errors['status'] = 'error';
                    $errors['message'] = __($path['msg']);
                    return $errors;
                }
            }
        }

        return $data;
    }

    public function ticketNote(Request $request, $ticketId)
    {
        if (\Auth::user()->can('create-ticketnote')) {
            $ticket = Ticket::where('id', $ticketId)->first();
            if ($ticket) {
                $settings =  UtilityFacades::getCompanyAllSettings();
                return view('admin.chats.private-note', compact('ticket', 'settings'));
            } else {
                return response()->json(['error' => __('Ticket Not Found.')], 401);
            }
        } else {
            return response()->json(['error' => __('Permission Denied.')], 401);
        }
    }

    public function ticketNoteStore(Request $request, $ticketId)
    {
        if (\Auth::user()->can('create-ticketnote')) {
            $ticket = Ticket::where('id', $ticketId)->first();
            if ($ticket) {
                $ticket->note = $request->ticketPrivatnote ?? '';
                $ticket->save();
                return response()->json([
                    'status' => true,
                    'message' => __('Private Note Save Successfully.')
                ]);
            } else {
                return response()->json([
                    'status' => false,
                    'message' => __('Ticket Not Found.')
                ]);
            }
        } else {
            return response()->json([
                'status' => false,
                'message' => __('Permission Denied.')
            ]);
        }
    }

    public function assignChange(Request $request, $id)
    {
        $assign = $request->assign;
        $ticket = Ticket::find($id);
        if ($ticket) {
            $ticket->is_assign = $assign;
            // $ticket->type = "Assigned";
            $ticket->is_ticket_assign_to_agent = "Assigned";
            $ticket->save();
            $data['status'] = 'success';
            $data['message'] = __('Asignación de ticket exitoso.');
            return $data;
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return $data;
        }
    }


    public function categoryChange(Request $request, $id)
    {

        $category = $request->category;
        $ticket = Ticket::find($id);
        if ($ticket) {

            if ($ticket->category_id == null) {
                $descri = "Categoría asignada: ".Category::where('id', $category)->first()->name;
            } else {
                $descri = "Categoría anterior: ".$ticket->getCategory->name. " - Nueva categoría: ".Category::where('id', $category)->first()->name;
            }

            $ticket->category_id = $category;
            $ticket->fecha_ult_mov = now();
            $ticket->user_ult_mov = Auth::user()->id;
            // Solo actualizar status si category_id y priority NO están vacíos
            if ($ticket->status == 1 && !empty($ticket->category_id)) {
                $ticket->status = 2;
            }
            $ticket->save();

            // Registro de Log
            $conversion = new Conversion();
            $conversion->sender = Auth::user()->id;
            $conversion->ticket_id = $ticket->ticket_id;
            $conversion->description = $descri;
            $conversion->created_by = Auth::user()->id;
            $conversion->area_id = Auth::user()->area_id;
            $conversion->save();

            $color = $ticket->getStatus ? $ticket->getStatus->color : '#888';
            
            return response()->json([
                'success' => true,
                'message' => 'Cambio de categoría de ticket exitoso.',
                'color' => $color,
                'converstation' => $conversion,
                'new_message' => $conversion->description ?? '',
                'timestamp' => $conversion->replyBy()->name ." - ".\Carbon\Carbon::parse($conversion->created_at)
                                ->timezone('America/Tegucigalpa')
                                ->locale('es')
                                ->translatedFormat('l h:ia'),
                'sender_name' => $conversion->replyBy()->name,
                'attachments' => json_decode($conversion->attachments),
                'baseUrl' => env('APP_URL'),
            ]);

            /*$data['status'] = 'success';
            $data['message'] = __('Cambio de categoría de ticket exitoso.');
            return $data;*/
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return $data;
        }
    }

    public function priorityChange(Request $request, $id)
    {
        $priority = $request->priority;
        $ticket = Ticket::find($id);
        if ($ticket) {

            $ticket->priority = $priority;
            $ticket->fecha_ult_mov = now();
            $ticket->user_ult_mov = Auth::user()->id;
            // Solo actualizar status si category_id y priority NO están vacíos
            if ($ticket->status == 1 && !empty($ticket->category_id)) {
                $ticket->status = 2;
            }
            $ticket->save();

            $data['status'] = 'success';
            $data['message'] = __('Cambio de prioridad de ticket exitoso.');
            return $data;
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return $data;
        }
    }

    public function areaChange(Request $request, $id)
    {
        $area = $request->area;
        $ticket = Ticket::find($id);
        $detalle = Conversion::where('ticket_id', $ticket->ticket_id)->first();
        $AreasTicket = AreasTicket::where('id', $request->area)->first();
        
        if ($ticket->category_id == null) {
            $data['status'] = 'error';
            $data['message'] = __('Debe asignar una categoria al Ticket.');
            return $data;
        }

        if ($ticket) {

            $conversion = new Conversion();
            $conversion->sender = Auth::user()->id;
            $conversion->ticket_id = $ticket->ticket_id;
            $conversion->description = "Area anterior: ".$ticket->getArea->name. " - Nueva area: ".$AreasTicket->name;
            $conversion->created_by = Auth::user()->id;
            $conversion->area_id = $request->area;
            $conversion->save();

            $ticket->area_id = $area;
            if ($area == 1) {
                $ticket->status = 5;
            } else {
                $ticket->status = 3;
            }
                        
            $ticket->fecha_ult_mov = now();
            $ticket->user_ult_mov = Auth::user()->id;
            $ticket->save();

            $color = $ticket->getStatus ? $ticket->getStatus->color : '#888';

            if (env('WA_SEND') && $area != 1 ) {
                self::sendWhatsAppMedia($area, $ticket->ticket_id);
            }
            
            return response()->json([
                'success' => true,
                'status' => 'success',
                'message' => 'Area del ticket cambiada con éxito.',
                'color' => $color,
                'converstation' => $conversion,
                'new_message' => $conversion->description ?? '',
                'timestamp' => $conversion->replyBy()->name ." - ".\Carbon\Carbon::parse($conversion->created_at)
                                ->timezone('America/Tegucigalpa')
                                ->locale('es')
                                ->translatedFormat('l h:ia'),
                'sender_name' => $conversion->replyBy()->name,
                'attachments' => json_decode($conversion->attachments),
                'baseUrl' => env('APP_URL'),
            ]);

            /*$data['status'] = 'success';
            $data['message'] = __('Area del ticket cambiada con éxito.');
            return $data;*/
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return $data;
        }
    }

    // ticket name change

    public function ticketnameChange(Request $request, $id)
    {
        $ticket = Ticket::find($id);

        if ($ticket) {
            $validation = [
                'name' => 'required|string|max:255',
            ];

            $validator = Validator::make($request->all(), $validation);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('name')
                ]);
            }

            $ticket->name = $request->name;
            $ticket->fecha_ult_mov = now();
            $ticket->user_ult_mov = Auth::user()->id;
            $ticket->save();

            $data['status'] = 'success';
            $data['message'] = __('Ticket name changed successfully.');
            return response()->json($data);
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return response()->json($data);
        }
    }

    public function ticketdniChange(Request $request, $id)
    {
        $ticket = Ticket::find($id);

        if ($ticket) {
            $validation = [
                'dni' => 'required|string|max:14',
            ];

            $validator = Validator::make($request->all(), $validation);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('dni')
                ]);
            }

            $ticket->dni = $request->dni;
            $ticket->fecha_ult_mov = now();
            $ticket->user_ult_mov = Auth::user()->id;
            $ticket->save();

            $data['status'] = 'success';
            $data['message'] = __('DNI del ticket actualizado con éxito.');
            return response()->json($data);
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return response()->json($data);
        }
    }

    // ticket email send view
    public function ticketemailSend(Request $request, $id)
    {
        $email = $request->email;
        $ticket_id = $request->ticket_id;
        $ticket = Ticket::where('ticket_id', $ticket_id)->first();
        $detalle = Conversion::where('ticket_id', $ticket->ticket_id)->first();
        
        $view           =   view('admin.chats.email-send', compact('email', 'ticket', 'detalle'));
        return ['html' => $view->render(), 'email' => $email];
    }

    public function sendEmail(Request $request)
    {
        $request->validate([
            'email'   => 'required|email',
            'subject' => 'required|string',
            'message' => 'required|string',
        ]);
    
        $payload = [
            'clientEmail' => $request->email,
            'ccemail'     => '',
            'bccemail'    => '',
            'subject'     => $request->subject,
            'body'        => $request->message,
            'image'       => '',
            'tipomail'       => 'atencion'
        ];
    
        $curl = curl_init();
    
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://app.rnp.hn/api/sendmail',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'X-API-KEY: b94672ce18bf36dc0e302d72f34ae217',
                'Content-Type: application/json',
                'Accept: application/json'
            ],
        ]);
    
        $response = curl_exec($curl);
        
        //die($response);
    
        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo enviar el correo'
            ]);
        }
        
        // Buscar el ticket
        $ticket = Ticket::where('ticket_id', $request->ticket_id)->first();
        
        $conversion = new Conversion();
        $conversion->sender = Auth::user()->id;
        $conversion->ticket_id = $ticket->ticket_id;
        $conversion->description = "Respuesta por correo: <br>".$request->message;
        $conversion->created_by = Auth::user()->id;
        $conversion->area_id = $ticket->area_id;
        $conversion->save();

        $color = $ticket->getStatus ? $ticket->getStatus->color : '#888';

        
        return response()->json([
            'success' => true,
            'message' => 'Correo enviado correctamente',
            'color' => $color,
            'converstation' => $conversion,
            'new_message' => $conversion->description ?? '',
            'timestamp' => $conversion->replyBy()->name ." - ".\Carbon\Carbon::parse($conversion->created_at)
                            ->timezone('America/Tegucigalpa')
                            ->locale('es')
                            ->translatedFormat('l h:ia'),
            'sender_name' => $conversion->replyBy()->name,
            'attachments' => json_decode($conversion->attachments),
            'baseUrl' => env('APP_URL'),
        ]);

    
        //return back()->with('success', 'Correo enviado correctamente');
    }



    // ticket email change
    public function ticketemailChange(Request $request, $id)
    {
        $ticket = Ticket::find($id);

        if ($ticket) {
            $validation = [
                'email' => 'required|string|email|max:255',
            ];

            $validator = Validator::make($request->all(), $validation);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('email')
                ]);
            }
            $ticket->email = $request->email;
            $ticket->fecha_ult_mov = now();
            $ticket->user_ult_mov = Auth::user()->id;
            $ticket->save();
            $data['status'] = 'success';
            $data['message'] = __('Ticket email change successfully.');
            return response()->json($data);
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return response()->json($data);
        }
    }


    // ticket subject change

    public function ticketsubChange(Request $request, $id)
    {

        die("Prueba");
        $ticket = Ticket::find($id);

        if ($ticket) {
            $validation = [
                'subject' => 'required|string|max:255',
            ];

            $validator = Validator::make($request->all(), $validation);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('subject')
                ]);
            }
            $ticket->subject = $request->subject;
            $ticket->save();
            $data['status'] = 'success';
            $data['message'] = __('Ticket subject change successfully.');
            return response()->json($data);
        } else {
            $data['status'] = 'error';
            $data['message'] = __('Ticket not found');
            return response()->json($data);
        }
    }

    public function readmessge($ticket_id)
    {

        $ticket = Ticket::with('conversions')->find($ticket_id);
        if ($ticket) {
            $conversions = Conversion::where('ticket_id', $ticket_id)->get();
            foreach ($conversions as $conversion) {

                $conversion = Conversion::find($conversion->id);
                $conversion->is_read = 1;
                $conversion->update();
            }
            return true;
        } else {
            $response['status'] = 'error';
            $response['message'] = __('Ticket not found');
            return $response;
        }
    }

    // getMessge

    public function getMessage()
    {
        $cookie_val = json_decode($_COOKIE['ticket_user']);
        $ticket_id = $cookie_val->id;
        $settings =  UtilityFacades::getCompanyAllSettings();
        $my_id = 'user';

        $ticket = Ticket::find($ticket_id);

        if ($ticket) {

            // Make read all unread message
            // Conversion::where(
            //     [
            //         'ticket_id' => $ticket_id,
            //         'sender' => $my_id,
            //     ]
            // )->update(['is_read' => 1]);
            Conversion::where([
                'ticket_id' => $ticket_id,
                'sender' => $my_id,
            ])->latest()->first()?->update(['is_read' => 0]);

            Conversion::where(
                [
                    'ticket_id' => $ticket_id,
                    'sender' => '1',
                ]
            )->update(['is_read' => 1]);


            // Get all message from selected user
            if ($ticket->is_assign == null) {
                $messages = Conversion::where(
                    function ($query) use ($ticket_id, $my_id) {
                        $query->where('ticket_id', $ticket_id)->where('sender', $my_id);
                    }
                )->oRwhere(
                        function ($query) use ($ticket_id, $my_id) {
                            $query->where('ticket_id', $ticket_id)->where('sender', '1');
                        }
                    )->get();
            } else {
                $messages = Conversion::where(function ($query) use ($ticket_id, $my_id) {
                    $query->where('ticket_id', $ticket_id)->where('sender', $my_id);
                })
                    ->orWhere(function ($query) use ($ticket_id, $ticket) {
                        $query->where('ticket_id', $ticket_id)->where('sender', $ticket->is_assign);
                    })
                    ->oRwhere(
                        function ($query) use ($ticket_id, $my_id) {
                            $query->where('ticket_id', $ticket_id)->where('sender', '1');
                        }
                    )
                    ->get();
            }


            return view('admin.chats.floating_message', ['messages' => $messages, 'settings' => $settings, 'ticket' => $ticket]);
        } else {
            return redirect()->back() - with('error', 'Ticket Not found!');
        }
    }

    public function sendFloatingMessage(Request $request)
    {

        $cookie_val = json_decode($_COOKIE['ticket_user']);

        $ticket_id = empty($_COOKIE['ticket_user']) ? 0 : $cookie_val->id;
        $message = $request->message;

        $ticket = Ticket::find($ticket_id);

        if ($ticket) {
            if ($message != null) {
                $conversion = new Conversion();
                $conversion->sender = 'user';
                $conversion->ticket_id = $ticket_id;
                $conversion->description = $message;
                $conversion->is_read = 0;
                $conversion->save();
            }

            if ($ticket) {
                $ticket->status = 1;
                $ticket->update();
            }
            $settings = getCompanyAllSettings();

            // pusher
            manageFrontToAdminPusher($conversion, $ticket);

            return true;
        }
    }

    public function ticketcustomfield($id)
    {
        
        if (\Auth::user()->can('edit-customfield')) {
            $ticket = Ticket::find($id);
            if ($ticket) {
                $customFields = CustomField::where('id', '>', '7')->get();
                return view('admin.customFields.conversationformBuilder', compact('ticket', 'customFields'));
            } else {
                return redirect()->back()->with('error', 'Ticket Not Found.');
            }
        } else {
            return response()->json(['error' => __('Permission Denied.')], 401);
        }
    }

    public function ticketcustomfieldUpdate(Request $request, $ticket_id)
    {
        $ticket = Ticket::find($ticket_id);
        if ($ticket) {
            CustomField::saveData($ticket, $request->customField);
            return response()->json([
                'status' => true,
                'message' => __('Customfield Updated Successfully.')
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => __('Ticket Not Found.')
            ]);
        }
    }


    public function sendWhatsAppMedia($area_id, $ticket_id)
    {
        $caption = "📣 *Alertas RNP*\n"
                . "Le informamos  que se le ha asignado una nueva gestión en el SAC.\n"
                . "Ticket N.° *" . $ticket_id . "*\n\n"
                . "Le invitamos a ingresar a la plataforma 👉 https://app.rnp.hn para revisarla y darle atención a la brevedad.\n\n"
                . "⚠️ *Por favor no contestar este mensaje.*\n\n"
                . "> _Registro Nacional de las Personas_\n"
                . "> _Juntos Somos Patria._";

        $wa_api_key = env('WA_APIKEY');
        $urlPublica = 'https://app.rnp.hn/storage/app/app-logo/foto_rnp.jpg';
        $endpoint   = env('WA_SERVER') . "/api/send-media";

        // 1️⃣ Obtener usuarios por área
        $users = User::where('area_id', $area_id)
                    ->whereNotNull('phone')
                    ->get(['id', 'phone']);

        if ($users->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No hay usuarios con número de teléfono en esta área'
            ]);
        }

        $results = [];

        // 2️⃣ Enviar mensaje a cada usuario
        foreach ($users as $user) {

            $body = [
                "api_key" => $wa_api_key,
                "receiver" => '504'.$user->phone,
                "data" => [
                    "url" => $urlPublica,
                    "media_type" => "image",
                    "caption" => $caption
                ]
            ];

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $endpoint,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode($body),
                CURLOPT_HTTPHEADER => [
                    "Accept: */*",
                    "Content-Type: application/json",
                ],
            ]);

            $response = curl_exec($curl);
            $error    = curl_error($curl);
            curl_close($curl);

            $results[] = [
                'user_id' => $user->id,
                'phone'   => $user->phone,
                'success' => $error ? false : true,
                'error'   => $error,
                'response'=> $response
            ];
        }

        return response()->json([
            'success' => true,
            'total'   => count($results),
            'results' => $results
        ]);
    }

}
