@extends('admin.layouts.app')

@section('title', 'Record Payment')

@push('styles')
    @include('admin.project-payments.partials.styles')
@endpush

@section('content')
<div class="ppi-page">
    <section class="panel ppi-hero">
        <div><span class="eyebrow">Record payment</span><h2>Record a payment with its proof.</h2><p>Pick the project and, for client payments, the invoice: the amount, currency and payer fill in for you. An invoice is marked as paid as soon as it is settled.</p></div>
        <div class="ppi-actions"><a class="ghost-button" href="{{ route('admin.project-payments.receipts.index') }}">Receipt ledger</a><a class="ghost-button" href="{{ route('admin.project-payments.index') }}">Payment invoices</a></div>
    </section>

    @if ($errors->any())<div class="ppi-errors"><strong>Please review the payment details.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form class="panel ppi-card" method="POST" enctype="multipart/form-data" action="{{ route('admin.project-payments.receipts.store') }}">
        @csrf
        <div class="ppi-card-head"><div><span class="eyebrow">Payment details</span><h3>Receipt record</h3><p>Every receipt remains attached to its project and can optionally link to an invoice or staff contract.</p></div><span class="ppi-secure-badge">Private persistent storage</span></div>
        <div class="ppi-grid-2">
            <div class="field ppi-field-wide"><label for="project_id">Project</label><select id="project_id" name="project_id" required><option value="">Select project</option>@foreach ($projects as $project)<option value="{{ $project->id }}" @selected((string) old('project_id', $selectedProject?->id) === (string) $project->id)>{{ $project->project_number }} · {{ $project->name }}</option>@endforeach</select></div>
            <div class="field"><label for="payment_type">Payment type</label><small data-type-hint style="display:block;margin-top:4px;color:#8a6414;font-weight:700"></small><select id="payment_type" name="payment_type" required>@foreach ($paymentTypes as $value => $label)<option value="{{ $value }}" @selected(old('payment_type', $selectedStaffContract ? 'staff_part_payment' : 'project_part_payment') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="paid_on">Payment date</label><input id="paid_on" name="paid_on" type="date" value="{{ old('paid_on', now()->toDateString()) }}" required></div>
            <div class="field"><label for="amount">Amount paid</label><input id="amount" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required></div>
            <div class="field"><label for="currency">Currency</label><input id="currency" name="currency" maxlength="3" value="{{ old('currency', config('project-payments.currency', 'USD')) }}" required></div>
            <div class="field"><label for="project_payment_invoice_id">Payment invoice <span style="color:var(--muted);font-weight:400">(optional)</span></label><select id="project_payment_invoice_id" name="project_payment_invoice_id"><option value="">Not linked to an invoice</option>@foreach ($projects as $project) @foreach ($project->paymentInvoices as $invoice)<option value="{{ $invoice->id }}" data-project="{{ $project->id }}" data-outstanding="{{ number_format($invoice->amountOutstanding(), 2, '.', '') }}" data-received="{{ number_format($invoice->amountReceived(), 2, '.', '') }}" data-currency="{{ $invoice->currency }}" data-client="{{ $invoice->client_company }}" data-paid="{{ $invoice->isPaid() ? '1' : '0' }}" @selected((string) old('project_payment_invoice_id', $selectedInvoiceId) === (string) $invoice->id)>{{ $invoice->invoice_number }} · {{ $invoice->isPaid() ? 'Paid' : $invoice->currency.' '.number_format($invoice->amountOutstanding(), 2).' outstanding' }}</option>@endforeach @endforeach</select></div>
            <div class="field" data-staff-contract-field hidden><label for="staff_contract_id">Staff contract <span style="color:var(--muted);font-weight:400">(required for staff payments)</span></label><select id="staff_contract_id" name="staff_contract_id"><option value="">Select staff contract</option>@foreach ($projects as $project) @foreach ($project->staffContracts as $contract)<option value="{{ $contract->id }}" data-project="{{ $project->id }}" data-staff-name="{{ $contract->staff_name }}" @selected((string) old('staff_contract_id', $selectedStaffContractId) === (string) $contract->id)>{{ $contract->contract_number }} · {{ $contract->staff_name }} · {{ $contract->staff_role }}</option>@endforeach @endforeach</select></div>
            <div class="field"><label for="counterparty">Paid to / received from</label><input id="counterparty" name="counterparty" value="{{ old('counterparty', $selectedStaffContract?->staff_name) }}" placeholder="Person or company"></div>
            <div class="field"><label for="reference">Payment reference</label><input id="reference" name="reference" value="{{ old('reference') }}" placeholder="Transfer or transaction ID"></div>
            <div class="field ppi-field-wide"><label for="notes">Internal note</label><textarea id="notes" name="notes" rows="4" placeholder="Optional context for reconciliation">{{ old('notes') }}</textarea></div>
            <div class="field ppi-field-wide"><label for="receipt">Receipt file</label><input class="ppi-file-input" id="receipt" name="receipt" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required><small>PDF, JPG, PNG or WebP, up to 20 MB.</small></div>
        </div>
        <div class="ppi-upload-note" style="margin:18px 0">Receipt files are stored privately outside the application release directory, so they survive Git pushes and deployments. The database stores only the file path, original name, MIME type, and size—not the file contents.</div>
        <div class="ppi-actions"><button class="button" type="submit">Record payment</button><a class="ghost-button" href="{{ route('admin.project-payments.receipts.index') }}">Cancel</a></div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const project = document.getElementById('project_id');
    const type = document.getElementById('payment_type');
    const invoice = document.getElementById('project_payment_invoice_id');
    const contract = document.getElementById('staff_contract_id');
    const staffField = document.querySelector('[data-staff-contract-field]');
    const amount = document.getElementById('amount');
    const currency = document.getElementById('currency');
    const counterparty = document.getElementById('counterparty');
    const hint = document.querySelector('[data-type-hint]');
    const hasOldInput = {{ old('_token') ? 'true' : 'false' }};
    let typeTouched = hasOldInput;
    let lastAutofill = { amount: amount.value, counterparty: counterparty.value };

    // Only overwrite a field the user has not typed into since the last autofill.
    const fill = (input, key, value) => {
        if (input.value === '' || input.value === lastAutofill[key]) {
            input.value = value;
            lastAutofill[key] = value;
        }
    };

    const filterLinkedOptions = (select) => {
        if (!select) return;
        [...select.options].forEach((option, index) => {
            if (index === 0) return;
            option.hidden = option.dataset.project !== project.value;
            option.disabled = option.hidden;
        });
        if (select.selectedOptions[0]?.disabled) select.value = '';
    };

    const selectedInvoice = () => invoice?.value ? invoice.selectedOptions[0] : null;

    const syncType = () => {
        const option = selectedInvoice();
        const outstanding = Number(option?.dataset.outstanding || 0);
        const value = Number(amount.value || 0);
        const sameCurrency = option && currency.value.trim().toUpperCase() === option.dataset.currency;

        if (option && !typeTouched && option.dataset.paid !== '1' && sameCurrency && value > 0) {
            type.value = value + 0.004 >= outstanding ? 'project_full_payment' : 'project_part_payment';
        }

        const isStaff = type.value.startsWith('staff_');
        staffField.hidden = !isStaff;
        contract.required = isStaff;

        if (!option || option.dataset.paid === '1' || !type.value.startsWith('project_') || !sameCurrency || value <= 0) {
            hint.textContent = option?.dataset.paid === '1' ? 'This invoice is already paid; the receipt will be attached to it.' : '';
        } else if (type.value === 'project_full_payment' || value + 0.004 >= outstanding) {
            hint.textContent = 'Settles the invoice: it will be marked as paid.';
        } else {
            hint.textContent = `${option.dataset.currency} ${(outstanding - value).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} will remain outstanding.`;
        }
    };

    const applyInvoice = () => {
        const option = selectedInvoice();
        if (!option) return;
        if (option.dataset.paid !== '1' && Number(option.dataset.outstanding) > 0) fill(amount, 'amount', option.dataset.outstanding);
        currency.value = option.dataset.currency;
        fill(counterparty, 'counterparty', option.dataset.client || '');
        if (!typeTouched && type.value.startsWith('staff_')) type.value = 'project_part_payment';
    };

    const syncProject = () => {
        filterLinkedOptions(invoice);
        filterLinkedOptions(contract);

        // A project with exactly one unpaid invoice is almost always the one being paid.
        if (invoice && !invoice.value && !type.value.startsWith('staff_')) {
            const unpaid = [...invoice.options].filter((option) => !option.disabled && option.value && option.dataset.paid !== '1');
            if (unpaid.length === 1) {
                invoice.value = unpaid[0].value;
                applyInvoice();
            }
        }
        syncType();
    };

    project?.addEventListener('change', syncProject);
    invoice?.addEventListener('change', () => { applyInvoice(); syncType(); });
    type?.addEventListener('change', () => { typeTouched = true; syncType(); });
    amount.addEventListener('input', syncType);
    currency.addEventListener('input', syncType);
    contract?.addEventListener('change', () => {
        const name = contract.selectedOptions[0]?.dataset.staffName;
        if (name) fill(counterparty, 'counterparty', name);
    });

    filterLinkedOptions(invoice);
    filterLinkedOptions(contract);
    if (!hasOldInput && invoice?.value) applyInvoice();
    if (!hasOldInput) syncProject(); else syncType();
});
</script>
@endsection
