<?php

namespace Modules\ShortLinks\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Stevebauman\Location\Facades\Location;
use Throwable;
use WhichBrowser\Parser;

use function Illuminate\Support\defer;

/** Una visita a un enlace corto (o escaneo de un QR dinámico). */
class Click extends Model
{
    const UPDATED_AT = null;

    protected $table = 'shortlink_clicks';

    protected $fillable = ['link_id', 'ip_hash', 'country_code', 'country', 'city', 'os', 'browser', 'device', 'language', 'referrer'];

    private const NO_HUMANOS = '/^WhatsApp\/|facebookexternalhit|Facebot|Twitterbot|TelegramBot|Slackbot|LinkedInBot|Discordbot|SkypeUriPreview|Pinterestbot|redditbot|^curl\/|^Wget\/|python-requests|Go-http-client/i';

    public function link()
    {
        return $this->belongsTo(Link::class);
    }

    /** "Tegucigalpa, Honduras", "En algún lugar de Honduras" o "Ubicación desconocida". */
    public function ubicacion(): string
    {
        return match (true) {
            $this->city && $this->country => "{$this->city}, {$this->country}",
            (bool) $this->country => __('En algún lugar de :pais', ['pais' => $this->country]),
            default => __('Ubicación desconocida'),
        };
    }

    /** Bandera emoji del país (Windows muestra las dos letras). */
    public function bandera(): string
    {
        return strlen((string) $this->country_code) === 2
            ? implode('', array_map(fn ($c) => mb_chr(0x1F1E6 + ord($c) - 65), str_split(strtoupper($this->country_code))))
            : '';
    }

    public static function iconoSistema(?string $os): string
    {
        return match (true) {
            str_contains((string) $os, 'Android') => 'ti-brand-android text-success',
            in_array($os, ['iOS', 'OS X', 'macOS', 'iPadOS']) => 'ti-brand-apple',
            str_contains((string) $os, 'Windows') => 'ti-brand-windows text-primary',
            default => 'ti-device-desktop',
        };
    }

    public static function iconoNavegador(?string $browser): string
    {
        return match (true) {
            str_contains((string) $browser, 'Chrome') => 'ti-brand-chrome text-warning',
            str_contains((string) $browser, 'Firefox') => 'ti-brand-firefox text-danger',
            str_contains((string) $browser, 'Safari') => 'ti-brand-safari text-primary',
            str_contains((string) $browser, 'Edge') => 'ti-brand-edge text-info',
            str_contains((string) $browser, 'Opera') => 'ti-brand-opera text-danger',
            default => 'ti-world',
        };
    }

    /**
     * Registra una visita humana; false si es un bot (vistas previas de WhatsApp, buscadores),
     * que así tampoco consumen el límite de clics. La IP no se guarda: solo su HMAC.
     */
    public static function registrar(Link $link, Request $request): bool
    {
        $ua = (string) $request->userAgent();
        $agente = new Parser($ua);
        // WhichBrowser detecta buscadores, pero no los lectores de vista previa ni scripts.
        if ($agente->isType('bot') || preg_match(self::NO_HUMANOS, $ua)) {
            return false;
        }

        $texto = fn (?string $v, int $max) => ($v = Str::limit(trim((string) $v), $max, '')) === '' ? null : $v;
        $idioma = $request->getPreferredLanguage();
        $click = static::create([
            'link_id'  => $link->id,
            'ip_hash'  => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            'os'       => $texto($agente->os->getName(), 50),
            'browser'  => $texto($agente->browser->name, 50), // sin canal: WhichBrowser llama "Dev" a versiones nuevas
            'device'   => $texto($agente->device->type, 20),
            'language' => $idioma ? Str::lower(substr($idioma, 0, 2)) : null,
            'referrer' => $texto(parse_url((string) $request->headers->get('referer'), PHP_URL_HOST), 255),
        ]);

        // País y ciudad tras enviar la redirección: el proveedor externo puede tardar segundos.
        $ip = (string) $request->ip();
        if (config('shortlinks.geolocation') && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            defer(function () use ($click, $ip) {
                try {
                    $lugar = Location::get($ip);
                } catch (Throwable) {
                    return;
                }
                if ($lugar) {
                    $click->update(['country_code' => $lugar->countryCode, 'country' => $lugar->countryName, 'city' => $lugar->cityName]);
                }
            });
        }

        return true;
    }
}
