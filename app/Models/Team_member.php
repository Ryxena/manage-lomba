<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team_member extends Model
{
    protected $fillable = ['team_id', 'user_id'];
}
