<?php

namespace Modules\ShortLinks\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Link extends Model
{
    protected $table = 'shortlink_links';

    protected $fillable = [
        'user_id', 'channel_id', 'alias', 'url', 'url_ios', 'url_android', 'title', 'description', 'access_password',
        'expires_at', 'click_limit', 'expiration_url', 'archived',
    ];

    protected $hidden = ['access_password'];

    protected $casts = [
        'expires_at'  => 'datetime',
        'click_limit' => 'integer',
        'clicks'      => 'integer',
        'archived'    => 'boolean',
        'access_password' => 'hashed',
    ];

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    /** Visitas registradas ("clicks" ya es la columna del contador). */
    public function visitas()
    {
        return $this->hasMany(Click::class);
    }

    /** withCount de visitantes únicos (COUNT DISTINCT, igual en MySQL y Oracle). */
    public function scopeWithUnicos(Builder $query): void
    {
        $query->withCount(['visitas as unicos' => fn ($q) => $q->select(DB::raw('COUNT(DISTINCT ip_hash)'))]);
    }

    /** QR dinámico dueño de este enlace (esos enlaces no se listan en Enlaces). */
    public function qr()
    {
        return $this->hasOne(Qr::class);
    }

    /** Destino según el dispositivo que abre el enlace. */
    public function targetUrl(?string $userAgent): string
    {
        $userAgent = (string) $userAgent;

        return match (true) {
            $this->url_ios && (bool) preg_match('/iPhone|iPad|iPod/i', $userAgent) => $this->url_ios,
            $this->url_android && str_contains($userAgent, 'Android') => $this->url_android,
            default => $this->url,
        };
    }

    /** Vencido por fecha o por límite de clics. */
    public function isExpired(): bool
    {
        return ($this->expires_at && $this->expires_at->isPast())
            || ($this->click_limit && $this->clicks >= $this->click_limit);
    }

    public function scopeExpired(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('expires_at', '<', now())
            ->orWhere(fn ($q) => $q->whereNotNull('click_limit')->whereColumn('clicks', '>=', 'click_limit')));
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('archived', false)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('click_limit')->orWhereColumn('clicks', '<', 'click_limit'));
    }

    /** URL corta pública; SHORTLINKS_URL permite un dominio propio en producción. */
    public function getShortUrlAttribute(): string
    {
        return rtrim(config('shortlinks.url') ?: url('s'), '/') . '/' . $this->alias;
    }

    /** Alias aleatorio en minúsculas (MySQL compara sin distinguir mayúsculas; Oracle sí). */
    public static function newAlias(): string
    {
        do {
            $alias = Str::lower(Str::random(6));
        } while (static::where('alias', $alias)->exists());

        return $alias;
    }
}
