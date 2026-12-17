@extends('admin.layouts.app')

@section('title', $contract->contract_number.' | Staff Contract')

@section('content')
    <style>
@layer admin-base {
        .staff-contract-preview-shell {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            gap: 24px;
            align-items: start;
        }

        .staff-contract-document-stage {
            padding: 24px;
            overflow-x: auto;
            background: #ece6d9;
        }

        .staff-contract-document-stage .staff-contract-document {
            max-width: 840px;
            margin: 0 auto;
        }

        .contract-status-large {
            display: inline-flex;
            padding: 8px 12px;
            border-radius: 999px;
            background: rgba(184, 137, 43, 0.1);
            color: var(--accent-soft);
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .contract-lock-notice {
            display: inline-flex;
            align-items: center;
            padding: 10px 14px;
            border: 1px solid rgba(47, 128, 84, 0.24);
            border-radius: 999px;
            background: rgba(47, 128, 84, 0.1);
            color: var(--success);
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .staff-contract-profit-value {
            color: var(--success);
        }

        .staff-contract-profit-value.is-negative {
            color: var(--danger);
        }

        .signed-document-preview {
            overflow: hidden;
            margin-top: 18px;
            border: 1px solid rgba(23, 21, 15, 0.12);
            border-radius: 14px;
            background: #fbf9f4;
        }

        .signed-document-preview iframe {
            display: block;
            width: 100%;
            min-height: 760px;
            border: 0;
            background: #fff;
        }

        .signed-document-preview img {
            display: block;
            width: 100%;
            max-height: 760px;
            object-fit: contain;
            background: #fff;
        }

        @media (max-width: 1120px) {
            .staff-contract-preview-shell {
                grid-template-columns: 1fr;
            }
        }
    }
</style>

    <style>
@layer admin-base {
        @include('admin.staff-contracts.partials.document-styles')
    }
</style>

    <section class="panel hero-banner">
        <div>
            <span class="eyebrow">Staff contract preview</span>
            <h1>{{ $contract->staff_name }} is assigned to {{ $contract->project->name }}.</h1>
            <p>
                Review the source invoice, project reference, agreed price, terms, and signing section below. Export
                the same saved document as a PDF when it is ready to circulate.
            </p>
            <div class="hero-actions">
                <a class="button" href="{{ route('admin.staff-contracts.pdf', $contract) }}">Download Contract PDF</a>
                @if ($contract->hasSignedDocument())
                    <span class="contract-lock-notice">Locked after signed upload</span>
                @else
                    <a class="ghost-button" href="{{ route('admin.staff-contracts.edit', $contract) }}">Edit Contract</a>
                @endif
                @if (\App\Support\AdminAccess::isFullAdmin())
                    <a class="ghost-button" href="{{ route('admin.project-payments.receipts.create', ['project' => $contract->project->project_number, 'staff_contract' => $contract->id]) }}">Record staff payment</a>
                @endif
                <a class="ghost-button" href="{{ route('admin.staff-contracts.index') }}">Back to Register</a>
            </div>
        </div>
        <div class="hero-callout">
            <div class="callout-card">
                <span class="metric-label">Contract status</span>
                <strong>{{ str_replace('_', ' ', ucfirst($contract->status)) }}</strong>
                <p>{{ $contract->contract_number }}</p>
            </div>
            <div class="callout-card">
                <span class="metric-label">Agreed fee</span>
                <strong>{{ $contract->currency }} {{ number_format((float) $contract->agreed_fee, 2) }}</strong>
                <p>{{ $contract->payment_terms }}</p>
            </div>
            <div class="callout-card">
                <span class="metric-label">Profit left (NGN)</span>
                @if ($financialSummary)
                    <strong class="staff-contract-profit-value{{ $financialSummary['profitNaira'] < 0 ? ' is-negative' : '' }}">NGN {{ number_format($financialSummary['profitNaira'], 2) }}</strong>
                    <p>Linked invoice value less this contract's converted fee.</p>
                @else
                    <strong>Unavailable</strong>
                    <p>No linked invoice is available for this calculation.</p>
                @endif
            </div>
        </div>
    </section>

    <div class="staff-contract-preview-shell" style="margin-top: 24px;">
        <section class="panel staff-contract-document-stage">
            @include('admin.staff-contracts.partials.document', [
                'contract' => $contract,
                'brand' => $brand,
            ])

            @if ($contract->hasSignedDocument())
                <section class="panel panel-padded" style="margin-top: 24px;">
                    <span class="eyebrow">Uploaded signed version</span>
                    <h2 class="panel-title">{{ $contract->signed_document_original_name }}</h2>
                    <p class="form-help" style="margin-top: 10px;">
                        This is the signed document attached to the contract. The contract is locked and can no longer be edited.
                    </p>
                    @if (str_starts_with((string) $contract->signed_document_mime, 'image/'))
                        <div class="signed-document-preview">
                            <img src="{{ route('admin.staff-contracts.signed-document.preview', $contract) }}" alt="Uploaded signed contract">
                        </div>
                    @elseif ($contract->signed_document_mime === 'application/pdf')
                        <div class="signed-document-preview">
                            <iframe src="{{ route('admin.staff-contracts.signed-document.preview', $contract) }}" title="Uploaded signed contract"></iframe>
                        </div>
                    @else
                        <div class="signed-document-preview" style="padding: 24px;">
                            <strong>Preview is unavailable for this file type.</strong>
                            <p class="form-help" style="margin-top: 8px;">Download the uploaded Word document to view the signed version.</p>
                        </div>
                    @endif
                    <a class="button" href="{{ route('admin.staff-contracts.signed-document', $contract) }}" style="margin-top: 14px;">Download signed version</a>
                </section>
            @endif
        </section>

        <aside class="sticky-stack">
            <section class="panel panel-padded">
                <span class="eyebrow">Payment receipts</span>
                <h3 class="panel-title">{{ $contract->paymentReceipts->count() }} recorded</h3>
                @forelse ($contract->paymentReceipts as $receipt)
                    <div class="meta-list" style="margin-top: 14px;">
                        <div class="meta-item">
                            <span>{{ $receipt->typeLabel() }} · {{ $receipt->paid_on->format('M d, Y') }}</span>
                            <strong>{{ $receipt->currency }} {{ number_format((float) $receipt->amount, 2) }}</strong>
                            @if (\App\Support\AdminAccess::can('invoices'))
                                <p><a href="{{ route('admin.project-payments.receipts.preview', $receipt) }}" target="_blank" rel="noopener">Preview receipt</a> · <a href="{{ route('admin.project-payments.receipts.download', $receipt) }}">Download</a></p>
                            @else
                                <p>{{ $receipt->receipt_original_name }}</p>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="form-help" style="margin-top: 10px;">No staff payment receipt has been attached yet.</p>
                @endforelse
            </section>
            <section class="panel panel-padded">
                <span class="eyebrow">Project relationship</span>
                <h3 class="panel-title">{{ $contract->project->name }}</h3>
                <div class="meta-list" style="margin-top: 18px;">
                    <div class="meta-item">
                        <span>Project number</span>
                        <strong>{{ $contract->project->project_number }}</strong>
                    </div>
                    <div class="meta-item">
                        <span>Source invoice</span>
                        <strong>{{ $contract->invoice?->quote_number ?: 'Legacy contract' }}</strong>
                    </div>
                    <div class="meta-item">
                        <span>Client</span>
                        <strong>{{ $contract->project->client_company ?: ($contract->project->client_name ?: 'Not provided') }}</strong>
                    </div>
                    <div class="meta-item">
                        <span>Staff member</span>
                        <strong>{{ $contract->staff_name }}</strong>
                        <p>{{ $contract->staff_role }}</p>
                    </div>
                </div>
            </section>

            <section class="panel panel-padded">
                <span class="eyebrow">Signing progress</span>
                <h3 class="panel-title">{{ ucfirst(str_replace('_', ' ', $contract->status)) }}</h3>
                <ul class="stack-list" style="margin-top: 18px;">
                    <li>
                        <strong>{{ $contract->company_signatory_name ?: 'Company signatory pending' }}</strong>
                        <span>{{ $contract->company_signed_date ? 'Signed '.$contract->company_signed_date->format('M d, Y') : 'Company signature date pending' }}</span>
                    </li>
                    <li>
                        <strong>{{ $contract->staff_signatory_name ?: $contract->staff_name }}</strong>
                        <span>{{ $contract->staff_signed_date ? 'Signed '.$contract->staff_signed_date->format('M d, Y') : 'Staff signature date pending' }}</span>
                    </li>
                </ul>
            </section>

            <section class="panel panel-padded">
                <span class="eyebrow">Signed proof copy</span>
                @if ($contract->hasSignedDocument())
                    <h3 class="panel-title">{{ $contract->signed_document_original_name ?: 'Signed document' }}</h3>
                    <p class="form-help" style="margin-top: 10px;">
                        {{ $contract->signed_document_size ? number_format($contract->signed_document_size / 1024, 1).' KB' : 'Stored privately' }}
                        @if ($contract->signed_document_mime)
                            · {{ $contract->signed_document_mime }}
                        @endif
                    </p>
                    <a class="button" href="{{ route('admin.staff-contracts.signed-document', $contract) }}" style="margin-top: 14px;">Download signed copy</a>
                @else
                    <h3 class="panel-title">No signed copy uploaded</h3>
                    <p class="form-help" style="margin-top: 10px;">When the agreement is signed, upload the proof copy from Edit Contract so it remains attached to this project record.</p>
                    <a class="ghost-button" href="{{ route('admin.staff-contracts.edit', $contract) }}" style="margin-top: 14px;">Upload signed copy</a>
                @endif
            </section>
        </aside>
    </div>

@endsection
