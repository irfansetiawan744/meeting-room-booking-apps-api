<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeetingRoom extends Model
{
    protected $fillable = ['name','capacity','facilities','image'];

    public function bookings(){
        return $this->hasMany(Booking::class);
    }

    protected $appends = ['image_url'];

    public function getImageUrlAttribute()
    {
    return $this->image ? asset('storage/' . $this->image) : null;
    }

}

