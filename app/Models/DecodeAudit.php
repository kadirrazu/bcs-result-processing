<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DecodeAudit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'examination_id', 'actor_id', 'module', 'from_decoded', 'to_decoded',
        'combination', 'credential_accounts',
    ];

    protected function casts(): array
    {
        return [
            'from_decoded' => 'boolean',
            'to_decoded' => 'boolean',
            'credential_accounts' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
