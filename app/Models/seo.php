<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class seo extends Model
{
    //
    protected $filleble = [
        'post_id',
        'meta_title',
        'meta_description',
        'meta_keyword'
    ];
}
