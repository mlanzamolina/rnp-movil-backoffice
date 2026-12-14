<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Facades\UtilityFacades;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use Illuminate\Support\Facades\Validator;
use App\Models\Nnapren;
use App\Mail\SendEmailApp;
use Illuminate\Support\Facades\Mail;

class SendEmailAppController extends Controller
{
    protected $property1;

    public function __construct($property1 = null)
    {
        $this->property1 = $property1;
    }


    public function sendmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'body' => 'required',
            'subject' => 'required',
            'clientEmail' => 'required|email',
        ]);
    
        if ($validator->fails()) {
            return ApiHelpers::validation(['error' => $validator->errors()->all()]);
        }
    
        // Determinar el mailer según tipomail
        $mailer = isset($request->tipomail) && $request->tipomail == 'atencion' 
            ? 'smtp_atencion' 
            : 'smtp';
        
        $addressMail = isset($request->tipomail) && $request->tipomail == 'atencion' 
            ? env('MAIL_FROM_ADDRESS_ATENCION')
            : env('MAIL_FROM_ADDRESS');
            
        $nameMail = isset($request->tipomail) && $request->tipomail == 'atencion' 
            ? env('MAIL_FROM_NAME_ATENCION')
            : env('MAIL_FROM_NAME');
        
        config(['mail.default' => $mailer]); // Cambia el mailer por defecto dinámicamente
        config(['mail.from.address' => $addressMail]);
        config(['mail.from.name' => $nameMail]);
        
        /*return ApiHelpers::onlysuccess([
            'MAIL_MAILER' => config('mail.default')
        ]);*/

        // Obtener destinatarios
        $to = array_filter(explode(',', $request->clientEmail));
        $cc = array_filter(explode(',', $request->ccemail ?? ''));
        $bcc = array_filter(explode(',', $request->bccemail ?? ''));
    
        $subject = $request->subject;
        $body = $request->body;
        $base64Image = $request->has('image') && !empty($request->image) ? $request->image : null;
    
        try {
            Mail::to($to)
                ->when(count($cc), fn($m) => $m->cc($cc))
                ->when(count($bcc), fn($m) => $m->bcc($bcc))
                ->send(new SendEmailApp($subject, $body, $base64Image));
        } catch (\Exception $e) {
            return ApiHelpers::error('Error enviando el correo: ' . $e->getMessage());
        }
    
        return ApiHelpers::onlysuccess('Correo enviado con éxito');
    }

}
