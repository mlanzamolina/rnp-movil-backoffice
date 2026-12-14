<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AreasTicket extends Model
{
    use HasFactory;
    protected $table = 'areas';

    protected $fillable = [
        'name',
        'created_by'
    ];

    public function getAllTickets()
    {
        return $this->hasMany(Ticket::class, 'area_id', 'id');
    }

    public function getAllUsers()
    {
        return $this->hasMany(User::class, 'area_id', 'id');
    }

    public function getAssignTickets()
    {
        return $this->hasMany(Ticket::class, 'area_id', 'id');
    }
}
