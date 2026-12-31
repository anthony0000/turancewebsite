<?php

namespace App\Http\Middleware;

use App\Models\PageVisit;
use App\Support\ContactAttribution;
use App\Support\Locales;
use App\Support\VisitCountryResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackPageVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        // First-touch details are needed while the page renders: the contact form reads them.
        if ($this->isPublicPageRequest($request)) {
            try {
                ContactAttribution::capture($request);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        $response = $next($request);

        if (! $this->isPublicPageRequest($request) || ! $this->isHtmlPage($response)) {
            return $response;
        }

        try {
            ContactAttribution::rememberPage($request);
        } catch (Throwable $exception) {
            report($exception);
        }

        // Artisan and the test suite render pages too; only real traffic becomes a visit.
        if (app()->runningInConsole()) {
            return $response;
        }

        try {
            static $tableReady;

            if ($tableReady === null) {
                $tableReady = Schema::hasTable('page_visits');
            }

            if (! $tableReady) {
                return $response;
            }

            $visit = PageVisit::query()->create([
                'path' => $request->getPathInfo(),
                'route_name' => $request->route()?->getName(),
                'page_group' => $this->resolvePageGroup($request),
                'session_id' => $request->hasSession() ? $request->session()->getId() : null,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
                'referrer' => Str::limit((string) $request->headers->get('referer'), 1000, ''),
            ]);

            if ($visit->ip_address) {
                app()->terminating(function () use ($visit): void {
                    try {
                        app(VisitCountryResolver::class)->resolve($visit->ip_address);
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                });
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $response;
    }

    private function isHtmlPage(Response $response): bool
    {
        if ($response->isRedirection() || $response->getStatusCode() >= 400) {
            return false;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');

        return $contentType === '' || str_contains($contentType, 'text/html');
    }

    private function isPublicPageRequest(Request $request): bool
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }

        if ($request->expectsJson() || $request->ajax()) {
            return false;
        }

        // Private client previews carry their share token in the path; never record them.
        if ($request->is('admin') || $request->is('admin/*') || $request->is('up') || $request->is('preview/*')) {
            return false;
        }

        $routeName = (string) $request->route()?->getName();

        return ! str_starts_with($routeName, 'admin.');
    }

    private function resolvePageGroup(Request $request): string
    {
        // Translations of a page count towards the same group.
        $routeName = Locales::routeName($request);

        return match (true) {
            $routeName === 'home' => 'Landing',
            $routeName === 'contact.show' => 'Contact',
            $routeName === 'service.show', str_starts_with($routeName, 'services.') => 'Services',
            default => 'Marketing',
        };
    }
}
