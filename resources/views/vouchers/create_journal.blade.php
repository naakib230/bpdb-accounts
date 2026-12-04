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
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] {
        -moz-appearance: textfield;
    }
    @page {
        size: A4 portrait;
        margin: 8mm;
    }
    @media print {
        body * { visibility: hidden; }
        .bpdb-voucher-sheet, .bpdb-voucher-sheet * { visibility: visible; }
        .bpdb-voucher-sheet {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-shadow: none !important;
            border: 1.5px solid #000 !important;
            font-size: 9pt !important;
        }
        .bpdb-voucher-sheet .btn,
        .bpdb-voucher-sheet input[type="file"],
        .bpdb-voucher-sheet label[for="attachment"],
        .bpdb-voucher-sheet .budget-badge,
        .bpdb-voucher-sheet #balanceStatusBadge,
        .bpdb-voucher-sheet th:last-child,
        .bpdb-voucher-sheet td:last-child {
            display: none !important;
        }
        .bpdb-voucher-sheet input, .bpdb-voucher-sheet select {
            border: none !important;
            background: transparent !important;
            padding: 1px 2px !important;
            font-size: 8.5pt !important;
        }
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
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Template Selector & Save -->
            <div class="input-group input-group-sm" style="width: auto;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-layer-group text-primary"></i></span>
                <select id="templateSelector" class="form-select form-select-sm" style="max-width: 210px;" onchange="loadJournalTemplate(this.value)">
                    <option value="">-- Load Template --</option>
                    @foreach ($templates as $tpl)
                        <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="saveJournalTemplate()" title="Save current form as reusable template">
                    <i class="fa-regular fa-bookmark me-1"></i>Save Template
                </button>
            </div>
            <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" onclick="window.print()" title="Print or Save as PDF">
                <i class="fa-solid fa-print me-1"></i>Print / PDF
            </button>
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
                    <h4 class="fw-bold mb-1" style="letter-spacing: 0.03em;">BANGLADESH POWER DEVELOPMENT BOARD</h4>
                    <div class="text-muted small mb-2">বাংলাদেশ বিদ্যুৎ উন্নয়ন বোর্ড (বিউবো)</div>

                    <div class="row g-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="cost_center_id" class="v-label mb-0">OFFICE (Cost Center) <span class="text-danger">*</span> :</label>
                        </div>
                        <div class="col">
                            <select class="form-select v-select" id="cost_center_id" name="cost_center_id" required onchange="recheckAllBudgets()">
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

            <!-- 2. EXPLANATION SECTION (Dynamic Add/Delete Rows) -->
            <div class="p-3 border-bottom border-dark border-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div style="width: 85px;"></div>
                    <div class="text-center fw-semibold" style="font-size: 0.9rem;">
                        EXPLANATION (Narration &amp; Adjustment Reference) <span class="text-danger">*</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2" onclick="addExplanationRow()">
                        <i class="fa-solid fa-plus me-1"></i>Add Line
                    </button>
                </div>
                <input type="hidden" name="narration" id="narrationHidden" value="{{ old('narration') }}">
                <table class="table table-sm v-table mb-0" id="explanationTable">
                    <thead>
                        <tr style="background-color: #a6a6a6;">
                            <th colspan="2" class="text-center text-dark fw-bold" style="width: 72%; letter-spacing: 0.18em;">IN PAYMENT OF</th>
                            <th class="text-center fw-bold" style="width: 24%; color: #0000cc; letter-spacing: 0.12em;">AMOUNT (Taka)</th>
                            <th style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="explanationBody">
                        @for ($row = 1; $row <= 1; $row++)
                            <tr class="exp-row">
                                <td class="text-center fw-semibold exp-row-num" style="width: 5%;">{{ $row }}</td>
                                <td style="width: 67%;">
                                    <input type="text" class="form-control form-control-sm border-0 bg-transparent exp-line-input" placeholder="{{ $row === 1 ? 'Enter explanation / adjustment reference...' : '' }}" oninput="syncExplanation()">
                                </td>
                                <td style="width: 24%;">
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm border-0 bg-transparent text-end exp-amt-input" placeholder="-" oninput="syncExplanation()">
                                </td>
                                <td class="text-center" style="width: 4%;">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeExplanationRow(this)" title="Remove">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="2" class="text-center">Total Amount</td>
                            <td class="text-end font-monospace pe-2" id="expTotalAmount">-</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- 3. FULL-WIDTH ACCOUNTING ENTRY TABLE (1st Screenshot Style) -->
            <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom border-dark">
                <span class="v-label mb-0">ACCOUNTING ENTRY</span>
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <label for="attachment" class="v-label mb-0 text-primary"><i class="fa-solid fa-paperclip me-1"></i>Attach Memo/Bill:</label>
                        <input type="file" name="attachment" id="attachment" class="form-control form-control-sm" style="max-width: 210px;" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill py-0 px-3" onclick="addRow()">
                        <i class="fa-solid fa-plus me-1"></i>Add Row
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm v-table mb-0" id="entriesTable">
                    <thead style="background-color: #d9d9d9;">
                        <tr>
                            <th style="width: 12%;">G/L A/C No</th>
                            <th style="width: 36%;">G/L A/C Name <span class="text-danger">*</span></th>
                            <th style="width: 15%;">Debit Amount</th>
                            <th style="width: 15%;">Credit Amount</th>
                            <th style="width: 18%;">Particulars</th>
                            <th style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="entriesBody">
                        @for ($i = 0; $i < 2; $i++)
                            <tr class="entry-row">
                                <td>
                                    <input type="text" list="glCodesList" class="form-control form-control-sm font-monospace fw-bold coa-code-input" placeholder="Type Code..." autocomplete="off" oninput="onCoaCodeInput(this)" onchange="onCoaCodeInput(this)" required>
                                    <input type="hidden" name="entries[{{ $i }}][chart_of_account_id]" class="coa-id-input" value="">
                                    <input type="hidden" name="entries[{{ $i }}][gla_code]" class="gla-input" value="">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm bg-light gl-name-input fw-semibold" placeholder="Auto-filled G/L A/C Name" readonly>
                                    <div class="budget-badge mt-1" style="font-size: 0.72rem;"></div>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="entries[{{ $i }}][debit_amount]" class="form-control form-control-sm text-end debit-input" placeholder="0.00" oninput="calculateTotals(this, 'debit')">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="entries[{{ $i }}][credit_amount]" class="form-control form-control-sm text-end credit-input" placeholder="0.00" oninput="calculateTotals(this, 'credit')">
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="entries[{{ $i }}][other_office_name]" class="form-control form-control-sm particulars-input" placeholder="Particulars (optional)" autocomplete="off">
                                        <button type="button" class="btn btn-outline-primary add-contractor-btn d-none" onclick="openContractorModal(this)" title="Add New Contractor">
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                    </div>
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
                        <tr class="fw-bold bg-light">
                            <td colspan="2" class="text-end pe-3">
                                <span id="balanceStatusBadge" class="badge bg-secondary me-2">Out of Balance: ৳ 0.00</span>
                                Total
                            </td>
                            <td class="text-end font-monospace text-primary" id="totalDebitDisplay">0.00</td>
                            <td class="text-end font-monospace text-success" id="totalCreditDisplay">0.00</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- 4. AMOUNT IN WORDS & HORIZONTAL SIGNATORIES (1st Screenshot Style) -->
            <div class="p-3 border-top border-dark">
                <div class="mb-4 fw-bold" style="font-size: 0.92rem;">
                    Amount in words: <span id="amountWordsLine" class="fw-normal ms-1">**** ZERO TAKA ONLY</span>
                </div>

                <div class="row text-center pt-4 mt-3 g-3">
                    <div class="col-4">
                        <div class="mx-auto border-top border-dark pt-1" style="max-width: 220px;">
                            <div class="fw-semibold small">Prepared By</div>
                            <div class="text-uppercase small fw-bold mt-1">{{ auth()->user()->name }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="mx-auto border-top border-dark pt-1" style="max-width: 220px;">
                            <div class="fw-semibold small">Checked By</div>
                            <div class="text-muted small fst-italic mt-1">Pending</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="mx-auto border-top border-dark pt-1" style="max-width: 220px;">
                            <div class="fw-semibold small">Approved By</div>
                            <div class="text-muted small fst-italic mt-1">Pending</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Budget Alert Summary Banner -->
        <div id="budgetWarningBanner" class="alert alert-warning border-warning shadow-sm mt-3 mb-0 d-none">
            <i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>
            <strong>বাজেট সতর্কবার্তা (Budget Alert):</strong>
            <span id="budgetWarningText"></span>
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

    <datalist id="glCodesList">
        @foreach ($accounts as $acc)
            <option value="{{ $acc->account_code }}">{{ $acc->account_name }}</option>
        @endforeach
    </datalist>

    <datalist id="particulars901to925List">
        @foreach ($costCenters as $cc)
            <option value="{{ $cc->code }} - {{ $cc->name }}">{{ $cc->name_bn }} (Office)</option>
        @endforeach
        @foreach ($employees as $emp)
            <option value="{{ $emp->erp_no ? $emp->erp_no . ' - ' : '' }}{{ $emp->name }}">{{ $emp->designation ?? $emp->name_bn }} (Employee)</option>
        @endforeach
    </datalist>

    @include('vouchers._contractor_modal_and_datalists')
</div>
@endsection

@push('scripts')
<script>
let rowIndex = 2;
const accountOptionsHtml = `@foreach ($accounts as $acc)<option value="{{ $acc->id }}" data-code="{{ $acc->account_code }}" data-name="{{ $acc->account_code }}-{{ $acc->account_name }}">{{ $acc->account_code }}</option>@endforeach`;
const journalTemplates = @json($templates->keyBy('id'));
const budgetCache = {};
const coaByCode = {
    @foreach ($accounts as $acc)
        @json(strtoupper(trim($acc->account_code))): { id: {{ $acc->id }}, code: @json($acc->account_code), name: @json($acc->account_code . '-' . $acc->account_name) },
    @endforeach
};
const coaById = {
    @foreach ($accounts as $acc)
        {{ $acc->id }}: { id: {{ $acc->id }}, code: @json($acc->account_code), name: @json($acc->account_code . '-' . $acc->account_name) },
    @endforeach
};

function updateJvPreview() {
    const dateVal = document.getElementById('date').value;
    if (dateVal) {
        const ym = dateVal.slice(0, 7).replace('-', '');
        document.getElementById('jvNumberPreview').value = 'JV-' + ym + '-AUTO';
    }
}

function onCoaCodeInput(inputEl) {
    const val = inputEl.value.trim();
    const row = inputEl.closest('tr');
    const acc = coaByCode[val.toUpperCase()];
    row.querySelector('.coa-id-input').value = acc ? acc.id : '';
    row.querySelector('.gla-input').value = acc ? acc.code : val;
    const nameInput = row.querySelector('.gl-name-input');
    if (nameInput) nameInput.value = acc ? acc.name : '';

    // Conditional Particulars
    if (typeof applyParticularsCondition === 'function') {
        applyParticularsCondition(row, val);
    }

    checkRowBudget(row);
}

function addRow() {
    const tbody = document.getElementById('entriesBody');
    const tr = document.createElement('tr');
    tr.className = 'entry-row';
    tr.innerHTML = `
        <td>
            <input type="text" list="glCodesList" class="form-control form-control-sm font-monospace fw-bold coa-code-input" placeholder="Type Code..." autocomplete="off" oninput="onCoaCodeInput(this)" onchange="onCoaCodeInput(this)" required>
            <input type="hidden" name="entries[${rowIndex}][chart_of_account_id]" class="coa-id-input" value="">
            <input type="hidden" name="entries[${rowIndex}][gla_code]" class="gla-input" value="">
        </td>
        <td>
            <input type="text" class="form-control form-control-sm bg-light gl-name-input fw-semibold" placeholder="Auto-filled G/L A/C Name" readonly>
            <div class="budget-badge mt-1" style="font-size: 0.72rem;"></div>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="entries[${rowIndex}][debit_amount]" class="form-control form-control-sm text-end debit-input" placeholder="0.00" oninput="calculateTotals(this, 'debit')">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="entries[${rowIndex}][credit_amount]" class="form-control form-control-sm text-end credit-input" placeholder="0.00" oninput="calculateTotals(this, 'credit')">
        </td>
        <td>
            <div class="input-group input-group-sm">
                <input type="text" name="entries[${rowIndex}][other_office_name]" class="form-control form-control-sm particulars-input" placeholder="Particulars (optional)" autocomplete="off">
                <button type="button" class="btn btn-outline-primary add-contractor-btn d-none" onclick="openContractorModal(this)" title="Add New Contractor">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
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
    return tr;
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

    const amtWordsEl = document.getElementById('amountWordsLine');
    if (amtWordsEl) {
        const maxAmt = Math.max(totalDebit, totalCredit);
        amtWordsEl.textContent = maxAmt > 0 ? ('**** ' + numberToWordsTaka(maxAmt)) : '**** ZERO TAKA ONLY';
    }
    recheckAllBudgets();
}

function numberToWordsTaka(amount) {
    const ones = ['', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE', 'TEN',
        'ELEVEN', 'TWELVE', 'THIRTEEN', 'FOURTEEN', 'FIFTEEN', 'SIXTEEN', 'SEVENTEEN', 'EIGHTEEN', 'NINETEEN'];
    const tens = ['', '', 'TWENTY', 'THIRTY', 'FORTY', 'FIFTY', 'SIXTY', 'SEVENTY', 'EIGHTY', 'NINETY'];
    function below1000(n) {
        let s = '';
        if (n >= 100) { s += ones[Math.floor(n / 100)] + ' HUNDRED '; n %= 100; }
        if (n >= 20) { s += tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : ''); }
        else if (n > 0) { s += ones[n]; }
        return s.trim();
    }
    function convert(num) {
        if (num === 0) return 'ZERO';
        const parts = [];
        const crore = Math.floor(num / 10000000); num %= 10000000;
        const lakh = Math.floor(num / 100000); num %= 100000;
        const thousand = Math.floor(num / 1000); num %= 1000;
        if (crore) parts.push(below1000(crore) + ' CRORE');
        if (lakh) parts.push(below1000(lakh) + ' LAKH');
        if (thousand) parts.push(below1000(thousand) + ' THOUSAND');
        if (num) parts.push(below1000(num));
        return parts.join(' ').trim();
    }
    const whole = Math.floor(amount);
    const paisa = Math.round((amount - whole) * 100);
    let res = convert(whole) + ' TAKA';
    if (paisa > 0) res += ' AND ' + convert(paisa) + ' PAISA';
    return res + ' ONLY';
}

async function checkRowBudget(row) {
    const ccId = document.getElementById('cost_center_id').value;
    const coaId = row.querySelector('.coa-id-input')?.value;
    const badgeEl = row.querySelector('.budget-badge');
    if (!badgeEl) return;

    if (!ccId || !coaId) {
        badgeEl.innerHTML = '';
        updateBudgetBanner();
        return;
    }

    const cacheKey = `${ccId}_${coaId}`;
    let data = budgetCache[cacheKey];
    if (!data) {
        try {
            const res = await fetch(`{{ route('vouchers.budget_check') }}?cost_center_id=${ccId}&chart_of_account_id=${coaId}`);
            data = await res.json();
            budgetCache[cacheKey] = data;
        } catch (e) {
            return;
        }
    }

    if (!data.is_expense) {
        badgeEl.innerHTML = '';
        updateBudgetBanner();
        return;
    }

    const debitAmt = parseFloat(row.querySelector('.debit-input')?.value) || 0;

    if (!data.has_budget) {
        badgeEl.innerHTML = `<span class="text-warning-emphasis"><i class="fa-solid fa-circle-info me-1"></i>No budget allocated for this Cost Center</span>`;
        row.dataset.budgetExceeded = debitAmt > 0 ? '1' : '0';
        row.dataset.budgetMsg = `${data.account_code} (${data.account_name}): কোনো বাজেট বরাদ্দ নেই`;
    } else {
        const rem = parseFloat(data.remaining);
        const remFmt = rem.toLocaleString('en-US', { minimumFractionDigits: 2 });
        if (debitAmt > rem) {
            const over = (debitAmt - rem).toLocaleString('en-US', { minimumFractionDigits: 2 });
            badgeEl.innerHTML = `<span class="text-danger fw-bold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Budget Exceeded! Remaining: ৳ ${remFmt} (Shortfall: ৳ ${over})</span>`;
            row.dataset.budgetExceeded = '1';
            row.dataset.budgetMsg = `${data.account_code} - অবশিষ্ট বাজেট ৳ ${remFmt}, ঘাটতি ৳ ${over}`;
        } else {
            badgeEl.innerHTML = `<span class="text-success fw-semibold"><i class="fa-solid fa-wallet me-1"></i>Remaining Budget: ৳ ${remFmt}</span>`;
            row.dataset.budgetExceeded = '0';
        }
    }
    updateBudgetBanner();
}

function recheckAllBudgets() {
    document.querySelectorAll('.entry-row').forEach(row => checkRowBudget(row));
}

function updateBudgetBanner() {
    const warnings = [];
    document.querySelectorAll('.entry-row').forEach(row => {
        if (row.dataset.budgetExceeded === '1' && row.dataset.budgetMsg) {
            warnings.push(row.dataset.budgetMsg);
        }
    });
    const banner = document.getElementById('budgetWarningBanner');
    if (warnings.length > 0) {
        document.getElementById('budgetWarningText').textContent = warnings.join(' | ');
        banner.classList.remove('d-none');
    } else {
        banner.classList.add('d-none');
    }
}

async function saveJournalTemplate() {
    const name = prompt('টেমপ্লেটের নাম লিখুন (যেমন: Monthly Salary Adjustment):');
    if (!name || !name.trim()) return;

    const entries = [];
    document.querySelectorAll('.entry-row').forEach(row => {
        const coaId = row.querySelector('.coa-id-input')?.value;
        if (!coaId) return;
        entries.push({
            chart_of_account_id: coaId,
            gla_code: row.querySelector('.gla-input')?.value || '',
            other_office_name: row.querySelector('input[name$="[other_office_name]"]')?.value || '',
            line_narration: row.querySelector('input[name$="[line_narration]"]')?.value || '',
            debit_amount: parseFloat(row.querySelector('.debit-input')?.value) || 0,
            credit_amount: parseFloat(row.querySelector('.credit-input')?.value) || 0,
        });
    });

    if (entries.length < 2) {
        alert('জার্নাল টেমপ্লেট সংরক্ষণ করতে অন্তত দুইটি Account Head নির্বাচন করুন।');
        return;
    }

    const payload = {
        name: name.trim(),
        voucher_type: 'journal_voucher',
        cost_center_id: document.getElementById('cost_center_id').value || null,
        narration: document.getElementById('narrationHidden').value || null,
        entries: entries,
    };

    const res = await fetch(`{{ route('vouchers.templates.store') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
        },
        body: JSON.stringify(payload),
    });

    const json = await res.json();
    if (json.success && json.template) {
        journalTemplates[json.template.id] = json.template;
        const sel = document.getElementById('templateSelector');
        const opt = new Option(json.template.name, json.template.id, true, true);
        sel.add(opt);
        alert('টেমপ্লেট সফলভাবে সংরক্ষণ করা হয়েছে!');
    } else {
        alert('টেমপ্লেট সংরক্ষণ করা যায়নি। অনুগ্রহ করে তথ্য যাচাই করুন।');
    }
}

function loadJournalTemplate(tplId) {
    const tpl = journalTemplates[tplId];
    if (!tpl) return;

    if (tpl.cost_center_id) document.getElementById('cost_center_id').value = tpl.cost_center_id;
    const expInputs = document.querySelectorAll('.exp-line-input');
    expInputs.forEach(el => el.value = '');
    if (tpl.narration && expInputs.length > 0) {
        const parts = tpl.narration.split(' | ');
        parts.forEach((p, idx) => {
            if (expInputs[idx]) expInputs[idx].value = p;
        });
    }
    syncExplanation();

    const tbody = document.getElementById('entriesBody');
    tbody.innerHTML = '';
    rowIndex = 0;

    (tpl.entries || []).forEach(item => {
        const tr = addRow();
        const codeInput = tr.querySelector('.coa-code-input');
        const acc = coaById[item.chart_of_account_id];
        codeInput.value = acc ? acc.code : (item.gla_code || '');
        onCoaCodeInput(codeInput);
        const officeInput = tr.querySelector('input[name$="[other_office_name]"]');
        if (officeInput) officeInput.value = item.other_office_name || '';
        const ln = tr.querySelector('input[name$="[line_narration]"]');
        if (ln) ln.value = item.line_narration || '';

        const dr = parseFloat(item.debit_amount) || 0;
        const cr = parseFloat(item.credit_amount) || 0;
        tr.querySelector('.debit-input').value = dr > 0 ? dr.toFixed(2) : '';
        tr.querySelector('.credit-input').value = cr > 0 ? cr.toFixed(2) : '';
    });

    while (rowIndex < 2) addRow();
    calculateTotals();
}

function addExplanationRow() {
    const tbody = document.getElementById('explanationBody');
    const tr = document.createElement('tr');
    tr.className = 'exp-row';
    tr.innerHTML = `
        <td class="text-center fw-semibold exp-row-num" style="width: 5%;"></td>
        <td style="width: 67%;">
            <input type="text" class="form-control form-control-sm border-0 bg-transparent exp-line-input" oninput="syncExplanation()">
        </td>
        <td style="width: 24%;">
            <input type="number" step="0.01" min="0" class="form-control form-control-sm border-0 bg-transparent text-end exp-amt-input" placeholder="-" oninput="syncExplanation()">
        </td>
        <td class="text-center" style="width: 4%;">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeExplanationRow(this)" title="Remove">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    renumberExplanationRows();
}

function removeExplanationRow(btn) {
    const rows = document.querySelectorAll('.exp-row');
    if (rows.length > 1) {
        btn.closest('tr').remove();
        renumberExplanationRows();
        syncExplanation();
    }
}

function renumberExplanationRows() {
    const rows = document.querySelectorAll('.exp-row');
    rows.forEach((row, idx) => {
        row.querySelector('.exp-row-num').textContent = idx + 1;
        const btn = row.querySelector('button[onclick^="removeExplanationRow"]');
        if (btn) btn.disabled = rows.length <= 1;
    });
}

function syncExplanation() {
    const lines = [];
    document.querySelectorAll('.exp-line-input').forEach(el => {
        const v = el.value.trim();
        if (v) lines.push(v);
    });
    document.getElementById('narrationHidden').value = lines.join(' | ');

    let total = 0;
    document.querySelectorAll('.exp-amt-input').forEach(el => {
        total += parseFloat(el.value) || 0;
    });
    document.getElementById('expTotalAmount').textContent = total > 0
        ? total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        : '-';
}

document.addEventListener('DOMContentLoaded', function () {
    updateJvPreview();
    calculateTotals();
    syncExplanation();
});
</script>
@endpush
