<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class BlogPost extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'content',
        'excerpt',
        'thumbnail',
        'status',
        'published_at'
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'published_at' => 'datetime',
    ];

    /**
     * Relationships — exactly what your controller needs
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    /**
     * Arthur's Magic — Auto-generate slug and excerpt
     */
    protected static function booted()
    {
        static::saving(function ($post) {
            // Auto-slug when title changes (model does what controller doesn't have to)
            if ($post->isDirty('title')) {
                $post->slug = Str::slug($post->title);
            }

            // Auto-excerpt if not provided
            if ($post->isDirty('content') && empty($post->excerpt)) {
                $post->excerpt = Str::limit(strip_tags($post->content), 160);
            }
        });

        // Auto-delete thumbnail when post is deleted
        static::deleting(function ($post) {
            if ($post->thumbnail) {
                Storage::disk('public')->delete($post->thumbnail);
            }
        });
    }

    /**
     * Scope for published posts (for your index method later)
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
                    ->whereNotNull('published_at');
    }

    /**
     * Scope for drafts (for authors to see their own)
     */
    public function scopeDrafts($query)
    {
        return $query->where('status', 'draft')
                    ->where('user_id', auth()->id());
    }
}