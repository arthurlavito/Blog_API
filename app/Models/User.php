<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',             // Allow role to be set via seeder/API
        'profile_picture',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Attribute casting — Laravel 12 style
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => 'string',
        ];
    }

    /**
     * Default role = 'reader' on creation
     */
    protected static function booted(): void
    {
        static::creating(function ($user) {
            if (blank($user->role)) {
                $user->role = 'reader';
            }
        });
    }

    // ─────────────────────────────────────────────────────────────
    //  HELPER METHODS — CLEAN, CLEAR, POWERFUL
    // ─────────────────────────────────────────────────────────────

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isReader(): bool
    {
        return $this->role === 'reader';
    }

    public function isWriter(): bool
    {
        return in_array($this->role, ['reader', 'admin']); // readers can write drafts
    }

    // Optional: Future roles
    public function isModerator(): bool
    {
        return $this->role === 'moderator';
    }

    // Scope for queries
    public function scopeAdmins($query)
    {
        return $query->where('role', 'admin');
    }

    public function scopeReaders($query)
    {
        return $query->where('role', 'reader');
    }

    // ─────────────────────────────────────────────────────────────
    // RELATIONSHIPS (you'll need these later)
    // ─────────────────────────────────────────────────────────────

    public function posts()
    {
        return $this->hasMany(BlogPost::class);
    }

    public function profilePictureUrl(): string
    {
        return $this->profile_picture
            ? asset('storage/' . $this->profile_picture)
            : asset('images/default-avatar.jpg');
    }
}
