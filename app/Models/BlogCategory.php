<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str; // ← Don't forget this!

class BlogCategory extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug'
    ];

    /**
     * Boot the model and set up event listeners.
     */
    protected static function booted()
    {
        static::saving(function ($category) {
            // Only regenerate slug when the name actually changed
            if ($category->isDirty('name')) {
                $category->slug = Str::slug($category->name);
            }
        });
    }
}