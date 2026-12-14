<?php

namespace Modules\ShortLinks\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Agrupa enlaces y códigos QR (como los "Channels" de ceyss.link). */
class Channel extends Model
{
    protected $table = 'shortlink_channels';

    protected $fillable = ['user_id', 'name', 'description', 'color', 'starred'];

    protected $casts = ['starred' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function links()
    {
        return $this->hasMany(Link::class);
    }

    public function qrs()
    {
        return $this->hasMany(Qr::class);
    }
}
