<?php

namespace App\Console\Commands;

use App\Models\ApiLog;
use App\Services\Movil\UsoPlayIntegrity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Medida 1: alertas de uso anómalo a partir de apilogs. Programado cada hora. */
class MovilAlertas extends Command
{
    protected $signature = 'movil:alertas {--horas=1}';
    protected $description = 'Detecta uso anómalo de la API móvil (llave revocada, enumeración de DNI, atestaciones fallidas)';

    public function handle(): int
    {
        if (!\App\Http\Middleware\ValidateApiKey::columnasMovil()) {
            $this->warn('apilogs aún no tiene instalacion_id / sujeto_hash (migración 2026_09_29_000001 pendiente): sin alertas.');

            return self::SUCCESS;
        }

        $u = config('movil.alertas');
        $desde = now('America/Tegucigalpa')->subHours((int) $this->option('horas'));
        $base = fn () => ApiLog::where('created_at', '>=', $desde);
        $alertas = [];

        $n = $base()->where('http_status', 401)->where('message', 'like', 'API Key%')->count();
        if ($n > $u['llave_invalida_hora']) {
            $alertas[] = "$n peticiones con API key inválida, revocada o ausente";
        }

        foreach (['ip_address' => 'IP', 'instalacion_id' => 'instalación'] as $col => $nombre) {
            $base()->whereNotNull('sujeto_hash')->whereNotNull($col)
                ->select($col, DB::raw('count(distinct sujeto_hash) as n'))
                ->groupBy($col)->having('n', '>', $u['dni_distintos_hora'])->get()
                ->each(function ($r) use (&$alertas, $col, $nombre) {
                    $alertas[] = "$nombre {$r->$col}: {$r->n} DNI distintos";
                });
        }

        $n = $base()->where('endpoint', 'like', 'api/v2/dispositivo/sesion%')->where('http_status', 403)->count();
        if ($n > $u['atestacion_fallida_hora']) {
            $alertas[] = "$n atestaciones fallidas";
        }

        $n = $base()->where('http_status', 401)->where('response_body', 'like', '%SESION_REQUERIDA%')->count();
        if ($n > $u['sesion_requerida_hora']) {
            $alertas[] = "$n peticiones sin sesión de dispositivo (modo estricto)";
        }

        $base()->where('endpoint', 'like', 'api/v2/dispositivo/sesion%')->whereNotNull('instalacion_id')
            ->select('instalacion_id', DB::raw('count(distinct ip_address) as n'))
            ->groupBy('instalacion_id')->having('n', '>', $u['ips_por_instalacion_hora'])->get()
            ->each(function ($r) use (&$alertas) {
                $alertas[] = "instalación {$r->instalacion_id} creó sesiones desde {$r->n} IP distintas";
            });

        $uso = UsoPlayIntegrity::hoy();
        if ($uso['cuota_servidor'] > 0) {
            $alertas[] = "Play Integrity: Google rechazó {$uso['cuota_servidor']} verificaciones hoy por cuota agotada; los teléfonos Android no pueden crear sesión";
        } elseif ($uso['porcentaje'] >= ($u['cuota_play_porcentaje'] ?? 80)) {
            $alertas[] = "Play Integrity: {$uso['verificaciones']} de {$uso['limite']} verificaciones usadas hoy ({$uso['porcentaje']} %); quedan {$uso['disponibles']} hasta las {$uso['reinicio']->format('H:i')}";
        }
        if ($uso['cuota_telefono'] > 0) {
            $alertas[] = "Play Integrity: {$uso['cuota_telefono']} IP reportaron cuota agotada en el teléfono (código E103-16)";
        }

        if (!$alertas) {
            $this->info('Sin anomalías.');

            return self::SUCCESS;
        }

        Log::warning('movil_alertas', $alertas);
        if ($u['correo']) {
            Mail::raw(
                "Alertas API RNP MÓVIL (desde {$desde->format('d-m-Y H:i')}):\n- " . implode("\n- ", $alertas),
                fn ($m) => $m->to($u['correo'])->subject('[RNP MÓVIL] Uso anómalo de la API'),
            );
        }
        $this->warn(implode("\n", $alertas));

        return self::FAILURE;
    }
}
