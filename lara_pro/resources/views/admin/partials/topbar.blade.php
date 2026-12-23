@php
    $displayName = trim(\App\Support\AdminAccess::displayName());
    $isGenericName = $displayName === '' || str_contains($displayName, '@') || in_array(mb_strtolower($displayName), ['admin', 'administrator'], true);
    $firstName = $isGenericName ? '' : \Illuminate\Support\Str::before($displayName, ' ');
    $initials = $isGenericName
        ? 'TT'
        : collect(preg_split('/\s+/', $displayName))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $isOverviewPage = request()->routeIs('admin.quotes.index');
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $adminPageGroup = match (true) {
        $isQuoteBuilder, $isInvoicePreview, $isInvoiceEditor, $isProjectPaymentWorkspace, $isProposalWorkspace, $isStaffContractWorkspace => 'Create',
        $isProjectManagementWorkspace, $isProjectFileWorkspace, $isCredentialWorkspace => 'Workspace',
        $isLetterWorkspace, $isQuoteArchive, $isSubaccountWorkspace, $isAdminProfile => 'Manage',
        default => 'Overview',
    };
@endphp

<header class="ad-top">
    <button class="ad-icon-button ad-top__menu" type="button" data-mobile-nav-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open navigation">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>

    <div class="ad-top__title">
        @if ($isOverviewPage)
            {{-- The server runs on UTC, so the browser corrects the date and greeting to local time. --}}
            <span data-admin-date>{{ now()->format('l, j F Y') }}</span>
            <h1><span data-admin-greeting>{{ $greeting }}</span>{{ $firstName !== '' ? ', '.$firstName : '' }}</h1>
        @else
            <span>{{ $adminPageGroup }}</span>
            <h1>{{ $adminPageTitle }}</h1>
        @endif
    </div>

    <div class="ad-top__actions">
        @if ($isFullAdmin)
            <button class="ad-search" type="button" data-command-open aria-label="Search clients, invoices and files" aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <span>Search clients, invoices, files</span>
            </button>
        @endif
        @if ($adminPageAction)
            <a class="{{ $adminPageAction[2] ? 'ad-button' : 'ad-button ad-button--quiet' }}" href="{{ route($adminPageAction[1]) }}">
                @if ($adminPageAction[2])
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                @endif
                {{ $adminPageAction[0] }}
            </a>
        @endif
        <button class="ad-icon-button ad-theme" type="button" data-theme-toggle aria-pressed="false" aria-label="Dark theme" title="Switch theme">
            <svg class="ad-theme__moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></svg>
            <svg class="ad-theme__sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M18.7 5.3l-1.4 1.4M6.7 17.3l-1.4 1.4"/></svg>
        </button>
        <details class="ad-profile">
            <summary aria-label="Open profile menu"><span class="ad-avatar">{{ $initials }}</span></summary>
            <div class="ad-profile__panel">
                <strong>{{ $displayName }}</strong>
                <p>{{ \App\Support\AdminAccess::email() }}</p>
                <a href="{{ route('admin.profile') }}">Profile &amp; settings</a>
                @if ($isFullAdmin)
                    <a href="{{ route('admin.subaccounts.index') }}">Staff accounts</a>
                @endif
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </div>
        </details>
    </div>
</header>
