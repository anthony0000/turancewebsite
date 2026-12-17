<?php

use App\Models\Project;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function adminSearchSession(User $user): array
{
    return [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'admin_user_id' => $user->id,
        'admin_user_name' => $user->name,
        'admin_role' => $user->role,
        'admin_permissions' => $user->permissions ?? [],
        'luxury_quote_admin_email' => $user->email,
    ];
}

beforeEach(function () {
    Project::query()->create([
        'project_number' => 'TT-PRJ-HARBOR',
        'name' => 'Harbor Platform',
        'client_company' => 'Harbor Technology',
        'status' => 'active',
    ]);
});

it('finds records for a full admin and treats wildcards as plain text', function () {
    $admin = User::factory()->create(['role' => AdminAccess::ROLE_ADMIN, 'permissions' => []]);
    $session = adminSearchSession($admin);

    $this->withSession($session)
        ->getJson(route('admin.search', ['q' => 'HARBOR']))
        ->assertOk()
        ->assertJsonCount(1, 'results')
        ->assertJsonPath('results.0.type', 'Project')
        ->assertJsonPath('results.0.title', 'Harbor Platform');

    $this->withSession($session)->getJson(route('admin.search', ['q' => '%%']))->assertOk()->assertJsonCount(0, 'results');
    $this->withSession($session)->getJson(route('admin.search', ['q' => 'h']))->assertOk()->assertJsonCount(0, 'results');
});

it('keeps record search away from staff accounts', function () {
    $staff = User::factory()->create(['role' => AdminAccess::ROLE_SUBACCOUNT, 'permissions' => ['projects']]);

    $this->withSession(adminSearchSession($staff))
        ->getJson(route('admin.search', ['q' => 'harbor']))
        ->assertForbidden();
});
