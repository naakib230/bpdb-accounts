@extends('layouts.app')

@section('title', 'Journal Voucher | BPDB Accounts')

@push('styles')
<style>
    .bpdb-voucher-sheet {
        background: #ffffff;
        border: 2px solid #1e293b;
        border-radius: 6px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        color: #0f172a;
        font-family: 'Segoe UI', Arial, sans-serif;
    }
    .bpdb-voucher-sheet .v-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #334155;
    }
    .bpdb-voucher-sheet .v-input,
    .bpdb-voucher-sheet .v-select {
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        font-size: 0.875rem;
        padding: 0.35rem 0.6rem;
        background-color: #f8fafc;
    }
    .bpdb-voucher-sheet .v-input:focus,
    .bpdb-voucher-sheet .v-select:focus {
        background-color: #ffffff;
        border-color: #1d4ed8;
        box-shadow: 0 0 0 2px rgba(29, 78, 216, 0.15);
    }
    .v-title-box {
        border: 2px solid #1e293b;
        background: #eff6ff;
        padding: 0.4rem 0.75rem;
        text-align: center;
        font-weight: 800;
        letter-spacing: 0.08em;
        font-size: 1.1rem;
    }
    .v-table th, .v-table td {
        border: 1px solid #334155 !important;
        vertical-align: middle;
        padding: 0.35rem 0.4rem;
    }
    .v-table thead th {
        background-color: #f1f5f9;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        text-align: center;
        color: #1e293b;
    }
    .v-sig-row {
        border-bottom: 1px solid #94a3b8;
        padding: 0.55rem 0.75rem;
        min-height: 54px;
    }
    .v-sig-row:last-child {
        border-bottom: none;
    }
    .v-code-input {
        width: 100%;
        text-align: center;
        font-family: monospace;
        font-size: 0.8rem;
        padding: 0.25rem 0.2rem;
        border: 1px solid #cbd5e1;
        border-radius: 3px;
        background: #f8fafc;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <!-- Top Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <a href="{{ route('vouchers.index') }}" class="text-decoration-none text-secondary small">
                <i class="fa-solid fa-arrow-left me-1"></i>ভাউচার তালিকায় ফিরে যান (Back to Vouchers)
            </a>
            <h5 class="fw-bold text-dark mt-1 mb-0">
                <i class="fa-solid fa-book-journal-whills text-primary me-2"></i>JOURNAL VOUCHER (BPDB Standard Format)
            </h5>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                <i class="fa-solid fa-calendar-check me-1"></i>FY: {{ $currentFy?->name ?? 'N/A' }}
            </span>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 shadow-sm mb-3">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('vouchers.store_journal') }}" enctype="multipart/form-data" id="jvForm">
        @csrf

        <div class="bpdb-voucher-sheet">
            <!-- 1. HEADER SECTION (Matches Manual PDF Page 2 Top) -->
            <div class="row g-0 border-bottom border-dark border-2">
                <!-- Left: POWER DEVELOPMENT BOARD & OFFICE -->
                <div class="col-12 col-lg-7 p-3 border-end border-dark d-flex flex-column justify-content-center">
                    <h4 class="fw-bold mb-1" style="letter-spacing: 0.03em;">POWER DEVELOPMENT BOARD</h4>
                    <div class="text-muted small mb-2">বাংলাদেশ বিদ্যুৎ উন্নয়ন বোর্ড (বিউবো)</div>

                    <div class="row g-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="cost_center_id" class="v-label mb-0">OFFICE (Cost Center) <span class="text-danger">*</span> :</label>
                        </div>
                        <div class="col">
                            <select class="form-select v-select" id="cost_center_id" name="cost_center_id" required>
                                <option value="">-- Select Office / Cost Center --</option>
                                @foreach ($costCenters as $cc)
                                    <option value="{{ $cc->id }}" @selected(old('cost_center_id') == $cc->id)>
                                        {{ $cc->code }} - {{ $cc->name }} ({{ $cc->name_bn }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Right: JOURNAL VOUCHER, DATE, JA NO -->
                <div class="col-12 col-lg-5 p-3 bg-light bg-opacity-50">
                    <div class="v-title-box mb-2">JOURNAL VOUCHER</div>
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-4"><label for="date" class="v-label mb-0">DATE <span class="text-danger">*</span> :</label></div>
                        <div class="col-8">
                            <input type="date" class="form-control v-input" id="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required onchange="updateJvPreview()">
                        </div>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-4"><span class="v-label">JA NO :</span></div>
                        <div class="col-8">
                            <input type="text" class="form-control v-input fw-bold text-primary" id="jvNumberPreview" value="JV-{{ date('Ym') }}-AUTO" readonly>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. EXPLANATION SECTION -->
            <div class="p-3 border-bottom border-dark border-2">
                <div class="v-label text-center border-bottom pb-1 mb-2">EXPLANATION (Narration &amp; Adjustment Reference) <span class="text-danger">*</span></div>
                <textarea class="form-control v-input" id="narration" name="narration" rows="2" placeholder="যেমন: জুলাই মাসের কর্মকর্তা ও কর্মচারীদের বেতন সমন্বয় জার্নাল / Adjustment reference..." required>{{ old('narration') }}</textarea>
            </div>

            <!-- 3. BOTTOM SPLIT: ACCOUNTING ENTRY (LEFT) + ATTACHMENT & SIGNATORIES (RIGHT) -->
            <div class="row g-0">
                <!-- LEFT: ACCOUNTING ENTRY TABLE -->
                <div class="col-12 col-lg-8 border-end border-dark d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom border-dark">
                            <span class="v-label mb-0">ACCOUNTING ENTRY</span>
                            <button type="button" class="btn btn-sm btn-primary rounded-pill py-0 px-3" onclick="addRow()">
                                <i class="fa-solid fa-plus me-1"></i>Add Row
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm v-table mb-0" id="entriesTable">
                                <thead>
                                    <tr>
                                        <th colspan="3" style="width: 23%;">CODE NO.</th>
                                        <th rowspan="2" style="width: 7%;">LF</th>
                                        <th rowspan="2" style="width: 36%;">ACCOUNT HEAD &amp; LINE NARRATION <span class="text-danger">*</span></th>
                                        <th colspan="2" style="width: 29%;">AMOUNT</th>
                                        <th rowspan="2" style="width: 5%;"></th>
                                    </tr>
                                    <tr>
                                        <th style="width: 9%;">GLA</th>
                                        <th style="width: 7%;">SA</th>
                                        <th style="width: 7%;">SA</th>
                                        <th style="width: 14.5%;">DEBIT</th>
                                        <th style="width: 14.5%;">CREDIT</th>
                                    </tr>
                                </thead>
                                <tbody id="entriesBody">
                                    @for ($i = 0; $i < 2; $i++)
                                        <tr class="entry-row">
                                            <td><input type="text" name="entries[{{ $i }}][gla_code]" class="v-code-input gla-input" placeholder="GLA"></td>
                                            <td><input type="text" name="entries[{{ $i }}][sa1_code]" class="v-code-input sa1-input" placeholder="SA"></td>
                                            <td><input type="text" name="entries[{{ $i }}][sa2_code]" class="v-code-input sa2-input" placeholder="SA"></td>
                                            <td><input type="text" name="entries[{{ $i }}][ledger_folio]" class="v-code-input" placeholder="LF"></td>
                                            <td>
                                                <select name="entries[{{ $i }}][chart_of_account_id]" class="form-select form-select-sm coa-select mb-1" required onchange="onCoaChange(this)">
                                                    <option value="">-- Select Account Head --</option>
                                                    @foreach ($accounts as $acc)
                                                        <option value="{{ $acc->id }}" data-code="{{ $acc->account_code }}">
                                                            {{ $acc->account_code }} - {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="entries[{{ $i }}][line_narration]" class="form-control form-control-sm" placeholder="Line narration (optional)">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" name="entries[{{ $i }}][debit_amount]" class="form-control form-control-sm text-end debit-input" placeholder="0.00" oninput="calculateTotals(this, 'debit')">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" name="entries[{{ $i }}][credit_amount]" class="form-control form-control-sm text-end credit-input" placeholder="0.00" oninput="calculateTotals(this, 'credit')">
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeRow(this)" disabled title="Remove">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endfor
                                </tbody>
                                <tfoot>
                                    <tr class="table-secondary fw-bold">
                                        <td colspan="5" class="text-end small">
                                            TOTAL :
                                            <span id="balanceStatusBadge" class="badge bg-secondary ms-2">Out of Balance: ৳ 0.00</span>
                                        </td>
                                        <td class="text-end font-monospace text-primary" id="totalDebitDisplay">0.00</td>
                                        <td class="text-end font-monospace text-success" id="totalCreditDisplay">0.00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="px-3 py-2 border-top border-dark bg-light">
                        <span class="v-label mb-0">CONTINUE AT THE BACK IF NECESSARY</span>
                    </div>
                </div>

                <!-- RIGHT: SUPPORTING DOCS / STAMP BOX + SIGNATORIES -->
                <div class="col-12 col-lg-4 d-flex flex-column justify-content-between bg-light bg-opacity-25">
                    <div>
                        <!-- Supporting Document Box (Digital Equivalent of Stamp/Attachment Box) -->
                        <div class="p-3 border-bottom border-dark bg-white">
                            <div class="v-label mb-2 text-primary">
                                <i class="fa-solid fa-paperclip me-1"></i>SUPPORTING DOCUMENTS / REF
                            </div>
                            <input type="file" name="attachment" id="attachment" class="form-control form-control-sm mb-1" accept=".pdf,.jpg,.jpeg,.png">
                            <div class="text-muted" style="font-size: 0.7rem;">
                                Upload sanction memo, adjustment sheet, or supporting bill (PDF, JPG, PNG - Max 5MB)
                            </div>
                        </div>

                        <div class="v-sig-row">
                            <div class="v-label">PREPARED BY</div>
                            <div class="small fw-semibold text-dark mt-1">
                                {{ auth()->user()->name_bn ?: auth()->user()->name }}
                                <span class="text-muted d-block" style="font-size: 0.72rem;">{{ auth()->user()->designation ?? 'Initiator' }}</span>
                            </div>
                        </div>
                        <div class="v-sig-row">
                            <div class="v-label">CHECKED BY</div>
                            <div class="small text-muted fst-italic mt-1">Pending Verification (Certifier)</div>
                        </div>
                        <div class="v-sig-row">
                            <div class="v-label">APPROVED BY</div>
                            <div class="small text-muted fst-italic mt-1">Pending Approval (Approver)</div>
                        </div>
                        <div class="v-sig-row">
                            <div class="v-label">POSTED TO GENERAL LEDGER BY</div>
                            <div class="small text-muted fst-italic mt-1">Auto-posted upon approval</div>
                        </div>
                        <div class="v-sig-row">
                            <div class="v-label">POSTED TO SUBSIDIARY LEDGER BY</div>
                            <div class="small text-muted fst-italic mt-1">Pending SL posting</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submission Buttons -->
        <div class="d-flex justify-content-between align-items-center mt-3 mb-4">
            <a href="{{ route('vouchers.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                বাতিল (Cancel)
            </a>
            <div class="d-flex gap-2">
                <button type="submit" name="submit_action" value="save_draft" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">
                    <i class="fa-regular fa-floppy-disk me-2"></i>খসড়া হিসেবে সংরক্ষণ (Save Draft)
                </button>
                <button type="submit" name="submit_action" value="submit_for_approval" id="submitBtn" class="btn btn-primary rounded-pill px-4 shadow-sm fw-semibold" disabled>
                    <i class="fa-solid fa-paper-plane me-2"></i>অনুমোদনের জন্য পেশ করুন (Submit)
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
let rowIndex = 2;
const accountOptionsHtml = `@foreach ($accounts as $acc)<option value="{{ $acc->id }}" data-code="{{ $acc->account_code }}">{{ $acc->account_code }} - {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})</option>@endforeach`;

function updateJvPreview() {
    const dateVal = document.getElementById('date').value;
    if (dateVal) {
        const ym = dateVal.slice(0, 7).replace('-', '');
        document.getElementById('jvNumberPreview').value = 'JV-' + ym + '-AUTO';
    }
}

function onCoaChange(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    const code = opt ? (opt.getAttribute('data-code') || '') : '';
    const row = selectEl.closest('tr');
    const parts = code.split(/[.\-\/]/);
    row.querySelector('.gla-input').value = parts[0] || code;
    row.querySelector('.sa1-input').value = parts[1] || '';
    row.querySelector('.sa2-input').value = parts[2] || '';
}

function addRow() {
    const tbody = document.getElementById('entriesBody');
    const tr = document.createElement('tr');
    tr.className = 'entry-row';
    tr.innerHTML = `
        <td><input type="text" name="entries[${rowIndex}][gla_code]" class="v-code-input gla-input" placeholder="GLA"></td>
        <td><input type="text" name="entries[${rowIndex}][sa1_code]" class="v-code-input sa1-input" placeholder="SA"></td>
        <td><input type="text" name="entries[${rowIndex}][sa2_code]" class="v-code-input sa2-input" placeholder="SA"></td>
        <td><input type="text" name="entries[${rowIndex}][ledger_folio]" class="v-code-input" placeholder="LF"></td>
        <td>
            <select name="entries[${rowIndex}][chart_of_account_id]" class="form-select form-select-sm coa-select mb-1" required onchange="onCoaChange(this)">
                <option value="">-- Select Account Head --</option>
                ${accountOptionsHtml}
            </select>
            <input type="text" name="entries[${rowIndex}][line_narration]" class="form-control form-control-sm" placeholder="Line narration (optional)">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="entries[${rowIndex}][debit_amount]" class="form-control form-control-sm text-end debit-input" placeholder="0.00" oninput="calculateTotals(this, 'debit')">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="entries[${rowIndex}][credit_amount]" class="form-control form-control-sm text-end credit-input" placeholder="0.00" oninput="calculateTotals(this, 'credit')">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeRow(this)" title="Remove">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    rowIndex++;
    updateRemoveButtons();
}

function removeRow(btn) {
    const rows = document.querySelectorAll('.entry-row');
    if (rows.length > 2) {
        btn.closest('tr').remove();
        updateRemoveButtons();
        calculateTotals();
    }
}

function updateRemoveButtons() {
    const rows = document.querySelectorAll('.entry-row');
    rows.forEach((row) => {
        const btn = row.querySelector('button[onclick^="removeRow"]');
        if (btn) btn.disabled = rows.length <= 2;
    });
}

function calculateTotals(inputEl = null, type = null) {
    if (inputEl && type) {
        const row = inputEl.closest('tr');
        const val = parseFloat(inputEl.value) || 0;
        if (val > 0) {
            if (type === 'debit') {
                row.querySelector('.credit-input').value = '';
            } else {
                row.querySelector('.debit-input').value = '';
            }
        }
    }

    let totalDebit = 0;
    let totalCredit = 0;

    document.querySelectorAll('.debit-input').forEach(el => { totalDebit += parseFloat(el.value) || 0; });
    document.querySelectorAll('.credit-input').forEach(el => { totalCredit += parseFloat(el.value) || 0; });

    document.getElementById('totalDebitDisplay').textContent = totalDebit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('totalCreditDisplay').textContent = totalCredit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const diff = Math.abs(totalDebit - totalCredit);
    const badge = document.getElementById('balanceStatusBadge');
    const submitBtn = document.getElementById('submitBtn');

    if (totalDebit > 0 && diff < 0.01) {
        badge.className = 'badge bg-success ms-2';
        badge.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i>Balanced (৳ ' + totalDebit.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ')';
        submitBtn.disabled = false;
    } else {
        badge.className = 'badge bg-danger ms-2';
        badge.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i>Out of Balance (Diff: ৳ ' + diff.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ')';
        submitBtn.disabled = true;
    }
}

document.addEventListener('DOMContentLoaded', function () {
    updateJvPreview();
    calculateTotals();
});
</script>
@endpush
