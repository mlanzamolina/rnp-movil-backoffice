<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppAttestLlave extends Model
{
    protected $table = 'app_attest_llaves';
    protected $primaryKey = 'key_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key_id', 'llave_publica', 'contador', 'instalacion_id'];
}
