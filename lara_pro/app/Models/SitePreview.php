<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SitePreview extends Model
{
    /** How long one counted open keeps the preview's files reachable. */
    public const GRANT_MINUTES = 30;

    protected $fillable = [
        'title', 'client_name', 'token_hash', 'share_token', 'storage_prefix', 'proposal_id',
        'max_views', 'expires_at', 'created_by',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'share_token' => 'encrypted',
            'max_views' => 'integer',
            'view_count' => 'integer',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return static::query()->where('token_hash', static::hashToken($token))->first();
    }

    /** Not revoked and not expired. Files stay reachable for existing grants even after the open limit is hit. */
    public function isAvailable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public function hasOpensRemaining(): bool
    {
        return $this->view_count < $this->max_views;
    }

    public function isActive(): bool
    {
        return $this->isAvailable() && $this->hasOpensRemaining();
    }

    /** @return 'active'|'revoked'|'expired'|'limit' */
    public function status(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'revoked',
            $this->expires_at->isPast() => 'expired',
            ! $this->hasOpensRemaining() => 'limit',
            default => 'active',
        };
    }

    /**
     * A signed, time-limited grant that lets the sandboxed viewer frame fetch files.
     *
     * The grant travels in the URL path rather than a cookie: the frame has an opaque
     * origin, so browsers do not attach SameSite session cookies to its subresource,
     * module-script or font requests. Because the grant is a path segment, every
     * relative URL inside the uploaded site inherits it automatically.
     */
    public function issueGrant(): string
    {
        $expires = min($this->expires_at->timestamp, now()->addMinutes(self::GRANT_MINUTES)->timestamp);

        return $expires.'.'.$this->grantSignature($expires);
    }

    public function grantIsValid(string $grant): bool
    {
        if (! preg_match('/^(\d{10,})\.([a-f0-9]{64})$/', $grant, $matches)) {
            return false;
        }

        $expires = (int) $matches[1];

        return $expires >= now()->timestamp && hash_equals($this->grantSignature($expires), $matches[2]);
    }

    private function grantSignature(int $expires): string
    {
        return hash_hmac('sha256', "site-preview|{$this->id}|{$this->token_hash}|{$expires}", (string) config('app.key'));
    }
}
