<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Remembers how a visitor first reached the site (landing page, outside referrer, campaign
 * tags) and the last public page they viewed, so a contact enquiry can say where it came from.
 * Kept in the visitor's existing session; nothing is stored in an extra cookie.
 */
final class ContactAttribution
{
    public const SESSION_KEY = 'visit_attribution';

    public const LAST_PAGE_KEY = 'visit_last_public_path';

    public const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    /** Hosts we recognise, checked in order; the first fragment found in the host wins. */
    private const KNOWN_SOURCES = [
        'chatgpt' => ['ChatGPT', 'AI assistant'],
        'openai' => ['ChatGPT', 'AI assistant'],
        'perplexity' => ['Perplexity', 'AI assistant'],
        'gemini.google' => ['Gemini', 'AI assistant'],
        'claude.ai' => ['Claude', 'AI assistant'],
        'copilot' => ['Copilot', 'AI assistant'],
        'google.' => ['Google', 'Search'],
        'bing.' => ['Bing', 'Search'],
        'duckduckgo' => ['DuckDuckGo', 'Search'],
        'yahoo.' => ['Yahoo', 'Search'],
        'facebook' => ['Facebook', 'Social'],
        'fb.' => ['Facebook', 'Social'],
        'instagram' => ['Instagram', 'Social'],
        'linkedin' => ['LinkedIn', 'Social'],
        'lnkd.in' => ['LinkedIn', 'Social'],
        't.co' => ['X (Twitter)', 'Social'],
        'twitter' => ['X (Twitter)', 'Social'],
        'x.com' => ['X (Twitter)', 'Social'],
        'tiktok' => ['TikTok', 'Social'],
        'youtube' => ['YouTube', 'Social'],
        'whatsapp' => ['WhatsApp', 'Messaging'],
        'wa.me' => ['WhatsApp', 'Messaging'],
    ];

    /** Record first-touch details once per session, and campaign tags the first time any appear. */
    public static function capture(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $session = $request->session();
        $stored = $session->get(self::SESSION_KEY);
        $utm = self::utmFrom($request);

        if (! is_array($stored)) {
            $session->put(self::SESSION_KEY, [
                'landing_path' => self::clean($request->getRequestUri(), 500),
                'referrer' => self::externalReferrer($request),
                ...$utm,
            ]);

            return;
        }

        $hasCampaign = collect(self::UTM_KEYS)->contains(fn (string $key): bool => filled($stored[$key] ?? null));

        if (! $hasCampaign && array_filter($utm) !== []) {
            $session->put(self::SESSION_KEY, [...$stored, ...$utm]);
        }
    }

    public static function rememberPage(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::LAST_PAGE_KEY, self::clean($request->getPathInfo(), 500));
        }
    }

    /** @return array<string, string|null> */
    public static function current(Request $request): array
    {
        $stored = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
        $stored = is_array($stored) ? $stored : [];

        return [
            'landing_path' => $stored['landing_path'] ?? self::clean($request->getRequestUri(), 500),
            'referrer' => $stored['referrer'] ?? self::externalReferrer($request),
            ...collect(self::UTM_KEYS)->mapWithKeys(fn (string $key): array => [$key => $stored[$key] ?? self::utmFrom($request)[$key]])->all(),
        ];
    }

    /** The public page viewed just before this one, or null when the visitor arrived here first. */
    public static function previousPage(Request $request): ?string
    {
        $path = $request->hasSession() ? $request->session()->get(self::LAST_PAGE_KEY) : null;

        return is_string($path) && $path !== $request->getPathInfo() ? $path : null;
    }

    /**
     * A readable source and the kind of channel it is.
     *
     * @return array{0: string, 1: string}
     */
    public static function describe(?string $utmSource, ?string $utmMedium, ?string $referrer): array
    {
        if (filled($utmSource)) {
            $value = Str::lower(trim($utmSource));
            // Tags are usually bare names ("google") but sometimes hosts ("chatgpt.com").
            $known = self::fromHost($value) ?? self::fromHost($value.'.com');
            $medium = Str::lower(trim((string) $utmMedium));

            return [$known[0] ?? Str::of($utmSource)->replace(['_', '-'], ' ')->title()->toString(), match (true) {
                in_array($medium, ['cpc', 'ppc', 'paid', 'paidsocial', 'paid_social', 'paid-social', 'display', 'ads'], true) => 'Paid campaign',
                in_array($medium, ['email', 'newsletter'], true) => 'Email',
                // Organic posts and untagged-medium links keep the channel of the site they came from.
                $known !== null => $known[1],
                default => 'Campaign',
            }];
        }

        $host = $referrer ? parse_url($referrer, PHP_URL_HOST) : null;

        if (! is_string($host) || $host === '') {
            return ['Direct', 'Direct'];
        }

        $host = Str::lower(preg_replace('/^(www\.|m\.|l\.|lm\.)/i', '', $host));

        return self::fromHost($host) ?? [$host, 'Referral'];
    }

    public static function device(?string $userAgent): array
    {
        $ua = Str::lower((string) $userAgent);
        $isBot = $ua === '' || Str::contains($ua, ['bot', 'spider', 'crawler', 'headless', 'slurp', 'facebookexternalhit', 'preview', 'curl/', 'wget/', 'python-requests']);

        $device = match (true) {
            $isBot => 'Bot',
            Str::contains($ua, ['ipad', 'tablet']) || (Str::contains($ua, 'android') && ! Str::contains($ua, 'mobile')) => 'Tablet',
            Str::contains($ua, ['mobi', 'iphone', 'ipod']) => 'Mobile',
            Str::contains($ua, ['windows', 'macintosh', 'linux', 'cros']) => 'Desktop',
            default => 'Unknown',
        };

        return [$device, $isBot];
    }

    /**
     * A fragment ending in "." names a site on any domain ending ("google." matches google.com.ng);
     * one with an inner dot is a whole domain or its subdomain; a bare word may appear anywhere.
     *
     * @return array{0: string, 1: string}|null
     */
    private static function fromHost(string $host): ?array
    {
        foreach (self::KNOWN_SOURCES as $fragment => $source) {
            $matches = match (true) {
                str_ends_with($fragment, '.') => str_starts_with($host, $fragment) || str_contains($host, '.'.$fragment),
                str_contains($fragment, '.') => $host === $fragment || str_starts_with($host, $fragment.'.') || str_ends_with($host, '.'.$fragment),
                default => str_contains($host, $fragment),
            };

            if ($matches) {
                return $source;
            }
        }

        return null;
    }

    /** @return array<string, string|null> */
    private static function utmFrom(Request $request): array
    {
        return collect(self::UTM_KEYS)->mapWithKeys(function (string $key) use ($request): array {
            $value = $request->query($key);

            return [$key => is_string($value) && trim($value) !== '' ? self::clean($value, 150) : null];
        })->all();
    }

    private static function externalReferrer(Request $request): ?string
    {
        $referrer = (string) $request->headers->get('referer');
        $host = parse_url($referrer, PHP_URL_HOST);

        if (! is_string($host) || $host === '' || Str::lower($host) === Str::lower($request->getHost())) {
            return null;
        }

        return self::clean($referrer, 1000);
    }

    private static function clean(string $value, int $limit): string
    {
        return Str::limit(trim(preg_replace('/[\x00-\x1F\x7F]+/u', '', $value) ?? ''), $limit, '');
    }
}
