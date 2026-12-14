<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversion extends Model
{
    protected $fillable = [
        'ticket_id','description', 'attachments', 'sender', 'created_by', 'area_id'
    ];

    public function replyBy(){
        if($this->sender=='user'){
            return $this->ticket;
        }
        else{
            return $this->hasOne('App\Models\User','id','sender')->first();
        }
    }

    public function ticket(){
        return $this->hasOne('App\Models\Ticket','id','ticket_id');
    }

    public function createdBy()
    {
        return $this->hasOne('App\Models\User','id','created_by')->first();
    }

    public function areaBy()
    {
        return $this->hasOne('App\Models\AreasTicket','id','area_id')->first();
    }


    public  static function change_status($ticket_id)
    {
        $ticket = Ticket::find($ticket_id);
        $ticket->status = 2;
        $ticket->update();
        return $ticket;
    }
}
