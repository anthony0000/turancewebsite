<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Lead extends Model
{
    /**
     * Stages in pipeline order, with the share of a lead's value the forecast counts at each.
     *
     * @var array<string, array{label: string, probability: int}>
     */
    public const STAGES = [
        'new' => ['label' => 'New', 'probability' => 10],
        'contacted' => ['label' => 'Contacted', 'probability' => 20],
        'qualified' => ['label' => 'Qualified', 'probability' => 40],
        'proposal' => ['label' => 'Proposal sent', 'probability' => 60],
        'negotiation' => ['label' => 'Negotiating', 'probability' => 80],
        'won' => ['label' => 'Won', 'probability' => 100],
        'lost' => ['label' => 'Lost', 'probability' => 0],
    ];

    public const OPEN_STAGES = ['new', 'contacted', 'qualified', 'proposal', 'negotiation'];

    public const SOURCES = [
        'website' => 'Website enquiry',
        'referral' => 'Referral',
        'returning' => 'Returning client',
        'whatsapp' => 'WhatsApp or phone',
        'social' => 'Social media',
        'event' => 'Event or meeting',
        'outbound' => 'Outreach',
        'other' => 'Other',
    ];

    protected $fillable = [
        'name',
        'company',
        'email',
        'phone',
        'source',
        'service',
        'stage',
        'value',
        'next_follow_up_on',
        'summary',
        'lost_reason',
        'contact_message_id',
        'client_id',
        'owner_id',
        'closed_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'next_follow_up_on' => 'date',
        'closed_at' => 'datetime',
    ];

    /** The pipeline's currency: the one invoices are issued in. */
    public static function currency(): string
    {
        return strtoupper((string) config('luxury-quotes.brand.currency', 'USD'));
    }

    public static function money(float|int|string|null $amount): string
    {
        $currency = self::currency();
        $symbol = match ($currency) {
            'USD' => '$',
            'NGN' => '₦',
            'EUR' => '€',
            'GBP' => '£',
            default => $currency.' ',
        };

        return $symbol.number_format((float) $amount);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class)->latest('id');
    }

    public function contactMessage(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('stage', self::OPEN_STAGES);
    }

    public function isOpen(): bool
    {
        return in_array($this->stage, self::OPEN_STAGES, true);
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->stage]['label'] ?? Str::headline($this->stage);
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? Str::headline((string) $this->source);
    }

    public function probability(): int
    {
        return self::STAGES[$this->stage]['probability'] ?? 0;
    }

    public function displayName(): string
    {
        return $this->company ?: $this->name;
    }

    /** "overdue", "today", "upcoming" or null when no follow-up is set or the lead is closed. */
    public function followUpState(): ?string
    {
        if (! $this->isOpen() || ! $this->next_follow_up_on) {
            return null;
        }

        return match (true) {
            $this->next_follow_up_on->isToday() => 'today',
            $this->next_follow_up_on->isPast() => 'overdue',
            default => 'upcoming',
        };
    }

    public function followUpLabel(): ?string
    {
        return match ($this->followUpState()) {
            'today' => 'Follow up today',
            'overdue' => 'Overdue by '.$this->next_follow_up_on->diffForHumans(now()->startOfDay(), ['syntax' => CarbonInterface::DIFF_ABSOLUTE]),
            'upcoming' => 'Follow up '.($this->next_follow_up_on->isTomorrow() ? 'tomorrow' : $this->next_follow_up_on->format('M j')),
            default => null,
        };
    }

    /** Digits-only number for a wa.me link, or null when the phone is unusable. */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);

        if ($digits === '' || strlen($digits) < 7) {
            return null;
        }

        // Local Nigerian numbers (0803…) need the country code for WhatsApp.
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '234'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Put a website enquiry into the pipeline, due for a reply on the day it arrived. Safe to
     * call twice: an enquiry only ever becomes one lead. Enquiries older than 30 days get no
     * follow-up date, so importing a backlog does not bury this week's replies.
     */
    public static function fromContactMessage(ContactMessage $message): self
    {
        $existing = self::query()->where('contact_message_id', $message->id)->first();

        if ($existing) {
            return $existing;
        }

        $receivedAt = $message->created_at ?? now();

        $lead = self::query()->create([
            'name' => Str::limit((string) $message->name, 150, ''),
            'email' => $message->email,
            'source' => 'website',
            'service' => $message->topic ? Str::limit((string) $message->topic, 150, '') : null,
            'stage' => 'new',
            'next_follow_up_on' => $receivedAt->gte(now()->subDays(30)) ? $receivedAt->toDateString() : null,
            'summary' => $message->biggest_challenge ?: ($message->message ?: null),
            'contact_message_id' => $message->id,
        ]);

        // Keep the enquiry's own timestamps so imported leads sort by when they arrived.
        if ($message->created_at) {
            $lead->forceFill(['created_at' => $message->created_at, 'updated_at' => $message->created_at])->saveQuietly();
        }

        $lead->notes()->create([
            'kind' => 'system',
            'body' => 'Enquiry received through the website contact form'
                .($message->promo_code ? ' with promo code '.$message->promo_code.'.' : '.'),
        ])->forceFill(['created_at' => $lead->created_at])->saveQuietly();

        return $lead;
    }
}
