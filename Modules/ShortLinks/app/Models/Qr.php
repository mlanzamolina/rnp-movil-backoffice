<?php

namespace Modules\ShortLinks\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Generator;

/**
 * Código QR. Estático: el contenido va dentro del QR. Dinámico: el QR codifica un
 * enlace corto (cuenta escaneos y el destino se cambia sin reimprimir).
 */
class Qr extends Model
{
    protected $table = 'shortlink_qrs';

    protected $fillable = ['user_id', 'channel_id', 'link_id', 'name', 'type', 'data', 'design'];

    protected $casts = ['data' => 'array', 'design' => 'array'];

    /** tipo => [etiqueta, ícono, dinámico] */
    public const TYPES = [
        'text'     => ['Texto', 'ti-file-text', false],
        'email'    => ['Correo', 'ti-mail', false],
        'phone'    => ['Teléfono', 'ti-phone', false],
        'sms'      => ['SMS', 'ti-message', false],
        'wifi'     => ['WiFi', 'ti-wifi', false],
        'vcard'    => ['vCard', 'ti-id', false],
        'event'    => ['Evento', 'ti-calendar-event', false],
        'link'     => ['Enlace', 'ti-link', true],
        'app'      => ['Aplicación', 'ti-device-mobile', true],
        'whatsapp' => ['WhatsApp', 'ti-brand-whatsapp', true],
    ];

    /** Reglas del contenido por tipo (se validan solo las del tipo elegido). */
    public const RULES = [
        'text'     => ['data.text' => 'required|string|max:1000'],
        'email'    => ['data.email' => 'required|email|max:150', 'data.subject' => 'nullable|string|max:150', 'data.body' => 'nullable|string|max:500'],
        'phone'    => ['data.phone' => 'required|string|max:30'],
        'sms'      => ['data.phone' => 'required|string|max:30', 'data.message' => 'nullable|string|max:300'],
        'wifi'     => ['data.ssid' => 'required|string|max:64', 'data.password' => 'nullable|string|max:64', 'data.encryption' => 'required|in:WPA,WEP,nopass'],
        'vcard'    => [
            'data.first_name' => 'required|string|max:100', 'data.last_name' => 'nullable|string|max:100',
            'data.org' => 'nullable|string|max:100', 'data.job' => 'nullable|string|max:100',
            'data.mobile' => 'nullable|string|max:30', 'data.phone' => 'nullable|string|max:30',
            'data.email' => 'nullable|email|max:150', 'data.site' => 'nullable|url:http,https|max:300',
            'data.street' => 'nullable|string|max:150', 'data.city' => 'nullable|string|max:100',
            'data.state' => 'nullable|string|max:100', 'data.country' => 'nullable|string|max:100',
        ],
        'event'    => [
            'data.title' => 'required|string|max:150', 'data.location' => 'nullable|string|max:150',
            'data.description' => 'nullable|string|max:500',
            'data.start' => 'required|date', 'data.end' => 'nullable|date|after_or_equal:data.start',
        ],
        'link'     => ['data.url' => 'required|url:http,https|max:2000'],
        'app'      => [
            'data.url' => 'required|url:http,https|max:2000',
            'data.url_ios' => 'nullable|url:http,https|max:2000', 'data.url_android' => 'nullable|url:http,https|max:2000',
        ],
        'whatsapp' => ['data.phone' => ['required', 'regex:/^\+?[0-9 ]{8,20}$/'], 'data.message' => 'nullable|string|max:300'],
    ];

    public const DESIGN = [
        'fg' => '#000000', 'bg' => '#ffffff', 'gradient' => null, 'fg2' => '#0d6efd',
        'eye_outer' => '#000000', 'eye_inner' => '#000000', 'style' => 'square', 'eye' => 'square',
        'margin' => 1, 'ecc' => 'M', 'logo' => null, 'logo_size' => 20,
    ];

    public function link()
    {
        return $this->belongsTo(Link::class);
    }

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    public function isDynamic(): bool
    {
        return self::TYPES[$this->type][2];
    }

    /** Destino del enlace corto de un QR dinámico. */
    public static function target(string $type, array $d): array
    {
        $target = ['url' => $d['url'] ?? null, 'url_ios' => null, 'url_android' => null];

        if ($type === 'app') {
            $target['url_ios'] = $d['url_ios'] ?? null;
            $target['url_android'] = $d['url_android'] ?? null;
        }
        if ($type === 'whatsapp') {
            $target['url'] = 'https://wa.me/' . preg_replace('/\D/', '', $d['phone'])
                . (filled($d['message'] ?? null) ? '?text=' . rawurlencode($d['message']) : '');
        }

        return $target;
    }

    /** Texto que va dentro del QR. */
    public function payload(): string
    {
        $d = $this->data ?? [];
        $v = fn (string $k) => trim((string) ($d[$k] ?? ''));
        // Escape de vCard/iCalendar y de WiFi (MECARD).
        $ics = fn (string $k) => str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $v($k));
        $wifi = fn (string $k) => preg_replace('/([\\\\;,:"])/', '\\\\$1', $v($k));
        $lines = fn (array $l) => implode("\r\n", array_filter($l, fn ($line) => !str_ends_with($line, ':')));

        return match ($this->type) {
            'link', 'app', 'whatsapp' => $this->link->short_url,
            'text'  => $v('text'),
            'email' => 'mailto:' . $v('email') . (($q = http_build_query(array_filter(['subject' => $v('subject'), 'body' => $v('body')]), '', '&', PHP_QUERY_RFC3986)) ? "?$q" : ''),
            'phone' => 'tel:' . $v('phone'),
            'sms'   => 'SMSTO:' . $v('phone') . ':' . $v('message'),
            'wifi'  => 'WIFI:T:' . $v('encryption') . ';S:' . $wifi('ssid') . ';P:' . $wifi('password') . ';;',
            'vcard' => $lines([
                'BEGIN:VCARD', 'VERSION:3.0',
                'N:' . $ics('last_name') . ';' . $ics('first_name') . ';;;',
                'FN:' . trim($ics('first_name') . ' ' . $ics('last_name')),
                'ORG:' . $ics('org'), 'TITLE:' . $ics('job'),
                'TEL;TYPE=CELL:' . $ics('mobile'), 'TEL;TYPE=WORK:' . $ics('phone'),
                'EMAIL:' . $ics('email'), 'URL:' . $ics('site'),
                'ADR;TYPE=WORK:;;' . $ics('street') . ';' . $ics('city') . ';' . $ics('state') . ';;' . $ics('country'),
                'END:VCARD',
            ]),
            'event' => $lines([
                'BEGIN:VEVENT', 'SUMMARY:' . $ics('title'),
                'DTSTART:' . Carbon::parse($v('start'))->format('Ymd\THis'),
                'DTEND:' . ($v('end') ? Carbon::parse($v('end'))->format('Ymd\THis') : ''),
                'LOCATION:' . $ics('location'), 'DESCRIPTION:' . $ics('description'),
                'END:VEVENT',
            ]),
        };
    }

    /**
     * SVG de 1000 px. Sin imagick no hay PNG en el servidor: PNG/WebP se generan en el
     * navegador a partir de este SVG. $logo = archivo recién subido (vista previa).
     */
    public function svg(?UploadedFile $logo = null): string
    {
        $d = ($this->design ?? []) + self::DESIGN;
        $rgb = fn (string $hex) => sscanf($hex, '#%02x%02x%02x');
        [$logoData, $logoMime] = $logo
            ? [$logo->get(), $logo->getMimeType()]
            : ($d['logo'] && Storage::disk('local')->exists($d['logo'])
                ? [Storage::disk('local')->get($d['logo']), Storage::disk('local')->mimeType($d['logo'])]
                : [null, null]);

        $qr = (new Generator)->format('svg')->size(1000)->encoding('UTF-8')
            ->margin((int) $d['margin'])
            ->errorCorrection($logoData ? 'H' : $d['ecc']) // el logo tapa módulos: máxima corrección
            ->backgroundColor(...$rgb($d['bg']))
            ->color(...$rgb($d['fg']))
            ->style($d['style'], 0.9)
            ->eye($d['eye']);
        if ($d['gradient']) {
            $qr->gradient(...[...$rgb($d['fg']), ...$rgb($d['fg2']), $d['gradient']]);
        }
        // simple-qrcode llama "inner" al primer color pero BaconQrCode lo usa para el marco exterior.
        foreach ([0, 1, 2] as $eye) {
            $qr->eyeColor($eye, ...[...$rgb($d['eye_outer']), ...$rgb($d['eye_inner'])]);
        }
        $svg = (string) $qr->generate($this->payload());

        if ($logoData) {
            $size = 10 * (int) $d['logo_size'];
            $pos = (1000 - $size) / 2;
            $pad = 12;
            $svg = str_replace('</svg>', sprintf(
                '<rect x="%d" y="%d" width="%d" height="%d" fill="%s"/><image x="%d" y="%d" width="%d" height="%d" href="data:%s;base64,%s"/></svg>',
                $pos - $pad, $pos - $pad, $size + 2 * $pad, $size + 2 * $pad, $d['bg'],
                $pos, $pos, $size, $size, $logoMime, base64_encode($logoData)
            ), $svg);
        }

        return $svg;
    }
}
