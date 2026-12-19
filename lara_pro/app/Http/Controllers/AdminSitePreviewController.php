<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\SitePreview;
use App\Support\AdminAccess;
use App\Support\SitePreviewPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;

class AdminSitePreviewController extends Controller
{
    public function index(): View
    {
        $previews = SitePreview::query()->latest('id')->get();
        $canProposals = AdminAccess::can('proposals');

        return view('admin.site-previews.index', [
            'previews' => $previews,
            'stats' => [
                'active' => $previews->filter->isActive()->count(),
                'opens' => $previews->sum('view_count'),
            ],
            'canProposals' => $canProposals,
            'proposals' => $canProposals
                ? Proposal::query()->latest('id')->limit(100)->get(['id', 'proposal_number', 'title', 'client_name', 'client_company'])
                : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'client_name' => ['nullable', 'string', 'max:150'],
            'max_views' => ['required', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['required', 'date', 'after:now'],
            'package' => ['required', File::types(['zip'])->max('50mb')],
        ]);

        $token = Str::random(64);
        $prefix = 'site-previews/'.Str::uuid();
        $result = SitePreviewPackage::store($data['package'], $prefix);

        try {
            SitePreview::query()->create([
                'title' => $data['title'],
                'client_name' => $data['client_name'] ?? null,
                'token_hash' => SitePreview::hashToken($token),
                'share_token' => $token,
                'storage_prefix' => $prefix,
                'max_views' => $data['max_views'],
                'expires_at' => $data['expires_at'],
                'created_by' => AdminAccess::currentUser()?->id,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk(SitePreviewPackage::DISK)->deleteDirectory($prefix);

            throw $exception;
        }

        $status = 'Preview link created with '.$result['stored'].' '.Str::plural('file', $result['stored']).'.';

        if ($result['skipped'] !== []) {
            $count = count($result['skipped']);
            $status .= ' Skipped '.$count.' unsupported '.Str::plural('file', $count).': '
                .implode(', ', array_slice($result['skipped'], 0, 3)).($count > 3 ? '…' : '').'.';
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $status], 201);
        }

        return redirect()->route('admin.site-previews.index')->with('status', $status);
    }

    public function update(Request $request, SitePreview $sitePreview): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'client_name' => ['nullable', 'string', 'max:150'],
            'max_views' => ['required', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['required', 'date', 'after:now'],
        ]);

        $sitePreview->update([
            'title' => $data['title'],
            'client_name' => $data['client_name'] ?? null,
            'max_views' => $data['max_views'],
            'expires_at' => $data['expires_at'],
        ]);

        $status = 'Preview details updated.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $status]);
        }

        return redirect()->route('admin.site-previews.index')->with('status', $status);
    }

    public function storeProposal(Request $request): RedirectResponse
    {
        abort_unless(AdminAccess::can('proposals'), 403);

        $data = $request->validate([
            'proposal_id' => ['required', 'integer', 'exists:proposals,id'],
            'max_views' => ['required', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['required', 'date', 'after:now'],
        ]);

        $proposal = Proposal::query()->findOrFail($data['proposal_id']);
        $token = Str::random(64);

        SitePreview::query()->create([
            'title' => $proposal->title,
            'client_name' => $proposal->client_company ?: $proposal->client_name,
            'token_hash' => SitePreview::hashToken($token),
            'share_token' => $token,
            'storage_prefix' => null,
            'proposal_id' => $proposal->id,
            'max_views' => $data['max_views'],
            'expires_at' => $data['expires_at'],
            'created_by' => AdminAccess::currentUser()?->id,
        ]);

        return redirect()->route('admin.site-previews.index')
            ->with('status', 'Limited proposal link created. The proposal’s older unrestricted link is now disabled.');
    }

    public function revoke(SitePreview $sitePreview): RedirectResponse
    {
        if ($sitePreview->revoked_at === null) {
            $sitePreview->update(['revoked_at' => now()]);
        }

        return redirect()->route('admin.site-previews.index')->with('status', 'Preview link revoked. Anyone viewing it loses access immediately.');
    }

    public function destroy(SitePreview $sitePreview): RedirectResponse
    {
        // A proposal's limited-link rows are what keep its old unrestricted /p/ URL closed,
        // so proposal links can only be revoked, never deleted.
        if ($sitePreview->proposal_id) {
            return redirect()->route('admin.site-previews.index')
                ->withErrors(['preview' => 'Proposal links can be revoked but not deleted, so the proposal’s old public link stays closed.']);
        }

        if ($sitePreview->storage_prefix) {
            Storage::disk(SitePreviewPackage::DISK)->deleteDirectory($sitePreview->storage_prefix);
        }

        $sitePreview->delete();

        return redirect()->route('admin.site-previews.index')->with('status', 'Preview and its uploaded files deleted.');
    }
}
