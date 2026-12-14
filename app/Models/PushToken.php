<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushToken extends Model
{
    protected $table = 'push_tokens';

    protected $fillable = [
        'expo_token',
        'disabled',
    ];

    protected $casts = [
        'disabled' => 'boolean',
    ];
}
