@extends('admin.layouts.app')

@section('title', 'File management | Admin')

@section('content')
    @php
        $previewableMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        $storageLabel = static function (int $bytes): string {
            if ($bytes < 1024) return number_format($bytes).' B';
            if ($bytes < 1048576) return number_format($bytes / 1024, 1).' KB';
            if ($bytes < 1073741824) return number_format($bytes / 1048576, 1).' MB';
            return number_format($bytes / 1073741824, 1).' GB';
        };
        $fileTone = static fn ($file): string => match ($file->fileKind()) {
            'PDF' => 'pdf', 'Image' => 'image', 'Document' => 'document',
            'Spreadsheet' => 'spreadsheet', default => 'file',
        };
    @endphp

    <div class="fm-page">
        <form class="fm-search" method="GET" action="{{ route('admin.projects.index') }}" role="search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg>
            <input type="search" name="q" value="{{ $filters['search'] }}" placeholder="Search documents, folders, projects or descriptions" aria-label="Search file library">
            @if ($filters['scope'] !== 'all')<input type="hidden" name="scope" value="{{ $filters['scope'] }}">@endif
            <kbd>/</kbd>
        </form>

        <header class="fm-heading">
            <div>
                @unless ($canManageProjectFiles)
                    <h1>Shared project files</h1>
                @endunless
                <p>{{ $canManageProjectFiles ? 'Organise company documents and every project file in one secure library.' : 'Find the project documents that have been shared with you.' }}</p>
            </div>
            <div class="fm-heading__actions">
                @if ($canManageProjectFiles)
                    <button class="button" type="button" data-upload-open><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 14v5h14v-5"/></svg>Add files</button>
                    <a class="ghost-button" href="{{ route('admin.project-management.dashboard') }}">Project management</a>
                @endif
            </div>
        </header>

        <nav class="fm-tabs" aria-label="Document library views">
            <a class="{{ $filters['scope'] === 'all' && $filters['sharing'] === 'all' ? 'active' : '' }}" href="{{ route('admin.projects.index') }}">All files <span>{{ number_format($fileCount) }}</span></a>
            @if ($canManageProjectFiles)<a class="{{ $filters['scope'] === 'company' ? 'active' : '' }}" href="{{ route('admin.projects.index', ['scope' => 'company']) }}">Company documents <span>{{ number_format($companyFileCount) }}</span></a>@endif
            <a class="{{ $filters['scope'] === 'project' && $filters['sharing'] === 'all' ? 'active' : '' }}" href="{{ route('admin.projects.index', ['scope' => 'project']) }}">Project files <span>{{ number_format($projectFileCount) }}</span></a>
            <a class="{{ $filters['sharing'] === 'shared' ? 'active' : '' }}" href="{{ route('admin.projects.index', ['sharing' => 'shared']) }}">Shared <span>{{ number_format($sharedFileCount) }}</span></a>
        </nav>

        @if ($canManageProjectFiles)
            <section class="fm-summary" aria-label="Document library summary">
                <article><span class="fm-summary__icon fm-summary__icon--gold"><svg viewBox="0 0 24 24"><path d="M4 7h6l2 2h8v10H4z"/><path d="M4 7V5h6l2 2"/></svg></span><div><small>Total files</small><strong>{{ number_format($fileCount) }}</strong></div></article>
                <article><span class="fm-summary__icon fm-summary__icon--blue"><svg viewBox="0 0 24 24"><path d="M6 3h9l3 3v15H6z"/><path d="M15 3v4h4"/></svg></span><div><small>Company documents</small><strong>{{ number_format($companyFileCount) }}</strong></div></article>
                <article><span class="fm-summary__icon fm-summary__icon--green"><svg viewBox="0 0 24 24"><path d="M4 7h16v13H4z"/><path d="M8 7V4h8v3"/></svg></span><div><small>Project collections</small><strong>{{ number_format($projectCount) }}</strong></div></article>
                <article><span class="fm-summary__icon fm-summary__icon--slate"><svg viewBox="0 0 24 24"><path d="M6 10V8a6 6 0 0 1 12 0v2"/><rect x="4" y="10" width="16" height="10" rx="2"/></svg></span><div><small>Storage used</small><strong>{{ $storageLabel($storageUsed) }}</strong></div></article>
            </section>

            <section class="fm-section">
                <div class="fm-section__head"><div><span class="eyebrow">Collections</span><h2>Browse by location</h2></div><a href="#document-library">View all files</a></div>
                <div class="fm-folders">
                    <a class="fm-folder fm-folder--company" href="{{ route('admin.projects.index', ['scope' => 'company']) }}"><span class="fm-folder__icon"><svg viewBox="0 0 24 24"><path d="M3 8h18v12H3z"/><path d="M7 8V4h10v4M8 12h8M8 16h5"/></svg></span><span><strong>Company documents</strong><small>Policies, finance, HR and operations</small></span><b>{{ number_format($companyFileCount) }}</b></a>
                    @foreach ($projects->take(5) as $project)
                        <a class="fm-folder" href="{{ route('admin.projects.index', ['scope' => 'project', 'project' => $project->id]) }}"><span class="fm-folder__icon"><svg viewBox="0 0 24 24"><path d="M3 7h7l2 2h9v11H3z"/><path d="M3 7V5h7l2 2"/></svg></span><span><strong>{{ $project->name }}</strong><small>{{ $project->project_number }}</small></span><b>{{ number_format($project->files_count) }}</b></a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($recentFiles->isNotEmpty())
            <section class="fm-section">
                <div class="fm-section__head"><div><span class="eyebrow">Quick access</span><h2>Recent files</h2></div></div>
                <div class="fm-recents">
                    @foreach ($recentFiles as $file)
                        <article class="fm-recent"><span class="fm-file-icon fm-file-icon--{{ $fileTone($file) }}">{{ strtoupper(substr($file->fileKind(), 0, 1)) }}</span><div><strong title="{{ $file->original_name }}">{{ $file->original_name }}</strong><small>{{ $file->locationLabel() }}</small></div><a href="{{ route('admin.projects.files.download', $file) }}" aria-label="Download {{ $file->original_name }}"><svg viewBox="0 0 24 24"><path d="M12 4v11"/><path d="m7 11 5 5 5-5"/><path d="M5 20h14"/></svg></a></article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($canViewProjectFiles)
            <section id="document-library" class="fm-library">
                <div class="fm-section__head"><div><span class="eyebrow">Library</span><h2>{{ $canManageProjectFiles ? 'All documents' : 'Shared project files' }}</h2></div><span class="fm-result-count">{{ number_format($files->total()) }} result{{ $files->total() === 1 ? '' : 's' }}</span></div>
                <form class="fm-filters" method="GET" action="{{ route('admin.projects.index') }}">
                    <div class="fm-filters__top">
                        <div class="field fm-filter-search"><label for="library-search">Search documents</label><div class="fm-filter-search__control"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg><input id="library-search" type="search" name="q" value="{{ $filters['search'] }}" placeholder="Search by file name or description"></div></div>
                        <div class="fm-filters__actions">
                            @if (collect($filters)->except(['sort'])->filter(fn ($value) => ! in_array($value, ['', 'all', 0], true))->isNotEmpty())<a class="fm-clear" href="{{ route('admin.projects.index') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>Reset</a>@endif
                            <button class="button fm-filter-submit" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>Apply filters</button>
                        </div>
                    </div>
                    <div class="fm-filters__controls">
                        @if ($canManageProjectFiles)<div class="field"><label for="scope-filter">Location</label><select id="scope-filter" name="scope"><option value="all">Everywhere</option><option value="company" @selected($filters['scope'] === 'company')>Company documents</option><option value="project" @selected($filters['scope'] === 'project')>Project files</option></select></div>@endif
                        <div class="field"><label for="project-filter">Project</label><select id="project-filter" name="project"><option value="">All projects</option>@foreach($projects as $project)<option value="{{ $project->id }}" @selected($filters['projectFilter'] === $project->id)>{{ $project->name }}</option>@endforeach</select></div>
                        @if ($canManageProjectFiles)<div class="field"><label for="folder-filter">Company folder</label><select id="folder-filter" name="folder"><option value="">All folders</option>@foreach($availableFolders as $folder)<option value="{{ $folder }}" @selected($filters['folderFilter'] === $folder)>{{ $folder }}</option>@endforeach</select></div>@endif
                        <div class="field"><label for="type-filter">File type</label><select id="type-filter" name="type"><option value="all">All types</option><option value="pdf" @selected($filters['type'] === 'pdf')>PDF</option><option value="document" @selected($filters['type'] === 'document')>Documents</option><option value="spreadsheet" @selected($filters['type'] === 'spreadsheet')>Spreadsheets</option><option value="image" @selected($filters['type'] === 'image')>Images</option><option value="other" @selected($filters['type'] === 'other')>Other</option></select></div>
                        <div class="field"><label for="sharing-filter">Access</label><select id="sharing-filter" name="sharing"><option value="all">Any access</option><option value="private" @selected($filters['sharing'] === 'private')>Private</option><option value="shared" @selected($filters['sharing'] === 'shared')>Shared</option></select></div>
                        <div class="field"><label for="sort-filter">Sort by</label><select id="sort-filter" name="sort"><option value="newest">Newest first</option><option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest first</option><option value="name" @selected($filters['sort'] === 'name')>File name</option><option value="size" @selected($filters['sort'] === 'size')>Largest first</option></select></div>
                    </div>
                </form>

                @if ($files->isNotEmpty())
                    <div class="fm-file-list"><div class="fm-file-row fm-file-row--head"><span>Name</span><span>Location</span><span>Owner</span><span>Updated</span><span>Access</span><span>Actions</span></div>
                        @foreach ($files as $file)
                            <article class="fm-file-row" data-project-file-item="{{ $file->id }}">
                                <div class="fm-file-name"><span class="fm-file-icon fm-file-icon--{{ $fileTone($file) }}">{{ strtoupper(substr($file->fileKind(), 0, 1)) }}</span><span><strong data-project-file-name>{{ $file->original_name }}</strong><small data-project-file-meta>{{ $file->fileKind() }} · {{ $file->sizeLabel() }}@if($file->folder) · {{ $file->folder }}@endif</small>@if($file->description)<em data-project-file-description>{{ $file->description }}</em>@endif</span></div>
                                <div class="fm-file-cell"><small>Location</small>@if ($file->project)<a href="{{ route('admin.projects.show', $file->project) }}">{{ $file->project->name }}</a><span>{{ $file->project->project_number }}</span>@else<strong>Company documents</strong><span>{{ $file->folder ?: 'General' }}</span>@endif</div>
                                <div class="fm-file-cell"><small>Owner</small><strong>{{ $file->uploader?->name ?: 'Administrator' }}</strong></div>
                                <div class="fm-file-cell"><small>Updated</small><strong>{{ optional($file->updated_at)->format('M d, Y') }}</strong><span>{{ optional($file->updated_at)->diffForHumans() }}</span></div>
                                <div class="fm-file-cell"><small>Access</small><span class="file-access-badge file-access-badge--{{ $file->is_shared ? 'shared' : 'private' }}">@if($file->is_shared)<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 14.5 14.5 9.5"/><path d="m7.5 16.5-1.7 1.7a3 3 0 0 1-4.2-4.2l3.2-3.2A3 3 0 0 1 9 10.7"/><path d="M15 13.3a3 3 0 0 1 .2-4.1L18.4 6a3 3 0 0 1 4.2 4.2l-1.7 1.7"/></svg>Shared @else<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>Private @endif</span></div>
                                <div class="fm-file-actions">
                                    @if (in_array($file->mime_type, $previewableMimes, true))
                                        <a class="fm-icon-action" href="{{ route('admin.projects.files.preview', $file) }}" data-file-preview data-file-name="{{ $file->original_name }}" data-download-url="{{ route('admin.projects.files.download', $file) }}" title="Preview" aria-label="Preview {{ $file->original_name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg></a>
                                    @endif
                                    <a class="fm-icon-action" href="{{ route('admin.projects.files.download', $file) }}" title="Download" aria-label="Download {{ $file->original_name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11"/><path d="m7 11 5 5 5-5"/><path d="M5 20h14"/></svg></a>
                                    @if ($canManageProjectFiles)
                                        @include('admin.projects.partials.file-update-form', ['file' => $file, 'returnTo' => 'index', 'compact' => true])
                                        <details class="fm-more-menu">
                                            <summary title="More actions" aria-label="More actions for {{ $file->original_name }}"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg></summary>
                                            <div class="fm-more-menu__panel">
                                                <form method="POST" action="{{ route('admin.projects.files.share', $file) }}">@csrf<input type="hidden" name="return_to" value="index"><button type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 13.5 15.5 6.5"/><path d="M13 5h4v4"/><path d="M17 13v5H6V7h5"/></svg>{{ $file->is_shared ? 'Revoke link' : 'Create share link' }}</button></form>
                                                <form method="POST" action="{{ route('admin.projects.files.destroy', $file) }}" onsubmit="return confirm('Remove this file from the document library?');">@csrf @method('DELETE')<input type="hidden" name="return_to" value="index"><button class="is-danger" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5"/></svg>Remove document</button></form>
                                            </div>
                                        </details>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                    @if ($files->hasPages())<div class="fm-pagination">{{ $files->onEachSide(1)->links() }}</div>@endif
                @else
                    <div class="fm-empty"><span class="fm-folder__icon"><svg viewBox="0 0 24 24"><path d="M3 7h7l2 2h9v11H3z"/><path d="M8 13h8"/></svg></span><strong>No documents match this view</strong><p>{{ $filters['search'] ? 'Try a broader search or clear the active filters.' : 'Upload the first document to begin building the library.' }}</p>@if($canManageProjectFiles)<button class="button" type="button" data-upload-open>Add files</button>@endif</div>
                @endif
            </section>
        @else
            <section class="fm-empty"><strong>File access is limited for this account.</strong><p>Ask a project administrator to add you to a project team and share the documents you need.</p></section>
        @endif

        @if ($canManageProjectFiles)
            <div id="upload-document" class="fm-upload-modal" data-upload-modal hidden>
                <button class="fm-upload-modal__backdrop" type="button" data-upload-close aria-label="Close upload dialog"></button>
                <section class="fm-upload-dialog" role="dialog" aria-modal="true" aria-labelledby="upload-dialog-title">
                    <header class="fm-upload-dialog__head">
                        <div><span class="eyebrow">Add to the library</span><h2 id="upload-dialog-title">Upload files</h2><p>Files remain private until you create a share link.</p></div>
                        <button class="fm-upload-dialog__close" type="button" data-upload-close aria-label="Close"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                    </header>
                    <form method="POST" action="{{ route('admin.projects.files.external.store') }}" enctype="multipart/form-data" data-project-file-upload>
                        @csrf
                        <div class="fm-upload-primary">
                            <div class="field"><label for="document-scope">Save to</label><select id="document-scope" name="document_scope" data-document-scope required><option value="company" @selected(old('document_scope') === 'company' || $projects->isEmpty())>Company documents</option><option value="project" @selected(old('document_scope', $projects->isEmpty() ? 'company' : 'project') === 'project')>Project files</option></select></div>
                            <div class="field" data-project-select><label for="external-project-id">Project</label><select id="external-project-id" name="project_id"><option value="">Choose a project</option>@foreach ($projects as $project)<option value="{{ $project->id }}" @selected((string) old('project_id') === (string) $project->id)>{{ $project->name }} · {{ $project->project_number }}</option>@endforeach</select></div>
                        </div>
                        <div class="field fm-file-picker">
                            <label for="external-project-file">Documents</label>
                            <div class="fm-dropzone" data-file-dropzone role="button" tabindex="0" aria-describedby="file-upload-help">
                                <input id="external-project-file" type="file" name="files[]" multiple aria-required="true" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx,.txt,.rtf,.jpg,.jpeg,.png,.webp,.zip" data-file-input>
                                <span class="fm-dropzone__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 16V5"/><path d="m7.5 9.5 4.5-4.5 4.5 4.5"/><path d="M5 15v4h14v-4"/></svg></span>
                                <span class="fm-dropzone__copy"><strong>Drop files here</strong><small>or click to browse</small></span>
                                <span class="fm-dropzone__limit">Up to 10 files</span>
                            </div>
                            <small id="file-upload-help">PDF, Office, image, text or ZIP · maximum 50 MB per file</small>
                            <div class="fm-upload-queue" data-file-queue hidden aria-live="polite"></div>
                        </div>
                        <details class="fm-upload-optional">
                            <summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Add folder and description <span>Optional</span></summary>
                            <div class="fm-upload-optional__fields">
                                <div class="field"><label for="document-folder">Folder</label><input id="document-folder" type="text" name="folder" maxlength="100" value="{{ old('folder') }}" placeholder="e.g. Legal or Deliverables"></div>
                                <div class="field"><label for="external-project-description">Description</label><textarea id="external-project-description" name="description" rows="3" maxlength="500" placeholder="Add a short note about this document">{{ old('description') }}</textarea></div>
                            </div>
                        </details>
                        @error('document_scope')<p class="form-error">{{ $message }}</p>@enderror @error('project_id')<p class="form-error">{{ $message }}</p>@enderror @error('folder')<p class="form-error">{{ $message }}</p>@enderror @error('files')<p class="form-error">{{ $message }}</p>@enderror @error('files.*')<p class="form-error">{{ $message }}</p>@enderror @error('file')<p class="form-error">{{ $message }}</p>@enderror
                        <div class="tt-project-upload-progress" data-project-file-progress hidden><div class="tt-project-upload-progress__head"><span data-project-file-progress-label>Preparing upload</span><strong data-project-file-progress-value>0%</strong></div><div class="tt-project-upload-progress__track" role="progressbar" aria-label="File upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-project-file-progress-track><span data-project-file-progress-fill></span></div><span class="tt-project-upload-progress__detail" data-project-file-progress-detail>Getting the file ready…</span></div>
                        <p class="form-help" data-project-file-status role="status" aria-live="polite"></p>
                        <footer class="fm-upload-dialog__actions"><button class="ghost-button" type="button" data-upload-close>Cancel</button><button class="button" type="submit" data-project-file-submit>Upload files</button></footer>
                    </form>
                </section>
            </div>
        @endif

        @include('admin.projects.partials.file-preview-modal')
    </div>
@endsection

@push('styles')
<style>
@layer admin-base {
    .fm-page{--fm-border:light-dark(#ece6d9, #322D27);--fm-muted:light-dark(#6f6757, #A79F94);--fm-ink:light-dark(#17150f, #F6EDE2);display:grid;gap:28px;max-width:1500px;margin:0 auto;padding-bottom:40px}.fm-page svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}.fm-search{display:flex;align-items:center;gap:12px;min-height:48px;padding:0 15px;border:1px solid light-dark(#ece6d9, #322D27);border-radius:12px;background:light-dark(#faf6ec, #25211C);color:light-dark(#6f6757, #A79F94)}.fm-search input{flex:1;border:0!important;background:transparent!important;box-shadow:none!important;padding:0!important}.fm-search kbd{display:grid;place-items:center;min-width:24px;height:24px;border:1px solid light-dark(#ece6d9, #322D27);border-radius:6px;background:light-dark(#fff, #1E1A15);color:light-dark(#6f6757, #A79F94);font:600 12px/1 inherit}.fm-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px}.fm-heading h1{margin:5px 0 7px;font-size:clamp(30px,4vw,46px);letter-spacing:-.04em}.fm-heading p{margin:0;color:var(--fm-muted);font-size:15px}.fm-heading__actions{display:flex;flex-wrap:wrap;gap:10px}.fm-heading__actions .button,.fm-heading__actions .ghost-button{min-height:44px}.fm-heading__actions svg{width:17px}.fm-tabs{display:flex;gap:26px;border-bottom:1px solid var(--fm-border);overflow-x:auto}.fm-tabs a{position:relative;display:flex;align-items:center;gap:7px;min-height:44px;color:light-dark(#6f6757, #A79F94);font-size:14px;font-weight:700;text-decoration:none;white-space:nowrap}.fm-tabs a.active{color:light-dark(#8a6414, #E3BA71)}.fm-tabs a.active:after{position:absolute;right:0;bottom:-1px;left:0;height:2px;background:#b8892b;content:""}.fm-tabs span{padding:2px 7px;border-radius:99px;background:light-dark(#faf6ec, #25211C);font-size:13px}.fm-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.fm-summary article{display:flex;align-items:center;gap:13px;padding:18px;border:1px solid var(--fm-border);border-radius:14px;background:light-dark(#fff, #1E1A15)}.fm-summary__icon{display:grid;width:42px;height:42px;place-items:center;border-radius:12px;color:light-dark(#8a6414, #E3BA71);background:light-dark(#faf6ec, #25211C)}.fm-summary__icon--blue{color:light-dark(#3564aa, #9CC3FD);background:light-dark(#f1ece2, #2A2621)}.fm-summary__icon--green{color:light-dark(#28724b, #8BD4A8);background:light-dark(#e8f5ed, #28241F)}.fm-summary__icon--slate{color:light-dark(#4a4438, #CEC6BB);background:light-dark(#f1ece2, #2A2621)}.fm-summary small,.fm-summary strong{display:block}.fm-summary small{color:var(--fm-muted);font-size:13px;font-weight:700}.fm-summary strong{margin-top:3px;font-size:20px}.fm-section{display:grid;gap:14px}.fm-section__head{display:flex;align-items:flex-end;justify-content:space-between;gap:15px}.fm-section__head h2{margin:4px 0 0;font-size:20px}.fm-section__head>a{color:light-dark(#8a6414, #E3BA71);font-size:13px;font-weight:800;text-decoration:none}.fm-folders{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.fm-folder{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:13px;min-height:82px;padding:14px 16px;border:1px solid var(--fm-border);border-radius:12px;background:light-dark(#fff, #1E1A15);color:var(--fm-ink);text-decoration:none;transition:.18s ease}.fm-folder:hover{border-color:light-dark(#d9c08a, #4F4327);box-shadow:0 9px 24px light-dark(rgba(55,43,18,.07), rgba(0, 0, 0, 0.18));transform:translateY(-1px)}.fm-folder--company{background:light-dark(#faf6ec, #25211C)}.fm-folder__icon{display:grid;width:42px;height:42px;place-items:center;border-radius:10px;background:light-dark(#d9c08a, #3A3020);color:light-dark(#8a6414, #E3BA71)}.fm-folder__icon svg{width:23px;height:23px}.fm-folder strong,.fm-folder small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fm-folder strong{font-size:14px}.fm-folder small{margin-top:4px;color:var(--fm-muted);font-size:12px}.fm-folder b{color:light-dark(#6f6757, #A79F94);font-size:13px}.fm-recents{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.fm-recent{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:12px;padding:13px;border:1px solid var(--fm-border);border-radius:12px;background:light-dark(#faf6ec, #25211C)}.fm-recent strong,.fm-recent small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fm-recent strong{font-size:13px}.fm-recent small{margin-top:4px;color:var(--fm-muted);font-size:12px}.fm-recent>a{display:grid;width:34px;height:34px;place-items:center;border-radius:9px;color:light-dark(#6f6757, #A79F94)}.fm-file-icon{display:grid;flex:0 0 auto;width:42px;height:48px;place-items:center;border-radius:8px;background:light-dark(#f1ece2, #2A2621);color:light-dark(#3568ae, #9AC3FD);font-size:13px;font-weight:900}.fm-file-icon--pdf{background:light-dark(#ffeae6, #292520);color:light-dark(#b84b3b, #FFA595)}.fm-file-icon--spreadsheet{background:light-dark(#e4f3e9, #292520);color:light-dark(#25804d, #81D69F)}.fm-file-icon--image{background:light-dark(#eadfc6, #332D20);color:light-dark(#8a6414, #E3BA71)}.fm-file-icon--file{background:light-dark(#f1ece2, #2A2621);color:light-dark(#4a4438, #CEC6BB)}.fm-upload-card{display:grid;grid-template-columns:minmax(250px,.65fr) minmax(0,1.35fr);gap:28px;padding:24px;border:1px solid light-dark(#eadfc6, #373226);border-radius:16px;background:linear-gradient(135deg,light-dark(#faf6ec, #25211C),light-dark(#fff, #1E1A15))}.fm-upload-card__intro{padding:5px 10px}.fm-upload-card__mark{display:grid;width:45px;height:45px;place-items:center;margin-bottom:18px;border-radius:12px;background:#b8892b;color:#fff}.fm-upload-card h2{margin:5px 0 8px;font-size:24px}.fm-upload-card p{margin:0;color:var(--fm-muted);font-size:14px;line-height:1.7}.fm-upload-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.fm-upload-card .field-full{grid-column:1/-1}.fm-upload-card label,.fm-filters label{display:block;margin-bottom:6px;color:light-dark(#4a4438, #CEC6BB);font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.08em}.fm-upload-card input,.fm-upload-card select,.fm-upload-card textarea,.fm-filters input,.fm-filters select{width:100%;border:1px solid light-dark(#d9cfbc, #423D36)!important;border-radius:9px!important;background-color:light-dark(#fff, #1E1A15)!important}.fm-upload-actions{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-top:15px}.fm-upload-actions span{color:var(--fm-muted);font-size:12px}.fm-library{display:grid;gap:17px;padding:22px;border:1px solid var(--fm-border);border-radius:16px;background:light-dark(#fff, #1E1A15)}.fm-result-count{padding:5px 9px;border-radius:99px;background:light-dark(#faf6ec, #25211C);color:light-dark(#4a4438, #CEC6BB);font-size:13px;font-weight:800}.fm-filters{display:grid;grid-template-columns:minmax(180px,1.4fr) repeat(4,minmax(115px,.7fr)) auto auto;align-items:end;gap:9px;padding:13px;border-radius:12px;background:light-dark(#faf6ec, #25211C)}.fm-filters .ghost-button{min-height:42px}.fm-clear{align-self:center;color:light-dark(#8a6414, #E3BA71);font-size:13px;font-weight:800}.fm-file-list{display:grid}.fm-file-row{display:grid;grid-template-columns:minmax(240px,2.1fr) minmax(150px,1.1fr) minmax(115px,.8fr) minmax(120px,.8fr) minmax(80px,.55fr) minmax(210px,1.3fr);align-items:center;gap:14px;padding:15px 8px;border-bottom:1px solid light-dark(#faf6ec, #28231C)}.fm-file-row--head{padding:8px;color:light-dark(#6f6757, #A79F94);font-size:12px;font-weight:800;letter-spacing:.07em;text-transform:uppercase}.fm-file-name{display:flex;align-items:center;gap:12px;min-width:0}.fm-file-name>span:last-child{min-width:0}.fm-file-name strong,.fm-file-name small,.fm-file-name em{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fm-file-name strong{font-size:13px}.fm-file-name small{margin-top:4px;color:var(--fm-muted);font-size:12px}.fm-file-name em{max-width:310px;margin-top:3px;color:light-dark(#6f6757, #A79F94);font-size:12px;font-style:normal}.fm-file-cell{min-width:0}.fm-file-cell>small{display:none}.fm-file-cell strong,.fm-file-cell span,.fm-file-cell a{display:block;overflow:hidden;color:light-dark(#17150f, #F6EDE2);font-size:13px;font-weight:700;text-overflow:ellipsis;white-space:nowrap}.fm-file-cell span{margin-top:3px;color:light-dark(#6f6757, #A79F94);font-size:11px;font-weight:500}.fm-file-cell a{color:light-dark(#8a6414, #E3BA71);text-decoration:none}.fm-file-actions{display:flex;flex-wrap:wrap;align-items:center;gap:7px}.fm-file-actions>a,.fm-file-actions button,.fm-file-actions summary{padding:0;border:0;background:none;color:light-dark(#8a6414, #E3BA71);font:800 10px/1.4 inherit;cursor:pointer;text-decoration:none}.fm-file-actions .is-danger{color:light-dark(#b34a3c, #FFA596)}.fm-file-actions details{position:relative}.fm-file-actions .project-file-edit__form{right:0;left:auto;z-index:12;width:min(340px,80vw)}.fm-empty{display:grid;justify-items:center;gap:9px;padding:45px 20px;border:1px dashed light-dark(#d9cfbc, #423D36);border-radius:14px;background:light-dark(#faf6ec, #25211C);text-align:center}.fm-empty strong{font-size:16px}.fm-empty p{max-width:460px;margin:0;color:var(--fm-muted);font-size:13px}.fm-pagination{padding-top:12px}.fm-pagination nav>div:first-child{display:none}.fm-pagination nav>div:last-child{display:flex;align-items:center;justify-content:space-between;gap:12px}.fm-pagination nav p{margin:0;color:var(--fm-muted);font-size:13px}.fm-pagination nav a,.fm-pagination nav span{font-size:13px}.fm-pagination nav>div:last-child>div:last-child{display:flex;border-radius:8px;overflow:hidden;box-shadow:0 0 0 1px light-dark(#ece6d9, #2D2A24)}.fm-pagination nav>div:last-child>div:last-child>*{display:grid;min-width:34px;height:34px;place-items:center;padding:0 8px;border-right:1px solid light-dark(#ece6d9, #322D27);background:light-dark(#fff, #1E1A15);color:light-dark(#6f6757, #A79F94);text-decoration:none}.fm-pagination nav>div:last-child>div:last-child>span[aria-current=page] span{background:#b8892b;color:#fff}.fm-pagination svg{width:15px}
    .fm-tabs{overflow-y:hidden;scrollbar-width:none}.fm-tabs::-webkit-scrollbar{display:none}
    .fm-file-row{grid-template-columns:minmax(240px,2.2fr) minmax(150px,1.1fr) minmax(115px,.8fr) minmax(120px,.8fr) minmax(80px,.55fr) minmax(156px,.75fr)}.fm-file-actions{position:relative;justify-content:flex-end;flex-wrap:nowrap;gap:6px}.fm-icon-action,.fm-file-actions>.project-file-edit>summary,.fm-more-menu>summary{display:grid!important;width:34px;height:34px;min-height:34px!important;place-items:center;padding:0!important;border:1px solid light-dark(#ece6d9, #322D27)!important;border-radius:9px!important;background:light-dark(#fff, #1E1A15)!important;color:light-dark(#6f6757, #A79F94)!important;list-style:none;transition:.15s ease}.fm-icon-action:hover,.fm-file-actions>.project-file-edit>summary:hover,.fm-file-actions>.project-file-edit[open]>summary,.fm-more-menu>summary:hover,.fm-more-menu[open]>summary{border-color:#b8892b!important;background:light-dark(#faf6ec, #25211C)!important;color:light-dark(#8a6414, #E3BA71)!important}.fm-icon-action svg,.fm-file-actions>.project-file-edit>summary svg,.fm-more-menu>summary svg{width:16px;height:16px}.fm-more-menu{position:relative}.fm-more-menu>summary::-webkit-details-marker{display:none}.fm-more-menu__panel{position:absolute;z-index:30;top:calc(100% + 7px);right:0;display:grid;width:190px;padding:6px;border:1px solid light-dark(#ece6d9, #322D27);border-radius:11px;background:light-dark(#fff, #1E1A15);box-shadow:0 14px 34px light-dark(rgba(31,27,20,.14), rgba(0, 0, 0, 0.36))}.fm-more-menu__panel form{margin:0}.fm-more-menu__panel button{display:flex!important;width:100%;min-height:36px;align-items:center;gap:9px;padding:0 10px!important;border-radius:7px!important;color:light-dark(#4a4438, #CEC6BB)!important;text-align:left}.fm-more-menu__panel button:hover{background:light-dark(#faf6ec, #25211C)!important;color:light-dark(#8a6414, #E3BA71)!important}.fm-more-menu__panel button.is-danger{color:light-dark(#b34a3c, #FFA596)!important}.fm-more-menu__panel button.is-danger:hover{background:light-dark(#fff0ed, #26221D)!important}.fm-more-menu__panel svg{width:15px;height:15px}.fm-file-actions>.project-file-edit{position:relative}.fm-file-actions>.project-file-edit .project-file-edit__form{position:absolute;z-index:31;top:calc(100% + 7px);right:0;left:auto;width:min(340px,80vw);margin-top:0;background:light-dark(#fff, #1E1A15)}
    .fm-filters{grid-template-columns:1fr;align-items:stretch;gap:14px;padding:16px}.fm-filters__top{display:flex;align-items:flex-end;gap:14px}.fm-filter-search{flex:1;min-width:220px}.fm-filter-search__control{position:relative}.fm-filter-search__control svg{position:absolute;top:50%;left:13px;width:17px;height:17px;color:light-dark(#6f6757, #A79F94);transform:translateY(-50%);pointer-events:none}.fm-filter-search__control input{min-height:44px;padding-left:40px!important}.fm-filters__actions{display:flex;flex:0 0 auto;align-items:center;gap:8px}.fm-filter-submit{min-height:44px;padding:0 16px;border-radius:9px;box-shadow:none}.fm-filter-submit svg{width:16px;height:16px}.fm-clear{display:inline-flex;min-height:42px;align-items:center;gap:6px;padding:0 10px;border-radius:8px;color:light-dark(#6f6757, #A79F94);font-size:13px;font-weight:800;text-decoration:none}.fm-clear:hover{background:light-dark(#ece6d9, #2D2A24);color:light-dark(#8a6414, #E3BA71)}.fm-clear svg{width:14px;height:14px}.fm-filters__controls{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;padding-top:13px;border-top:1px solid light-dark(#ece6d9, #322D27)}.fm-filters__controls select{min-height:42px;padding-inline:11px}.fm-filters .field{min-width:0}
    body.fm-modal-open{overflow:hidden}.fm-upload-modal[hidden]{display:none}.fm-upload-modal{position:fixed;z-index:1000;inset:0;display:grid;place-items:center;padding:20px}.fm-upload-modal__backdrop{position:absolute;inset:0;width:100%;height:100%;border:0;background:light-dark(rgba(22,20,17,.56), rgba(0, 0, 0, 0.72));backdrop-filter:blur(3px);cursor:default}.fm-upload-dialog{position:relative;z-index:1;width:min(620px,100%);max-height:calc(100vh - 40px);overflow-y:auto;border:1px solid light-dark(#ece6d9, #322D27);border-radius:18px;background:light-dark(#fff, #1E1A15);box-shadow:0 28px 80px light-dark(rgba(20,18,14,.24), rgba(0, 0, 0, 0.6))}.fm-upload-dialog__head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;padding:22px 24px 18px;border-bottom:1px solid light-dark(#ece6d9, #322D27)}.fm-upload-dialog__head h2{margin:4px 0 5px;font-size:24px}.fm-upload-dialog__head p{margin:0;color:var(--fm-muted);font-size:13px}.fm-upload-dialog__close{display:grid;flex:0 0 auto;width:34px;height:34px;place-items:center;padding:0;border:1px solid light-dark(#ece6d9, #322D27);border-radius:9px;background:light-dark(#fff, #1E1A15);color:light-dark(#6f6757, #A79F94);cursor:pointer}.fm-upload-dialog__close:hover{background:light-dark(#faf6ec, #25211C);color:light-dark(#17150f, #F6EDE2)}.fm-upload-dialog__close svg{width:16px;height:16px}.fm-upload-dialog form{display:grid;gap:16px;padding:20px 24px 24px}.fm-upload-dialog label{display:block;margin-bottom:6px;color:light-dark(#4a4438, #CEC6BB);font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.fm-upload-dialog input,.fm-upload-dialog select,.fm-upload-dialog textarea{width:100%;border:1px solid light-dark(#d9cfbc, #423D36);border-radius:9px;background:light-dark(#fff, #1E1A15);color:var(--fm-ink)}.fm-upload-dialog select,.fm-upload-dialog input{min-height:43px}.fm-upload-dialog select,.fm-upload-dialog input[type=text]{padding:0 11px}.fm-upload-dialog textarea{min-height:84px;padding:10px;resize:vertical}.fm-upload-primary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.fm-file-picker{padding:14px;border:1px dashed light-dark(#eadfc6, #373226);border-radius:11px;background:light-dark(#faf6ec, #25211C)}.fm-file-picker input[type=file]{min-height:44px;padding:7px;background:light-dark(#fff, #1E1A15)}.fm-file-picker small{display:block;margin-top:7px;color:light-dark(#6f6757, #A79F94);font-size:12px}.fm-upload-optional{border:1px solid light-dark(#ece6d9, #322D27);border-radius:10px;background:light-dark(#faf6ec, #25211C)}.fm-upload-optional>summary{display:flex;min-height:44px;align-items:center;gap:8px;padding:0 12px;color:light-dark(#4a4438, #CEC6BB);font-size:13px;font-weight:800;list-style:none;cursor:pointer}.fm-upload-optional>summary::-webkit-details-marker{display:none}.fm-upload-optional>summary svg{width:15px;height:15px}.fm-upload-optional>summary span{margin-left:auto;color:light-dark(#6f6757, #A79F94);font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase}.fm-upload-optional[open]>summary{border-bottom:1px solid light-dark(#ece6d9, #322D27)}.fm-upload-optional__fields{display:grid;gap:12px;padding:13px}.fm-upload-dialog__actions{display:flex;align-items:center;justify-content:flex-end;gap:9px;padding-top:3px}.fm-upload-dialog__actions .button,.fm-upload-dialog__actions .ghost-button{min-height:42px;border-radius:9px}.fm-upload-dialog .tt-project-upload-progress{margin-top:0}.fm-upload-dialog .form-help{margin:0}.fm-upload-dialog .form-help:empty{display:none}
    .fm-file-picker{padding:0;border:0;background:transparent}.fm-dropzone{position:relative;display:flex;min-height:104px;align-items:center;gap:13px;padding:16px;border:1.5px dashed light-dark(#d9c08a, #4F4327);border-radius:12px;background:light-dark(#faf6ec, #25211C);cursor:pointer;transition:.16s ease}.fm-dropzone:hover,.fm-dropzone:focus-visible,.fm-dropzone.is-dragging{border-color:#b8892b;background:light-dark(#faf6ec, #25211C);box-shadow:0 0 0 3px rgba(184, 137, 43,.08);outline:0}.fm-dropzone input[type=file]{position:absolute;width:1px;height:1px;min-height:0;padding:0;overflow:hidden;opacity:0;pointer-events:none}.fm-dropzone__icon{display:grid;flex:0 0 auto;width:42px;height:42px;place-items:center;border-radius:11px;background:#d9c08a;color:light-dark(#8a6414, #E3BA71)}.fm-dropzone__icon svg{width:20px;height:20px}.fm-dropzone__copy{display:block;min-width:0}.fm-dropzone__copy strong,.fm-dropzone__copy small{display:block}.fm-dropzone__copy strong{font-size:14px}.fm-dropzone__copy small{margin-top:3px;color:light-dark(#6f6757, #A79F94);font-size:12px}.fm-dropzone__limit{margin-left:auto;padding:4px 8px;border-radius:99px;background:light-dark(#ece6d9, #2D2A24);color:light-dark(#6f6757, #A79F94);font-size:11px;font-weight:800;white-space:nowrap}.fm-file-picker>small{display:block;margin-top:7px;color:light-dark(#6f6757, #A79F94);font-size:12px}.fm-upload-queue{display:grid;max-height:168px;gap:6px;margin-top:10px;overflow-y:auto}.fm-upload-queue[hidden]{display:none}.fm-upload-queue__item{display:flex;align-items:center;gap:9px;min-height:42px;padding:7px 9px;border:1px solid light-dark(#ece6d9, #322D27);border-radius:9px;background:light-dark(#faf6ec, #25211C)}.fm-upload-queue__type{display:grid;flex:0 0 auto;width:28px;height:28px;place-items:center;border-radius:7px;background:light-dark(#eadfc6, #332D20);color:light-dark(#8a6414, #E3BA71);font-size:11px;font-weight:900}.fm-upload-queue__name{min-width:0;flex:1}.fm-upload-queue__name strong,.fm-upload-queue__name small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fm-upload-queue__name strong{font-size:12px}.fm-upload-queue__name small{margin-top:2px;color:light-dark(#6f6757, #A79F94);font-size:11px}.fm-upload-queue__remove{display:grid;flex:0 0 auto;width:28px;height:28px;place-items:center;padding:0;border:0;border-radius:7px;background:transparent;color:light-dark(#9a6258, #EDAFA3);cursor:pointer}.fm-upload-queue__remove:hover{background:light-dark(#fff0ed, #26221D);color:light-dark(#b33f31, #FCA799)}.fm-upload-queue__remove svg{width:13px;height:13px}
    .fm-file-cell>.file-access-badge{display:inline-flex;width:max-content;min-height:24px;margin-top:0;overflow:visible;color:var(--file-access-color);font-size:12px;font-weight:700;letter-spacing:0;text-overflow:clip}.fm-file-cell>.file-access-badge svg{display:block;width:12px;height:12px}
    @media(max-width:1180px){.fm-summary{grid-template-columns:repeat(2,1fr)}.fm-folders,.fm-recents{grid-template-columns:repeat(2,1fr)}.fm-filters{grid-template-columns:repeat(3,1fr)}.fm-file-row{grid-template-columns:minmax(240px,1.7fr) minmax(140px,1fr) 100px minmax(190px,1.2fr)}.fm-file-row--head span:nth-child(3),.fm-file-row--head span:nth-child(4),.fm-file-row .fm-file-cell:nth-child(3),.fm-file-row .fm-file-cell:nth-child(4){display:none}}
    @media(max-width:760px){.fm-page{gap:22px}.fm-heading{align-items:flex-start;flex-direction:column}.fm-summary,.fm-folders,.fm-recents,.fm-upload-card,.fm-upload-fields{grid-template-columns:1fr}.fm-upload-card .field-full{grid-column:auto}.fm-filters{grid-template-columns:1fr 1fr}.fm-filter-search{grid-column:1/-1}.fm-file-row--head{display:none}.fm-file-row{grid-template-columns:1fr;gap:12px;padding:18px 4px}.fm-file-cell{padding-left:54px}.fm-file-cell>small{display:block;margin-bottom:3px;color:light-dark(#6f6757, #A79F94);font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.fm-file-row .fm-file-cell:nth-child(3),.fm-file-row .fm-file-cell:nth-child(4){display:block}.fm-file-actions{justify-content:flex-start;padding-left:54px}.fm-file-actions>.project-file-edit .project-file-edit__form{right:auto;left:-54px}.fm-more-menu__panel{right:auto;left:0}.fm-upload-actions{align-items:flex-start;flex-direction:column}.fm-pagination nav>div:last-child{align-items:flex-start;flex-direction:column}}
    @media(max-width:1180px){.fm-filters{grid-template-columns:1fr}.fm-filters__controls{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:760px){.fm-filters{grid-template-columns:1fr}.fm-filters__top{align-items:stretch;flex-direction:column}.fm-filter-search{min-width:0}.fm-filters__actions{justify-content:flex-end}.fm-filters__controls{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:520px){.fm-filters__controls{grid-template-columns:1fr}.fm-filters__actions{align-items:stretch;flex-direction:column-reverse}.fm-filter-submit,.fm-clear{width:100%;justify-content:center}}
    @media(max-width:620px){.fm-upload-modal{padding:10px}.fm-upload-dialog{max-height:calc(100vh - 20px);border-radius:14px}.fm-upload-dialog__head{padding:18px}.fm-upload-dialog form{padding:17px 18px 19px}.fm-upload-primary{grid-template-columns:1fr}.fm-upload-dialog__actions{align-items:stretch;flex-direction:column-reverse}.fm-upload-dialog__actions .button,.fm-upload-dialog__actions .ghost-button{width:100%}}
}
</style>
@endpush

@push('scripts')
<script>
    (() => {
        const search = document.querySelector('.fm-search input');
        document.addEventListener('keydown', (event) => { if (event.key === '/' && !/input|textarea|select/i.test(document.activeElement?.tagName || '')) { event.preventDefault(); search?.focus(); } });
        document.addEventListener('click', (event) => {
            document.querySelectorAll('.fm-file-actions details[open]').forEach((menu) => {
                if (!menu.contains(event.target)) menu.removeAttribute('open');
            });
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') document.querySelectorAll('.fm-file-actions details[open]').forEach((menu) => menu.removeAttribute('open'));
        });
        const modal = document.querySelector('[data-upload-modal]');
        let modalTrigger = null;
        const openModal = (trigger) => {
            if (!modal) return;
            modalTrigger = trigger;
            modal.hidden = false;
            document.body.classList.add('fm-modal-open');
            window.requestAnimationFrame(() => modal.querySelector('[data-document-scope]')?.focus());
        };
        const closeModal = () => {
            if (!modal) return;
            modal.hidden = true;
            document.body.classList.remove('fm-modal-open');
            modalTrigger?.focus();
        };
        document.querySelectorAll('[data-upload-open]').forEach((trigger) => trigger.addEventListener('click', () => openModal(trigger)));
        modal?.querySelectorAll('[data-upload-close]').forEach((trigger) => trigger.addEventListener('click', closeModal));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal && !modal.hidden) closeModal();
        });
        const form = document.querySelector('[data-project-file-upload]');
        if (!form) return;
        const fileInput = form.querySelector('[data-file-input]');
        const dropzone = form.querySelector('[data-file-dropzone]');
        const fileQueue = form.querySelector('[data-file-queue]');
        const maxFiles = 10;
        let selectedFiles = [];
        const scope = form.querySelector('[data-document-scope]');
        const projectField = form.querySelector('[data-project-select]');
        const projectSelect = projectField?.querySelector('select');
        const syncScope = () => { const isProject = scope?.value === 'project'; if (projectField) projectField.hidden = !isProject; if (projectSelect) projectSelect.required = isProject; };
        scope?.addEventListener('change', syncScope); syncScope();
        const submit = form.querySelector('[data-project-file-submit]');
        const status = form.querySelector('[data-project-file-status]');
        const progress = form.querySelector('[data-project-file-progress]');
        const progressLabel = form.querySelector('[data-project-file-progress-label]');
        const progressValue = form.querySelector('[data-project-file-progress-value]');
        const progressTrack = form.querySelector('[data-project-file-progress-track]');
        const progressFill = form.querySelector('[data-project-file-progress-fill]');
        const progressDetail = form.querySelector('[data-project-file-progress-detail]');
        const defaultLabel = submit?.textContent || 'Upload files';
        const fileKey = (file) => `${file.name}:${file.size}:${file.lastModified}`;
        const formatFileSize = (bytes) => { if (bytes < 1024) return `${bytes} B`; const units = ['KB', 'MB', 'GB']; let value = bytes / 1024; let unit = units[0]; for (let index = 1; value >= 1024 && index < units.length; index += 1) { value /= 1024; unit = units[index]; } return `${value >= 10 ? value.toFixed(0) : value.toFixed(1)} ${unit}`; };
        const renderFileQueue = () => {
            if (!fileQueue) return;
            fileQueue.replaceChildren();
            fileQueue.hidden = selectedFiles.length === 0;
            selectedFiles.forEach((file, index) => {
                const item = document.createElement('div'); item.className = 'fm-upload-queue__item';
                const type = document.createElement('span'); type.className = 'fm-upload-queue__type'; type.textContent = (file.name.split('.').pop() || 'FILE').slice(0, 4).toUpperCase();
                const details = document.createElement('span'); details.className = 'fm-upload-queue__name';
                const name = document.createElement('strong'); name.textContent = file.name;
                const size = document.createElement('small'); size.textContent = formatFileSize(file.size);
                const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'fm-upload-queue__remove'; remove.setAttribute('aria-label', `Remove ${file.name}`); remove.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
                remove.addEventListener('click', () => { selectedFiles.splice(index, 1); renderFileQueue(); });
                details.append(name, size); item.append(type, details, remove); fileQueue.append(item);
            });
        };
        const addFiles = (files) => {
            const knownFiles = new Set(selectedFiles.map(fileKey));
            const candidates = Array.from(files).filter((file) => { const key = fileKey(file); if (knownFiles.has(key)) return false; knownFiles.add(key); return true; });
            const availableSlots = Math.max(0, maxFiles - selectedFiles.length);
            selectedFiles.push(...candidates.slice(0, availableSlots));
            renderFileQueue();
            if (status) { const exceedsLimit = candidates.length > availableSlots; status.classList.toggle('form-error', exceedsLimit); status.textContent = exceedsLimit ? `Only ${maxFiles} files can be uploaded at once.` : ''; }
        };
        dropzone?.addEventListener('click', (event) => { if (event.target !== fileInput) fileInput?.click(); });
        dropzone?.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); fileInput?.click(); } });
        ['dragenter', 'dragover'].forEach((eventName) => dropzone?.addEventListener(eventName, (event) => { event.preventDefault(); dropzone.classList.add('is-dragging'); }));
        dropzone?.addEventListener('dragleave', (event) => { if (!dropzone.contains(event.relatedTarget)) dropzone.classList.remove('is-dragging'); });
        dropzone?.addEventListener('drop', (event) => { event.preventDefault(); dropzone.classList.remove('is-dragging'); addFiles(event.dataTransfer?.files || []); });
        fileInput?.addEventListener('change', () => { addFiles(fileInput.files || []); fileInput.value = ''; });
        const setProgress = (value, label, detail) => { if (!progress) return; const safeValue = Math.max(0, Math.min(100, Math.round(value))); progress.hidden = false; progress.classList.toggle('is-indeterminate', safeValue === 0); if (progressLabel) progressLabel.textContent = label; if (progressValue) progressValue.textContent = `${safeValue}%`; if (progressDetail) progressDetail.textContent = detail; if (progressTrack) progressTrack.setAttribute('aria-valuenow', String(safeValue)); if (progressFill) progressFill.style.width = `${safeValue}%`; };
        const upload = (formData, fileCount) => new Promise((resolve, reject) => { const request = new XMLHttpRequest(); const noun = fileCount === 1 ? 'document' : 'documents'; request.open('POST', form.action); request.setRequestHeader('Accept', 'application/json'); request.setRequestHeader('X-Requested-With', 'XMLHttpRequest'); request.upload.addEventListener('progress', (event) => setProgress(event.lengthComputable ? (event.loaded / event.total) * 100 : 0, `Uploading ${fileCount} ${noun}`, event.lengthComputable ? `${Math.round((event.loaded / event.total) * 100)}% uploaded` : 'Uploading securely…')); request.addEventListener('load', () => { let payload = {}; try { payload = JSON.parse(request.responseText || '{}'); } catch (error) {} if (request.status >= 200 && request.status < 300) return resolve(payload); reject(new Error(Object.values(payload.errors || {}).flat()[0] || payload.message || 'The documents could not be uploaded.')); }); request.addEventListener('error', () => reject(new Error('The documents could not be uploaded.'))); request.send(formData); });
        form.addEventListener('submit', async (event) => { event.preventDefault(); if (!submit) return; if (selectedFiles.length === 0) { if (status) { status.textContent = 'Choose at least one document to upload.'; status.classList.add('form-error'); } dropzone?.focus(); return; } const fileCount = selectedFiles.length; const formData = new FormData(form); formData.delete('files[]'); selectedFiles.forEach((file) => formData.append('files[]', file, file.name)); submit.disabled = true; submit.textContent = `Uploading ${fileCount}…`; progress?.classList.remove('is-complete', 'is-error'); setProgress(0, 'Preparing upload', fileCount === 1 ? 'Getting the document ready…' : `Getting ${fileCount} documents ready…`); if (status) { status.textContent = ''; status.classList.remove('form-error'); } try { const payload = await upload(formData, fileCount); progress?.classList.add('is-complete'); setProgress(100, 'Upload complete', fileCount === 1 ? 'Document is now available in the library.' : `${fileCount} documents are now available in the library.`); if (status) status.textContent = payload.message || `${fileCount} document${fileCount === 1 ? '' : 's'} uploaded successfully.`; window.setTimeout(() => window.location.reload(), 700); } catch (error) { progress?.classList.add('is-error'); if (progressLabel) progressLabel.textContent = 'Upload failed'; if (progressDetail) progressDetail.textContent = 'Check the documents and try again.'; if (status) { status.textContent = error.message; status.classList.add('form-error'); } } finally { submit.disabled = false; submit.textContent = defaultLabel; } });
    })();
</script>
@endpush
