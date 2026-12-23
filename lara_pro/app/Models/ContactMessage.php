<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ContactMessage extends Model
{
    protected $fillable = [
        'name',
        'email',
        'topic',
        'promo_code',
        'promo_discount_percent',
        'biggest_challenge',
        'problem_duration',
        'previous_attempts',
        'message',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'promo_discount_percent' => 'decimal:2',
    ];

    /** How the visitor reached and used the form, when the visit was tracked. */
    public function formSession(): HasOne
    {
        return $this->hasOne(ContactFormSession::class);
    }
}
