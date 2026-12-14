<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Api\Helpers as ApiHelpers;
use App\Mail\SendEmailApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Envío de correo desde la app (nivel A). tipomail=atencion usa la cuenta de Atención al Ciudadano. */
class CorreoController extends Controller
{
    public function enviar(Request $request): JsonResponse
    {
        $request->validate([
            'body' => 'required',
            'subject' => 'required',
            'clientEmail' => 'required|email',
        ]);

        $atencion = $request->input('tipomail') === 'atencion';
        // El remitente global se toma de config/mail.php según la cuenta usada.
        config(['mail.from' => config($atencion ? 'mail.from_atencion' : 'mail.from')]);

        $lista = fn (string $campo) => array_filter(explode(',', (string) $request->input($campo)));
        $cc = $lista('ccemail');
        $bcc = $lista('bccemail');

        try {
            Mail::mailer($atencion ? 'smtp_atencion' : 'smtp')
                ->to($lista('clientEmail'))
                ->when($cc, fn ($correo) => $correo->cc($cc))
                ->when($bcc, fn ($correo) => $correo->bcc($bcc))
                ->send(new SendEmailApp($request->input('subject'), $request->input('body'), $request->input('image') ?: null));
        } catch (Throwable $e) {
            report($e);

            throw new ApiException('CORREO_NO_ENVIADO', 'No se pudo enviar el correo.', 502);
        }

        return ApiHelpers::onlysuccess('Correo enviado con éxito');
    }
}
