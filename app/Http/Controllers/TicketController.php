<?php

namespace App\Http\Controllers;

use App\Events\CreateTicket;
use App\Events\DestroyTicket;
use App\Events\UpdateTicket;
use App\Models\Category;
use App\Models\CustomField;
use App\Mail\SendCloseTicket;
use App\Mail\SendTicket;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Utility;
use App\Models\UserCatgory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use App\Exports\TicketsExport;
use App\Models\Conversion;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Priority;
use App\Models\StatusTicket;
use App\Models\AreasTicket;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Exception;
use App\Facades\UtilityFacades;


class TicketController extends Controller
{

    public function __construct()
    {
        $this->middleware('2fa');
    }

    public function create()
    {
        if (\Auth::user()->can('create-ticket')) {
            $customFields = CustomField::where('id', '>', '7')->get();
            $categories = Category::where('created_by', UtilityFacades::creatorId())->get();
            $categoryTree = UtilityFacades::buildCategoryTree($categories);
            $priorities = Priority::where('created_by', UtilityFacades::creatorId())->get();
            $statusTickets = StatusTicket::where('created_by', UtilityFacades::creatorId())->get();
            $settings = UtilityFacades::getCompanyAllSettings();
            $users = User::whereIn('type', ['agent', 'Ticket_Auxiliar_SAC', 'Ticket_Supervisor_SAC', 'Ticket_Apoyo_SAC'])->get();
            $areas = AreasTicket::get();
            $ticket = null;
            return view('admin.tickets.create', compact('categories', 'areas', 'customFields', 'priorities', 'settings', 'categoryTree', 'ticket', 'users', 'statusTickets'));
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }
    public function store(Request $request)
    {
        if (\Auth::user()->can('create-ticket')) {
            $validation = [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255',
                'category' => 'required',
                'subject' => 'required|string|max:255',
                'description' => 'required',
                'type' => 'required',
            ];

            $this->validate($request, $validation);

            $cadena = $request->dni;
            $dni_sin_guion = str_replace("-", "", $cadena);

            $ticket = new Ticket();
            // Obtener el último ticket_id de la tabla
            //$lastTicketId = Ticket::max('id'); // devuelve NULL si no hay registros
            //$ticket->ticket_id = $lastTicketId ? $lastTicketId + 1 : 1; // si no hay registros empieza en 1
           // $ticket->ticket_id = time();
            $ticket->ticket_id = time();
            $ticket->dni = $dni_sin_guion;
            $ticket->name = $request->name;
            $ticket->mobile_no = $request->mobile_no;
            $ticket->email = $request->email;
            $ticket->category_id = $request->category;
            if (empty(UtilityFacades::getsettings('ticket_mode')) || UtilityFacades::getsettings('ticket_mode') == '0') {
                // departamento
                $ticket->area_id = 1;
            } else {
                // agente
                $ticket->is_assign = $request->agent;
                $ticket->area_id = 1;
            } 
            $ticket->subject = $request->subject;
            $ticket->status = 2;
            $ticket->description = $request->description;
            $ticket->type = $request->type;
            $ticket->is_ticket_assign_to_agent = "Assigned";
            $ticket->latitud = $request->latitud;
            $ticket->longitud = $request->longitud;
            $ticket->created_by = Auth::check() ? Auth::user()->id : UtilityFacades::creatorId();
            $ticket->attachments = "[]";
            
            $ticket->save();
            
            // 2️⃣ Usar el ID real como ticket_id
            $ticket->ticket_id = $ticket->id;
            $ticket->save();


            $data = [];
            

            if ($request->hasfile('attachments')) {
                $errors = [];
                foreach ($request->file('attachments') as $filekey => $file) {
                    $filenameWithExt = $file->getClientOriginalName();
                    $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                    $extension = $file->getClientOriginalExtension();
                    $fileNameToStore = $filename . '_' . time() . '.' . $extension;
                    $dir = ('tickets/' . $ticket->ticket_id);
                    $path = UtilityFacades::multipleFileUpload($file, 'attachments', $fileNameToStore, $dir);
                    if ($path['flag'] == 1) {
                        $data[] = $path['url'];
                    } elseif ($path['flag'] == 0) {
                        $errors = __($path['msg']);
                        return redirect()->back()->with('error', __($errors));
                    }
                }
            }
            $ticket->attachments = json_encode($data);
            $ticket->save();

            // Find the Agents based on selected Category.
            // $agent = getRandomAgent($request->category);
            // $ticket->is_assign = $agent->id;
            // $ticket->save();

            CustomField::saveData($ticket, $request->customField);

            $settings = UtilityFacades::getCompanyAllSettings();

            event(new CreateTicket($ticket, $request));
            UtilityFacades::manageCreateTicketPusher($ticket);

            $error_msg = '';
            // Send Ticket Email To The Agent , Customer & Admin
            UtilityFacades::sendTicketEmail('Enviar correo al Agente', $settings, $ticket, $request, $error_msg);
            UtilityFacades::sendTicketEmail('Enviar correo al Usuario', $settings, $ticket, $request, $error_msg);
            UtilityFacades::sendTicketEmail('Enviar correo al Admin', $settings, $ticket, $request, $error_msg);

            if (isset($error_msg)) {
                Session::put('smtp_error', '<br><span class="text-danger ml-2">' . $error_msg . '</span>');
            }

            Session::put('ticket_id', ' <a class="text text-primary" target="_blank" href="#"><b>' . __('Your unique ticket link is this.') . '</b></a>');
            return redirect()->route('new.chat')->with('success', __('Ticket created successfully'));
        } else {
            return redirect()->back() - with('error', 'Permission Denied');
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete-ticket')) {
            try {
                $id = decrypt($id);
            } catch (Exception $e) {
                return redirect()->back()->with('error', __($e->getMessage()));
            }
            $ticket = Ticket::with('conversions')->where('ticket_id', $id)->first();
            if ($ticket) {
                event(new DestroyTicket($ticket));
                $ticketImageDirectory = ('uploads/tickets/' . $ticket->ticket_id);
                if (UtilityFacades::checkFile($ticketImageDirectory)) {
                    File::deleteDirectory($ticketImageDirectory);
                }
                if ($ticket->conversions->isNotEmpty()) {
                    $ticket->conversions->each(function ($conversion) {
                        $conversion->delete();
                    });
                }
                $ticket->delete();

                return redirect()->back()->with('success', __('Ticket deleted successfully'));
            } else {
                return redirect()->back()->with('error', 'Ticket Not Found.');
            }
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function attachmentDestroy($ticket_id, $id)
    {
        if (\Auth::user()->can('edit-ticket')) {
            $ticket = Ticket::find($ticket_id);
            $attachments = json_decode($ticket->attachments);
            if (isset($attachments[$id])) {
                if (asset(Storage::exists('tickets/' . $ticket->ticket_id . "/" . $attachments[$id]))) {
                    asset(Storage::delete('tickets/' . $ticket->ticket_id . "/" . $attachments[$id]));
                }
                unset($attachments[$id]);
                $ticket->attachments = json_encode(array_values($attachments));
                $ticket->save();

                return redirect()->back()->with('success', __('Attachment deleted successfully'));
            } else {
                return redirect()->back()->with('error', __('Attachment is missing'));
            }
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }

    public function export()
    {

        if (\Auth::user()->can('export-ticket')) {
            $name = 'Tickets' . date('Y-m-d i:h:s');
            $data = Excel::download(new TicketsExport(), $name . '.csv');
            return $data;
        } else {
            return redirect()->back()->with('error', 'Permission Denied.');
        }
    }
}
