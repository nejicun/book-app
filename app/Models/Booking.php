<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'service_id', 
        'guest_id', 
        'date_start', 
        'date_finish',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function guest()
    {
        return $this->belongsTo(Guest::class);
    }
}
