<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class comment extends Model
{
    //
     protected $fillable = [
        'post_id',
        'user_id',
        'parent_id',
        'content',
        'status',

    ];
}
