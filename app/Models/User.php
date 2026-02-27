<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'department',
        'photo'
    ];

    protected $hidden = [
        'password',
        'remember_token'
    ];

    // ✅ supaya password otomatis bcrypt
    protected $casts = [
        'password' => 'hashed',
    ];

    // ✅ otomatis menambahkan field photo_url ke output JSON
    protected $appends = ['photo_url'];

    // ✅ accessor untuk photo url
    public function getPhotoUrlAttribute()
    {
        if (!$this->photo) return null;
        return asset('storage/' . $this->photo);
    }
}
