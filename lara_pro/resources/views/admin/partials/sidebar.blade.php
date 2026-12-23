@php
    $homeRoute = match (true) {
        $canInvoices => 'admin.quotes.index',
        $canProposals => 'admin.proposals.index',
        $canPipeline => 'admin.pipeline.index',
        $canSitePreviews => 'admin.site-previews.index',
        $canStaffContracts => 'admin.staff-contracts.index',
        $canProjects => 'admin.projects.index',
        default => 'admin.profile',
    };

    // Staff without workspace rights open the read-only project list instead of the dashboard.
    $managesProjects = $isFullAdmin || $canProjectManagement;

    // Each row: allowed, label, route, active, icon paths.
    $navGroups = [
        '' => [
            [$canInvoices, 'Overview', 'admin.quotes.index', request()->routeIs('admin.quotes.index'), '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>'],
            [$canPipeline, 'Pipeline', 'admin.pipeline.index', $isPipelineWorkspace, '<path d="M3 4h18l-7 8v6l-4 2v-8z"/>'],
            [$canActivity, 'Website visits', 'admin.visits.index', $isVisitAnalytics, '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>'],
            [$canActivity, 'Contact page', 'admin.contact-insights.index', $isContactInsights, '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>'],
            [$canActivity, 'Activity', 'admin.quotes.activity', $isQuoteActivity, '<path d="M3 17l6-6 4 4 8-8"/>'],
            [$canInsights, 'Insights', 'admin.quotes.insights', $isQuoteInsights, '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-4 10.5c.7.7 1 1.5 1 2.5h6c0-1 .3-1.8 1-2.5A6 6 0 0 0 12 3z"/>'],
            [$canPromotion, 'Promotion', 'admin.quotes.promotion', $isQuotePromotion, '<path d="M4 9v6h4l6 5V4L8 9z"/><path d="M18 9.5a4 4 0 0 1 0 5"/>'],
        ],
        'Create' => [
            [$canInvoices, 'Invoices', 'admin.quotes.create', $isQuoteBuilder || $isInvoicePreview || $isInvoiceEditor, '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>'],
            [$canInvoices, 'Project payments', 'admin.project-payments.index', $isProjectPaymentWorkspace, '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/>'],
            [$canProposals, 'Proposals', 'admin.proposals.index', $isProposalWorkspace, '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/>'],
            [$canSitePreviews, 'Site previews', 'admin.site-previews.index', $isSitePreviewWorkspace, '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M8 13l-2 2 2 2M16 13l2 2-2 2"/>'],
            [$canStaffContracts, 'Staff contracts', 'admin.staff-contracts.index', $isStaffContractWorkspace, '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/><path d="m17 11 2 2 3-4"/>'],
        ],
        'Workspace' => [
            [$canProjects, 'Projects', $managesProjects ? 'admin.project-management.dashboard' : 'admin.project-management.projects', $managesProjects ? $isProjectManagementWorkspace : request()->routeIs('admin.project-management.projects*'), '<path d="M3 7h7l2 2h9v10H3z"/>'],
            [$canProjects, 'File management', 'admin.projects.index', $isProjectFileWorkspace, '<path d="M4 4h10l6 6v10H4z"/><path d="M14 4v6h6"/>'],
            [$canProjects && $isFullAdmin, 'Credentials', 'admin.credentials.index', $isCredentialWorkspace, '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3"/>'],
        ],
        'Manage' => [
            [$canLetters, 'Letterhead', 'admin.letters.create', $isLetterWorkspace, '<path d="M6 3h12v18H6z"/><path d="M9 7h6"/>'],
            [$canArchive, 'Archive', 'admin.quotes.archive', $isQuoteArchive, '<rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v11h14V9M10 13h4"/>'],
            [$isFullAdmin, 'Staff accounts', 'admin.subaccounts.index', $isSubaccountWorkspace, '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 2.9-5.5 6.5-5.5s6 2 6.5 5.5"/><path d="M16 5a3.5 3.5 0 0 1 0 6.5M18.5 15c1.8.7 2.8 2.4 3 5"/>'],
            [true, 'Profile & settings', 'admin.profile', $isAdminProfile, '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>'],
        ],
    ];
@endphp

<aside class="ad-side" id="admin-sidebar" aria-label="Admin navigation" data-admin-sidebar>
    <div class="ad-side__top">
        <a class="ad-brand" href="{{ route($homeRoute) }}">
            <span class="ad-brand__mark" aria-hidden="true"><img src="{{ asset('/assets/img/logo/favicon.png') }}" width="60" height="68" alt="" decoding="async"></span>
            <span class="ad-brand__copy"><strong>{{ $brandName }}</strong><span>Admin workspace</span></span>
        </a>
        <button class="ad-side__toggle" type="button" data-sidebar-toggle aria-expanded="true" aria-label="Collapse navigation">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
        </button>
        <button class="ad-side__close" type="button" data-mobile-nav-close aria-label="Close navigation">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <nav class="ad-nav" aria-label="Main">
        @foreach ($navGroups as $groupLabel => $items)
            @php($items = array_filter($items, fn (array $item): bool => (bool) $item[0]))
            @continue($items === [])
            @if ($groupLabel !== '')
                <span class="ad-nav__label">{{ $groupLabel }}</span>
            @endif
            @foreach ($items as [, $label, $routeName, $active, $icon])
                <a class="admin-nav-link{{ $active ? ' active' : '' }}" href="{{ route($routeName) }}" title="{{ $label }}" @if ($active) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg>
                    <strong>{{ $label }}</strong>
                </a>
            @endforeach
        @endforeach
    </nav>
</aside>
<div class="ad-side-overlay" data-mobile-nav-close></div>
