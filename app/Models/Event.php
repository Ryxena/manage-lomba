<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['title', 'description', 'registration_start', 'registration_deadline', 'event_date', 'max_teams', 'price'];

    protected $casts = [
        'registration_start' => 'datetime',
        'registration_deadline' => 'datetime',
        'event_date' => 'datetime',
        'price' => 'decimal:2',
    ];

    public function registrations()
    {
        return $this->hasMany(Registration::class);
    }
}
