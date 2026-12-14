<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiKey extends Model
{
    protected $fillable = [
        'api_key',
        'app_name',
        'version',
        'status',
        'permissions',
        'expires_at',
    ];

    protected $casts = [
        'permissions' => 'array',
    ];

    /** Versión de la API a la que pertenece una URI: v2 lo servido bajo api/v2/, v1 el resto. */
    public static function versionDeRuta(string $uri): string
    {
        return str_starts_with(ltrim($uri, '/'), 'api/v2/') ? 'v2' : 'v1';
    }
}
