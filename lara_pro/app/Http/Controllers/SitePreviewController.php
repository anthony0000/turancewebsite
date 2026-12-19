<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\SitePreview;
use App\Support\AdminAccess;
use App\Support\SitePreviewPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SitePreviewController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $isAdmin = $this->viewerIsAdmin($request);

        $preview = DB::transaction(function () use ($token, $isAdmin): ?SitePreview {
            $preview = SitePreview::query()
                ->where('token_hash', SitePreview::hashToken($token))
                ->lockForUpdate()
                ->first();

            if (! $preview || ! $preview->isAvailable()) {
                return null;
            }

            // Admins checking a link should not use up the client's opens.
            if ($isAdmin) {
                return $preview;
            }

            if (! $preview->hasOpensRemaining()) {
                return null;
            }

            $preview->increment('view_count');

            if ($preview->proposal_id) {
                Proposal::query()->whereKey($preview->proposal_id)->where('status', 'sent')->update(['status' => 'viewed']);
            }

            return $preview;
        });

        if (! $preview) {
            return $this->unavailable();
        }

        $nonce = Str::random(24);

        return response()->view('site-previews.show', [
            'preview' => $preview,
            'frameUrl' => route('site-previews.asset', ['token' => $token, 'grant' => $preview->issueGrant(), 'path' => 'index.html']),
            'isAdminView' => $isAdmin,
            'nonce' => $nonce,
        ])
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Content-Security-Policy', "default-src 'none'; frame-src 'self'; script-src 'nonce-{$nonce}'; style-src 'unsafe-inline'; font-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
    }

    public function asset(Request $request, string $token, string $grant, ?string $path = null): Response
    {
        $preview = SitePreview::findByToken($token);

        if (! $preview || ! $preview->isAvailable() || ! $preview->grantIsValid($grant)) {
            return $this->notFound();
        }

        $path = SitePreviewPackage::safePath($path ?: 'index.html');
        $contentType = $path ? SitePreviewPackage::contentType($path) : null;

        if (! $path || ! $contentType) {
            return $this->notFound();
        }

        // The frame is sandboxed without allow-same-origin, so it runs in an opaque origin
        // and 'self' cannot match anything: name the real origin explicitly.
        $origin = $request->getSchemeAndHttpHost();
        $imageSources = "{$origin} data: blob:";

        if ($preview->proposal_id) {
            if ($path !== 'index.html') {
                return $this->notFound();
            }

            $proposal = Proposal::query()
                ->with(['template', 'settings', 'sections', 'pricingItems', 'timelines', 'teamMembers'])
                ->find($preview->proposal_id);

            if (! $proposal) {
                return $this->notFound();
            }

            $response = response()->view('admin.proposals.share', ['proposal' => $proposal]);
            // Proposal logos and cover images may be stored as absolute URLs.
            $imageSources .= ' https:';
        } else {
            $disk = Storage::disk(SitePreviewPackage::DISK);
            $storagePath = $preview->storage_prefix.'/'.$path;

            if (! $disk->exists($storagePath)) {
                return $this->notFound();
            }

            $response = response($disk->get($storagePath));
        }

        return $response
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', 'inline')
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            // Module scripts and fonts are CORS requests; from a sandboxed frame their Origin is "null".
            ->header('Access-Control-Allow-Origin', 'null')
            ->header('Content-Security-Policy', "sandbox allow-scripts; default-src 'none'; script-src {$origin} 'unsafe-inline' 'unsafe-eval' blob:; style-src {$origin} 'unsafe-inline'; img-src {$imageSources}; font-src {$origin} data:; connect-src 'none'; media-src {$origin} data: blob:; frame-src 'none'; frame-ancestors {$origin}; form-action 'none'; base-uri 'none'");
    }

    private function viewerIsAdmin(Request $request): bool
    {
        $sessionKey = (string) config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated');

        return (bool) $request->session()->get($sessionKey) && AdminAccess::can('site-previews');
    }

    private function notFound(): Response
    {
        return response('Not found', 404, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    private function unavailable(): Response
    {
        return response()->view('site-previews.unavailable', [], 410)
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }
}
