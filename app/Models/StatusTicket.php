<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusTicket extends Model
{
    use HasFactory;
    protected $table = 'statustickets';

    protected $fillable = [
        'name',
        'color',
        'created_by'
    ];

    public function getAllTickets()
    {
        return $this->hasMany(Ticket::class, 'status', 'id');
    }
}
