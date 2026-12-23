<?php

namespace App\Models;

use App\Support\ContactAttribution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactFormSession extends Model
{
    /**
     * Form fields in page order, with the section each sits in. Tracking accepts these names
     * and nothing else, and never their values.
     *
     * @var array<string, array{label: string, section: int}>
     */
    public const FIELDS = [
        'name' => ['label' => 'Full name', 'section' => 1],
        'email' => ['label' => 'Email address', 'section' => 1],
        'topic' => ['label' => 'What they want to discuss', 'section' => 2],
        'promo_code' => ['label' => 'Promo code', 'section' => 2],
        'biggest_challenge' => ['label' => 'Biggest challenge', 'section' => 3],
        'problem_duration' => ['label' => 'How long it has been a problem', 'section' => 3],
        'previous_attempts' => ['label' => 'What they have tried', 'section' => 3],
        'message' => ['label' => 'Additional context', 'section' => 3],
        'cf-turnstile-response' => ['label' => 'Spam check', 'section' => 4],
    ];

    public const SECTIONS = [
        1 => 'About you',
        2 => 'Your project',
        3 => 'Your challenge',
        4 => 'Send',
    ];

    /** A started form untouched this long is treated as abandoned rather than in progress. */
    public const ABANDON_AFTER_MINUTES = 30;

    protected $fillable = [
        'uuid',
        'visitor_hash',
        'landing_path',
        'referrer',
        'entry_path',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'preselected_topic',
        'device',
        'is_bot',
        'started_at',
        'furthest_section',
        'last_field',
        'fields_completed',
        'error_counts',
        'submit_attempts',
        'seconds_on_form',
        'submitted_at',
        'contact_message_id',
    ];

    protected $casts = [
        'is_bot' => 'boolean',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'fields_completed' => 'array',
        'error_counts' => 'array',
        'furthest_section' => 'integer',
        'submit_attempts' => 'integer',
        'seconds_on_form' => 'integer',
    ];

    public function contactMessage(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class);
    }

    public function scopeHuman(Builder $query): Builder
    {
        return $query->where('is_bot', false);
    }

    public static function fieldLabel(?string $field): string
    {
        return self::FIELDS[$field]['label'] ?? 'Did not touch a field';
    }

    /** @return array{0: string, 1: string} source and channel */
    public function source(): array
    {
        return ContactAttribution::describe($this->utm_source, $this->utm_medium, $this->referrer);
    }

    /** Seconds from first touching the form to a successful send. */
    public function secondsToSubmit(): ?int
    {
        if (! $this->started_at || ! $this->submitted_at) {
            return null;
        }

        return max(0, $this->started_at->diffInSeconds($this->submitted_at, false));
    }

    /** Merge the error counts the server returned with the ones already recorded. */
    public function recordServerErrors(array $fields): void
    {
        $counts = $this->error_counts ?? [];

        foreach ($fields as $field) {
            if (isset(self::FIELDS[$field])) {
                $counts[$field] = ($counts[$field] ?? 0) + 1;
            }
        }

        $this->forceFill([
            'error_counts' => $counts,
            'submit_attempts' => max(1, $this->submit_attempts),
            'started_at' => $this->started_at ?? now(),
            'furthest_section' => 4,
        ])->save();
    }

    public static function durationLabel(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        if ($seconds < 60) {
            return $seconds.'s';
        }

        $minutes = intdiv($seconds, 60);

        return $minutes < 60 ? $minutes.'m '.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT).'s' : intdiv($minutes, 60).'h '.($minutes % 60).'m';
    }
}
