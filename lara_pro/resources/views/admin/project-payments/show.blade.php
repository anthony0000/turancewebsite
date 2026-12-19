@extends('admin.layouts.app')

@section('title', $invoice->invoice_number.' | Payment Invoice')

@push('styles')
    @include('admin.project-payments.partials.styles')
    <style>
@layer admin-base {@include('admin.project-payments.partials.document-styles')}
</style>
@endpush

@section('content')
<div class="ppi-page">
    <header class="ppi-invoice-topbar">
        <div class="ppi-invoice-heading">
            <div class="ppi-invoice-heading__eyebrow"><span class="eyebrow">Payment invoice</span><span class="ppi-status {{ $invoice->isPaid() ? 'ppi-status--paid' : '' }}">{{ $invoice->isPaid() ? 'Paid' : 'Unpaid' }}</span></div>
            <h2>{{ $invoice->invoice_number }}</h2>
            <div class="ppi-invoice-heading__meta"><span>{{ $invoice->project_title }}</span><i></i><span>{{ number_format((float) $invoice->completion_percentage, 2) }}% milestone</span><i></i><span>{{ $invoice->client_company }}</span></div>
        </div>
        <div class="ppi-actions ppi-invoice-topbar__actions">
            <a class="button" href="{{ route('admin.project-payments.pdf', $invoice) }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 19h14"/></svg>Download PDF</a>
            <a class="ghost-button" href="{{ route('admin.project-payments.edit', $invoice) }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4.5-1 10-10-3.5-3.5-10 10L4 20ZM13.5 6.5 17 10"/></svg>Edit</a>
            @if ($canManagePayments && ! $invoice->isPaid())<a class="ghost-button" href="#record-payment"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Record payment</a>@endif
            <a class="ghost-button" href="#payment-receipts"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6M9 12h6"/></svg>Receipts</a>
            <a class="ppi-back-link" href="{{ route('admin.project-payments.index') }}">Back to payments</a>
        </div>
    </header>

    @if ($errors->any())<div class="ppi-errors"><strong>The payment could not be recorded.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="ppi-detail-grid">
        <section class="panel ppi-document-stage"><div class="ppi-document-frame">@include('admin.project-payments.partials.document')</div></section>
        <aside class="ppi-stack">
            @php
                $totalDue = (float) $invoice->total_amount;
                $paidShare = $invoice->isPaid() ? 100 : ($totalDue > 0 ? min(100, (int) round($amountReceived / $totalDue * 100)) : 0);
                $suggestedAmount = $invoice->isPaid() ? '' : number_format($amountOutstanding > 0 ? $amountOutstanding : $totalDue, 2, '.', '');
            @endphp
            <section class="panel ppi-card ppi-record-card" id="record-payment">
                <div class="ppi-card-head"><div><span class="eyebrow">Payments</span><h3>{{ $invoice->isPaid() ? 'Paid in full' : 'Record a payment' }}</h3></div><span class="ppi-status {{ $invoice->isPaid() ? 'ppi-status--paid' : '' }}">{{ $invoice->isPaid() ? 'Paid' : ($amountReceived > 0 ? 'Part paid' : 'Unpaid') }}</span></div>

                <dl class="ppi-balance">
                    <div><dt>Total due</dt><dd>{{ $invoice->currencySymbol() }}{{ number_format($totalDue, 2) }}</dd></div>
                    <div><dt>Received</dt><dd>{{ $invoice->currencySymbol() }}{{ number_format($amountReceived, 2) }}</dd></div>
                    <div class="ppi-balance__due"><dt>Outstanding</dt><dd>{{ $invoice->currencySymbol() }}{{ number_format($amountOutstanding, 2) }}</dd></div>
                </dl>
                <div class="ppi-balance-track" role="img" aria-label="{{ $paidShare }}% paid"><span style="width:{{ $paidShare }}%"></span></div>

                @if ($invoice->isPaid())
                    <div class="ppi-paid-note"><strong>Payment received {{ $invoice->paid_at->format('M d, Y') }}</strong><br>{{ $invoice->paidBy?->name ? 'Recorded by '.$invoice->paidBy->name.'.' : 'Recorded by an administrator.' }}@if ($invoice->payment_reference)<br>Reference: {{ $invoice->payment_reference }}@endif</div>
                    @if ($invoice->payment_notes)<p style="color:var(--muted);line-height:1.6">{{ $invoice->payment_notes }}</p>@endif
                @endif

                @if ($canManagePayments)
                    <form class="ppi-payment-form ppi-record-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.project-payments.receipts.store') }}" data-record-payment data-outstanding="{{ number_format($amountOutstanding, 2, '.', '') }}" data-invoice-currency="{{ $invoice->currency }}">
                        @csrf
                        <input type="hidden" name="project_id" value="{{ $invoice->project_id }}">
                        <input type="hidden" name="project_payment_invoice_id" value="{{ $invoice->id }}">
                        @if ($invoice->isPaid())<p class="ppi-record-hint">Attach any further receipt for this invoice below.</p>@endif
                        <div class="ppi-record-row">
                            <div class="field"><label for="receipt_amount">Amount</label><input id="receipt_amount" name="amount" type="number" min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount', $suggestedAmount) }}" required data-record-amount></div>
                            <div class="field ppi-record-currency"><label for="receipt_currency">Currency</label><input id="receipt_currency" name="currency" value="{{ old('currency', $invoice->currency) }}" maxlength="3" required data-record-currency></div>
                        </div>
                        <div class="field"><label for="receipt_paid_on">Date received</label><input id="receipt_paid_on" name="paid_on" type="date" value="{{ old('paid_on', now()->toDateString()) }}" required></div>
                        <div class="field"><label for="receipt_payment_type">Payment type</label><select id="receipt_payment_type" name="payment_type" required data-record-type>@foreach ($paymentTypes as $value => $label)<option value="{{ $value }}" @selected(old('payment_type', $amountReceived > 0 || $invoice->isPaid() ? 'project_part_payment' : 'project_full_payment') === $value)>{{ $label }}</option>@endforeach</select><small data-record-type-hint></small></div>
                        <div class="field" data-staff-contract-field hidden><label for="receipt_staff_contract">Staff contract</label><select id="receipt_staff_contract" name="staff_contract_id"><option value="">Select staff contract</option>@foreach ($invoice->project?->staffContracts ?? [] as $contract)<option value="{{ $contract->id }}" data-staff-name="{{ $contract->staff_name }}" @selected((string) old('staff_contract_id') === (string) $contract->id)>{{ $contract->contract_number }} · {{ $contract->staff_name }}</option>@endforeach</select></div>
                        <div class="field"><label for="receipt_reference">Transfer reference <span class="ppi-optional">Optional</span></label><input id="receipt_reference" name="reference" value="{{ old('reference') }}" placeholder="e.g. TRF-0042"></div>
                        <div class="field"><label for="receipt_file">Receipt or proof of payment</label><input class="ppi-file-input" id="receipt_file" name="receipt" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required><small>PDF, JPG, PNG or WebP · up to 20 MB</small></div>
                        <details class="ppi-record-more" @if (old('notes') || (old('counterparty') && old('counterparty') !== $invoice->client_company)) open @endif>
                            <summary>Payer and note</summary>
                            <div class="field"><label for="receipt_counterparty">Received from</label><input id="receipt_counterparty" name="counterparty" value="{{ old('counterparty', $invoice->client_company) }}" placeholder="Person or company" data-record-counterparty data-client="{{ $invoice->client_company }}"></div>
                            <div class="field"><label for="receipt_notes">Internal note</label><textarea id="receipt_notes" name="notes" rows="2" placeholder="Optional payment context">{{ old('notes') }}</textarea></div>
                        </details>
                        <button class="button" type="submit">{{ $invoice->isPaid() ? 'Attach receipt' : 'Record payment' }}</button>
                    </form>

                    @if ($canMarkPaid)
                        <details class="ppi-record-more ppi-mark-paid">
                            <summary>No receipt to hand? Mark as paid instead</summary>
                            <form class="ppi-payment-form" method="POST" action="{{ route('admin.project-payments.paid', $invoice) }}" onsubmit="return confirm('Mark {{ $invoice->invoice_number }} as paid without a receipt?');">
                                @csrf @method('PATCH')
                                <div class="field"><label for="paid_on">Payment date</label><input id="paid_on" name="paid_on" type="date" value="{{ now()->toDateString() }}"></div>
                                <div class="field"><label for="payment_reference">Payment reference</label><input id="payment_reference" name="payment_reference" placeholder="Transfer or receipt reference"></div>
                                <div class="field"><label for="payment_notes">Internal note</label><textarea id="payment_notes" name="payment_notes" rows="2" placeholder="Optional reconciliation note"></textarea></div>
                                <button class="ghost-button" type="submit">Mark as paid</button>
                            </form>
                        </details>
                    @endif
                @elseif (! $invoice->isPaid())
                    <p style="margin:0;color:var(--muted)">Only a full administrator can record payments on this invoice.</p>
                @endif
            </section>

            <section class="panel ppi-card">
                <div class="ppi-card-head"><div><span class="eyebrow">Invoice snapshot</span><h3>Commercial details</h3></div></div>
                <div class="ppi-meta">
                    <div class="ppi-meta-row"><span>Project</span><strong>{{ $invoice->project?->project_number }} · {{ $invoice->project_title }}</strong></div>
                    <div class="ppi-meta-row"><span>Contract value</span><strong>{{ $invoice->currencySymbol() }}{{ number_format((float) $invoice->contract_value, 2) }}</strong></div>
                    <div class="ppi-meta-row"><span>Payment percentage</span><strong>{{ number_format((float) $invoice->completion_percentage, 2) }}%</strong></div>
                    <div class="ppi-meta-row"><span>Total due</span><strong>{{ $invoice->currencySymbol() }}{{ number_format((float) $invoice->total_amount, 2) }}</strong></div>
                    <div class="ppi-meta-row"><span>Original invoice</span><strong>{{ $invoice->original_invoice_number ?: 'Not linked' }}</strong></div>
                    <div class="ppi-meta-row"><span>Last updated</span><strong>{{ $invoice->updated_at->format('M d, Y H:i') }}</strong></div>
                </div>
            </section>
        </aside>
    </div>

    <section id="payment-receipts" class="panel ppi-receipt-workspace">
        <div class="ppi-receipt-workspace__head">
            <div><span class="eyebrow">Payment evidence</span><h3>Receipts</h3><p>Files attached to payments recorded against this invoice.</p></div>
            <span class="ppi-receipt-count">{{ $invoice->receipts->count() }} {{ Str::plural('receipt', $invoice->receipts->count()) }}</span>
        </div>

        @if ($invoice->receipts->isEmpty())
            <div class="ppi-receipt-empty"><span class="ppi-proof-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6M9 12h6"/></svg></span><div><h4>No receipts attached</h4><p>Use <a href="#record-payment">Record a payment</a> when funds arrive.</p></div></div>
        @else
            <div class="ppi-proof-list">
                @foreach ($invoice->receipts as $receipt)
                    <article class="ppi-proof-row">
                        <span class="ppi-proof-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6M9 12h6"/></svg></span>
                        <div class="ppi-proof-row__main"><h4>{{ $receipt->typeLabel() }}</h4><p>{{ $receipt->paid_on->format('M d, Y') }}@if ($receipt->counterparty) · {{ $receipt->counterparty }}@endif @if ($receipt->staffContract) · {{ $receipt->staffContract->staff_name }}@endif</p><small>{{ $receipt->receipt_original_name }} · {{ $receipt->sizeLabel() }}@if ($receipt->reference) · Ref {{ $receipt->reference }}@endif</small></div>
                        <strong class="ppi-proof-row__amount">{{ $receipt->currency }} {{ number_format((float) $receipt->amount, 2) }}</strong>
                        <div class="ppi-actions ppi-proof-row__actions"><a class="ghost-button" target="_blank" rel="noopener" href="{{ route('admin.project-payments.receipts.preview', $receipt) }}">Preview</a><a class="ghost-button" href="{{ route('admin.project-payments.receipts.download', $receipt) }}">Download</a></div>
                    </article>
                @endforeach
            </div>
        @endif

    </section>
</div>
@if ($canManagePayments)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-record-payment]');
    if (!form) return;

    const amount = form.querySelector('[data-record-amount]');
    const currency = form.querySelector('[data-record-currency]');
    const type = form.querySelector('[data-record-type]');
    const hint = form.querySelector('[data-record-type-hint]');
    const staffField = form.querySelector('[data-staff-contract-field]');
    const contract = staffField?.querySelector('select');
    const counterparty = form.querySelector('[data-record-counterparty]');
    const outstanding = Number(form.dataset.outstanding || 0);
    let typeTouched = {{ old('payment_type') ? 'true' : 'false' }};

    const money = (value) => `${form.dataset.invoiceCurrency} ${Number(value).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

    const sync = () => {
        const value = Number(amount.value || 0);
        const sameCurrency = currency.value.trim().toUpperCase() === form.dataset.invoiceCurrency.toUpperCase();
        const isClientType = type.value.startsWith('project_');

        // Until the type is picked by hand, it follows whether the amount clears the balance.
        if (!typeTouched && outstanding > 0 && sameCurrency && value > 0) {
            type.value = value + 0.004 >= outstanding ? 'project_full_payment' : 'project_part_payment';
        }

        if (!isClientType || outstanding <= 0 || !sameCurrency || value <= 0) {
            hint.textContent = '';
        } else if (type.value === 'project_full_payment' || value + 0.004 >= outstanding) {
            hint.textContent = 'This settles the invoice. It will be marked as paid.';
        } else {
            hint.textContent = `${money(outstanding - value)} will remain outstanding.`;
        }

        const isStaff = type.value.startsWith('staff_');
        staffField.hidden = !isStaff;
        contract.required = isStaff;
        if (!isStaff) contract.value = '';
    };

    type.addEventListener('change', () => { typeTouched = true; sync(); });
    contract?.addEventListener('change', () => {
        const name = contract.selectedOptions[0]?.dataset.staffName;
        if (name && counterparty && (counterparty.value === '' || counterparty.value === counterparty.dataset.client)) counterparty.value = name;
    });
    amount.addEventListener('input', sync);
    currency.addEventListener('input', sync);
    sync();

    @if ($errors->any())
        document.getElementById('record-payment')?.scrollIntoView({ block: 'start' });
    @endif
});
</script>
@endif
@endsection
