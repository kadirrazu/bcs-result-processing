<?php

namespace App\Models;

use App\Enums\DecodeCredentialDesignation;
use App\Enums\DecodeCredentialRole;
use Illuminate\Database\Eloquent\Model;

final class DecodeCredential extends Model
{
    protected $fillable = ['name', 'email', 'username', 'password', 'designation', 'role'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'designation' => DecodeCredentialDesignation::class,
            'role' => DecodeCredentialRole::class,
            'password' => 'hashed',
        ];
    }
}
