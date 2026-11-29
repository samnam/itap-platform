<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserMetadata extends Model
{
    protected $table = 'user_metadata';

    protected $guarded = ['id'];
}
