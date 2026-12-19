<?php

use App\Models\PageVisit;
use App\Models\Proposal;
use App\Models\SitePreview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('public_uploads'));

function previewPackage(array $files): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'preview-zip-');
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    foreach ($files as $name => $contents) {
        $zip->addFromString($name, $contents);
    }

    $zip->close();

    return new UploadedFile($path, 'sample.zip', 'application/zip', null, true);
}

function previewAdminSession(): array
{
    return [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'admin_role' => 'admin',
    ];
}

function uploadPreview($test, array $files, array $overrides = []): TestResponse
{
    return $test->withSession(previewAdminSession())->post(route('admin.site-previews.store'), array_merge([
        'title' => 'Client redesign',
        'client_name' => 'Acme',
        'max_views' => 3,
        'expires_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'package' => previewPackage($files),
    ], $overrides));
}

/** The iframe URL the viewer page hands to the browser, which carries the signed grant. */
function frameUrl(TestResponse $response): string
{
    preg_match('/<iframe[^>]+src="([^"]+)"/', $response->getContent(), $matches);

    return html_entity_decode($matches[1] ?? '');
}

/** Resolve a path relative to the frame document, as the browser would. */
function frameAsset(string $frameUrl, string $relative): string
{
    return substr($frameUrl, 0, strrpos($frameUrl, '/') + 1).$relative;
}

it('serves a packaged site through a signed grant and enforces the open limit', function () {
    uploadPreview($this, [
        'index.html' => '<!doctype html><link rel="stylesheet" href="styles/main.css"><h1>Sample</h1>',
        'styles/main.css' => 'h1{color:green}',
    ], ['max_views' => 1])->assertRedirect(route('admin.site-previews.index'));

    $preview = SitePreview::query()->firstOrFail();
    $token = $preview->share_token;
    Storage::disk('public_uploads')->assertExists($preview->storage_prefix.'/index.html');

    $this->withSession(previewAdminSession())->get(route('admin.site-previews.index'))
        ->assertOk()->assertSee('Client redesign')->assertSee(route('site-previews.show', $token))
        ->assertSee('data-sp-expires-at=', false);

    $this->flushSession();

    $viewer = $this->get(route('site-previews.show', $token))
        ->assertOk()
        ->assertSee('sandbox="allow-scripts"', false)
        ->assertSee('data-preview-expiry=', false)
        ->assertSee('assets/img/logo/logo-label.png')
        ->assertSee('Visit Turance website')
        ->assertSee('href="'.url('/').'" target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('Turance preview')
        ->assertDontSee('Admin view');
    $frame = frameUrl($viewer);

    // Asset requests must work with no session at all: sandboxed frames never send the cookie.
    $this->flushSession();
    $asset = $this->get($frame)
        ->assertOk()
        ->assertSee('<h1>Sample</h1>', false)
        ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($asset->headers->get('Content-Security-Policy'))
        ->toContain('sandbox allow-scripts')
        ->toContain("connect-src 'none'");
    expect($asset->headers->getCookies())->toBeEmpty();

    $this->get(frameAsset($frame, 'styles/main.css'))
        ->assertOk()->assertSee('h1{color:green}', false)
        ->assertHeader('Content-Type', 'text/css; charset=UTF-8');

    $this->get(route('site-previews.show', $token))->assertStatus(410);
    expect($preview->fresh()->view_count)->toBe(1);

    $this->withSession(previewAdminSession())->post(route('admin.site-previews.revoke', $preview))
        ->assertRedirect(route('admin.site-previews.index'));
    $this->get($frame)->assertNotFound();
});

it('rejects missing, forged and expired grants', function () {
    uploadPreview($this, ['index.html' => '<h1>Hi</h1>']);
    $preview = SitePreview::query()->firstOrFail();
    $token = $preview->share_token;

    $forged = now()->addHour()->timestamp.'.'.str_repeat('a', 64);
    $this->get("/preview/{$token}/v/{$forged}/index.html")->assertNotFound();
    $this->get("/preview/{$token}/site/index.html")->assertNotFound();

    $this->flushSession();
    $frame = frameUrl($this->get(route('site-previews.show', $token)));
    $this->get($frame)->assertOk();

    $this->travel(SitePreview::GRANT_MINUTES + 1)->minutes();
    $this->get($frame)->assertNotFound();
});

it('does not count opens by a signed-in admin', function () {
    uploadPreview($this, ['index.html' => '<h1>Hi</h1>'], ['max_views' => 1]);
    $preview = SitePreview::query()->firstOrFail();

    $this->withSession(previewAdminSession())->get(route('site-previews.show', $preview->share_token))
        ->assertOk()->assertSee('Admin view');
    $this->withSession(previewAdminSession())->get(route('site-previews.show', $preview->share_token))->assertOk();

    expect($preview->fresh()->view_count)->toBe(0);
});

it('never records preview URLs in visit analytics', function () {
    uploadPreview($this, ['index.html' => '<h1>Hi</h1>']);
    $preview = SitePreview::query()->firstOrFail();

    $this->flushSession();
    $frame = frameUrl($this->get(route('site-previews.show', $preview->share_token))->assertOk());
    $this->get($frame)->assertOk();

    expect(PageVisit::query()->where('path', 'like', '/preview/%')->count())->toBe(0);
});

it('accepts macOS Finder archives wrapped in a folder and skips unsupported files', function () {
    uploadPreview($this, [
        'dist/index.html' => '<img src="logo.svg">',
        'dist/logo.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>',
        'dist/assets/app.js.map' => '{}',
        'dist/.DS_Store' => 'junk',
        '__MACOSX/dist/._index.html' => 'junk',
    ])->assertSessionHasNoErrors()->assertSessionHas('status', fn ($status) => str_contains($status, 'Skipped 1 unsupported file'));

    $preview = SitePreview::query()->firstOrFail();
    $disk = Storage::disk('public_uploads');
    $disk->assertExists($preview->storage_prefix.'/index.html');
    $disk->assertExists($preview->storage_prefix.'/logo.svg');
    $disk->assertMissing($preview->storage_prefix.'/assets/app.js.map');
    $disk->assertMissing($preview->storage_prefix.'/dist/index.html');

    $this->flushSession();
    $frame = frameUrl($this->get(route('site-previews.show', $preview->share_token)));
    $this->get(frameAsset($frame, 'logo.svg'))->assertOk()->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');
});

it('rejects unsafe paths and packages without an index, and denies expired links', function () {
    uploadPreview($this, ['index.html' => '<h1>Hi</h1>', '../config.php' => '<?php echo 1;'])
        ->assertSessionHasErrors('package');
    uploadPreview($this, ['home.html' => '<h1>Hi</h1>'])->assertSessionHasErrors('package');

    expect(SitePreview::query()->count())->toBe(0);
    expect(Storage::disk('public_uploads')->allFiles())->toBeEmpty();

    uploadPreview($this, ['index.html' => '<h1>Hi</h1>'])->assertSessionHasNoErrors();

    $preview = SitePreview::query()->firstOrFail();
    $preview->update(['expires_at' => now()->subMinute()]);
    $this->flushSession();
    $this->get(route('site-previews.show', $preview->share_token))->assertStatus(410);
});

it('deletes a website preview and its files', function () {
    uploadPreview($this, ['index.html' => '<h1>Hi</h1>']);
    $preview = SitePreview::query()->firstOrFail();

    $this->withSession(previewAdminSession())->delete(route('admin.site-previews.destroy', $preview))
        ->assertRedirect(route('admin.site-previews.index'));

    expect(SitePreview::query()->count())->toBe(0);
    Storage::disk('public_uploads')->assertMissing($preview->storage_prefix.'/index.html');
});

it('creates a website preview with an ajax response and editable details', function () {
    $this->withSession(previewAdminSession())
        ->postJson(route('admin.site-previews.store'), [
            'title' => 'Original site',
            'client_name' => 'First client',
            'max_views' => 3,
            'expires_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'package' => previewPackage(['index.html' => '<h1>Hi</h1>']),
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'Preview link created with 1 file.');

    $preview = SitePreview::query()->firstOrFail();
    $token = $preview->share_token;

    $this->withSession(previewAdminSession())->get(route('admin.site-previews.index'))
        ->assertOk()
        ->assertSee('data-sp-ajax', false)
        ->assertSee(route('admin.site-previews.update', $preview));

    $this->withSession(previewAdminSession())
        ->patchJson(route('admin.site-previews.update', $preview), [
            'title' => 'Updated site',
            'client_name' => 'New client',
            'max_views' => 1,
            'expires_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ])
        ->assertOk()
        ->assertJsonPath('message', 'Preview details updated.');

    $preview->refresh();
    expect($preview->title)->toBe('Updated site')
        ->and($preview->client_name)->toBe('New client')
        ->and($preview->max_views)->toBe(1)
        ->and($preview->share_token)->toBe($token);

    $this->flushSession();
    $this->get(route('site-previews.show', $token))->assertOk()->assertSee('Updated site')->assertSee('New client');
    $this->get(route('site-previews.show', $token))->assertStatus(410);
});

it('validates preview edits and requires admin access', function () {
    uploadPreview($this, ['index.html' => '<h1>Hi</h1>']);
    $preview = SitePreview::query()->firstOrFail();

    $this->withSession(previewAdminSession())
        ->patchJson(route('admin.site-previews.update', $preview), [
            'title' => '',
            'max_views' => 0,
            'expires_at' => now()->subMinute()->format('Y-m-d H:i:s'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'max_views', 'expires_at']);

    expect($preview->fresh()->title)->toBe('Client redesign');

    $this->flushSession();
    $this->patchJson(route('admin.site-previews.update', $preview), [
        'title' => 'Unauthorized change',
        'max_views' => 1,
        'expires_at' => now()->addDay()->format('Y-m-d H:i:s'),
    ])->assertRedirect(route('admin.login'));
    expect($preview->fresh()->title)->toBe('Client redesign');
});

it('shares an existing proposal through a limited link and closes its old public URL', function () {
    $proposal = Proposal::query()->create([
        'proposal_number' => 'TT-PROP-PREVIEW-1',
        'public_token' => 'old-public-proposal-token',
        'title' => 'Website Redesign Proposal',
        'company_name' => 'Turance Technologies',
        'client_name' => 'Acme',
        'status' => 'sent',
    ]);

    $this->withSession(previewAdminSession())->post(route('admin.site-previews.proposal.store'), [
        'proposal_id' => $proposal->id,
        'max_views' => 1,
        'expires_at' => now()->addDay()->format('Y-m-d H:i:s'),
    ])->assertRedirect(route('admin.site-previews.index'));

    $preview = SitePreview::query()->where('proposal_id', $proposal->id)->firstOrFail();

    $this->withSession(previewAdminSession())->get(route('admin.proposals.show', $proposal))
        ->assertOk()->assertSee(route('site-previews.show', $preview->share_token));

    // Proposal links are revoked, never deleted, so the old public URL cannot reopen.
    $this->withSession(previewAdminSession())->delete(route('admin.site-previews.destroy', $preview))
        ->assertSessionHasErrors('preview');
    expect(SitePreview::query()->count())->toBe(1);

    $this->flushSession();
    $this->get(route('proposals.share', $proposal->public_token))->assertStatus(410);

    $frame = frameUrl($this->get(route('site-previews.show', $preview->share_token))->assertOk());
    $this->get($frame)->assertOk()->assertSee('Website Redesign Proposal');
    $this->get(route('site-previews.show', $preview->share_token))->assertStatus(410);

    expect($proposal->fresh()->status)->toBe('viewed');

    $this->withSession(previewAdminSession())->get(route('admin.proposals.show', $proposal))
        ->assertOk()->assertSee('Every limited link for this proposal')
        ->assertDontSee(route('site-previews.show', $preview->share_token));
});
