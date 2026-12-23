<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadNote extends Model
{
    /** Kinds a person can log. "system" entries are written by the pipeline itself. */
    public const KINDS = [
        'note' => 'Note',
        'call' => 'Call',
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'meeting' => 'Meeting',
    ];

    protected $fillable = ['lead_id', 'user_id', 'kind', 'body'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? 'Update';
    }
}
