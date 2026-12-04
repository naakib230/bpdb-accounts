@extends('layouts.app')

@section('title', 'Cash Voucher | BPDB Accounts')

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
        border-color: #0f766e;
        box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.15);
    }
    .v-title-box {
        border: 2px solid #1e293b;
        background: #f1f5f9;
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
    .v-auto-row {
        background-color: #ecfdf5 !important;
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
                <i class="fa-solid fa-file-invoice-dollar text-success me-2"></i>CASH VOUCHER (BPDB Standard Format)
            </h5>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Template Selector & Save -->
            <div class="input-group input-group-sm" style="width: auto;">
                <span class="input-group-text bg-white"><i class="fa-solid fa-layer-group text-primary"></i></span>
                <select id="templateSelector" class="form-select form-select-sm" style="max-width: 210px;" onchange="loadCashTemplate(this.value)">
                    <option value="">-- Load Template --</option>
                    @foreach ($templates as $tpl)
                        <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="saveCashTemplate()" title="Save current form as reusable template">
                    <i class="fa-regular fa-bookmark me-1"></i>Save Template
                </button>
            </div>
            <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" onclick="window.print()" title="Print or Save as PDF">
                <i class="fa-solid fa-print me-1"></i>Print / PDF
            </button>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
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

    <form method="POST" action="{{ route('vouchers.store_cash') }}" enctype="multipart/form-data" id="cashVoucherForm">
        @csrf
        <input type="hidden" name="amount" id="totalAmountHidden" value="{{ old('amount', 0) }}">

        <div class="bpdb-voucher-sheet">
            <!-- 1. HEADER SECTION (Matches Manual PDF Top) -->
            <div class="row g-0 border-bottom border-dark border-2">
                <!-- Left: POWER DEVELOPMENT BOARD & OFFICE -->
                <div class="col-12 col-lg-7 p-3 border-end border-dark">
                    <h4 class="fw-bold mb-1 tracking-wide" style="letter-spacing: 0.03em;">BANGLADESH POWER DEVELOPMENT BOARD</h4>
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

                    <!-- Bank Account (Line-by-line selected Cash/Bank Codes 130-140 excl. 131) -->
                    <div class="row g-2 mt-2 pt-2 border-top">
                        <input type="hidden" id="cash_type" name="cash_type" value="{{ old('cash_type', 'bank_payment') }}">
                        <input type="hidden" id="bank_account_id" name="bank_account_id" value="{{ old('bank_account_id') }}">
                        <div class="col-12" id="bankAccountCol">
                            <div class="v-label mb-1">CASH / BANK ACCOUNTS (Selected Codes 130–140, excl. 131)</div>
                            <div id="selectedCashCodesBox" class="border rounded bg-light p-2 small text-muted" style="min-height: 36px;">
                                No cash/bank code (130–140, excl. 131) selected yet.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: CASH VOUCHER, DATE, CV NO, CHEQUE NO -->
                <div class="col-12 col-lg-5 p-3 bg-light bg-opacity-50">
                    <div class="v-title-box mb-2">CASH VOUCHER</div>
                    <div class="row g-2 align-items-center mb-1">
                        <div class="col-4"><label for="date" class="v-label mb-0">DATE <span class="text-danger">*</span> :</label></div>
                        <div class="col-8">
                            <input type="date" class="form-control v-input" id="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required onchange="updateCvPreview()">
                        </div>
                    </div>
                    <div class="row g-2 align-items-center mb-1">
                        <div class="col-4"><span class="v-label">CV. NO :</span></div>
                        <div class="col-8">
                            <input type="text" class="form-control v-input fw-bold text-primary" id="cvNumberPreview" value="CV-{{ date('Ym') }}-AUTO" readonly>
                        </div>
                    </div>
                    <div id="chequeMetaRows">
                        <div class="row g-2 align-items-center mb-1">
                            <div class="col-4"><label for="cheque_number" class="v-label mb-0">CHEQUE NO. :</label></div>
                            <div class="col-4">
                                <input type="text" class="form-control v-input" id="cheque_number" name="cheque_number" value="{{ old('cheque_number') }}" placeholder="CHQ-...">
                            </div>
                            <div class="col-4">
                                <input type="date" class="form-control v-input" id="cheque_date" name="cheque_date" value="{{ old('cheque_date') }}" title="Cheque Date">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. IN PAYMENT OF | AMOUNT (TAKA) TABLE (1st Screenshot Style) -->
            <div class="p-3 border-bottom border-dark border-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div style="width: 85px;"></div>
                    <div class="text-center fw-semibold" style="font-size: 0.9rem;">
                        IN PAYMENT OF (Narration / Particulars) <span class="text-danger">*</span>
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
                                    <input type="text" class="form-control form-control-sm border-0 bg-transparent exp-line-input" placeholder="{{ $row === 1 ? 'Enter detailed payment/receipt purpose, bill/memo reference...' : '' }}" oninput="syncExplanation()">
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

            <!-- 4. FULL-WIDTH ACCOUNTING ENTRY TABLE (1st Screenshot Style) -->
            <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom border-dark">
                <span class="v-label mb-0">ACCOUNTING ENTRY</span>
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <label for="attachment" class="v-label mb-0 text-primary"><i class="fa-solid fa-paperclip me-1"></i>Attach Bill/Memo:</label>
                        <input type="file" name="attachment" id="attachment" class="form-control form-control-sm" style="max-width: 210px;" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-3" onclick="addCashEntryRow()">
                        <i class="fa-solid fa-plus me-1"></i>Add Line
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm v-table mb-0" id="cashEntriesTable">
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
                    <tbody id="cashEntriesBody">
                        @for ($i = 0; $i < 2; $i++)
                            <tr class="cash-entry-row">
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
                                    <input type="number" step="0.01" min="0" name="entries[{{ $i }}][debit_amount]" class="form-control form-control-sm text-end line-amt-debit" placeholder="0.00" oninput="onCashLineAmount(this)">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="entries[{{ $i }}][credit_amount]" class="form-control form-control-sm text-end line-amt-credit" placeholder="0.00" oninput="onCashLineAmount(this)">
                                </td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="entries[{{ $i }}][other_office_name]" class="form-control form-control-sm particulars-input" placeholder="Particulars (optional)" autocomplete="off">
                                        <button type="button" class="btn btn-outline-primary add-contractor-btn d-none" onclick="openContractorModal(this)" title="Add New Contractor">
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                    </div>
                                </td>
                                <input type="hidden" name="entries[{{ $i }}][amount]" class="line-amount-hidden" value="0">
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeCashRow(this)" title="Remove">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold bg-light">
                            <td colspan="2" class="text-end pe-3">
                                <span id="balanceStatusBadge" class="badge bg-secondary me-2">Out of Balance (Diff: ৳ 0.00)</span>
                                Total
                            </td>
                            <td class="text-end font-monospace" id="totalDebitCell">0.00</td>
                            <td class="text-end font-monospace" id="totalCreditCell">0.00</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- 5. AMOUNT IN WORDS & HORIZONTAL SIGNATORIES (1st Screenshot Style) -->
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
                <button type="submit" name="submit_action" value="save_draft" class="btn btn-outline-success rounded-pill px-4 fw-semibold">
                    <i class="fa-regular fa-floppy-disk me-2"></i>খসড়া হিসেবে সংরক্ষণ (Save Draft)
                </button>
                <button type="submit" name="submit_action" value="submit_for_approval" class="btn btn-success rounded-pill px-4 shadow-sm fw-semibold">
                    <i class="fa-solid fa-paper-plane me-2"></i>অনুমোদনের জন্য পেশ করুন (Submit)
                </button>
            </div>
        </div>
    </form>

    <datalist id="glCodesList">
        @foreach ($expenseAndAssetAccounts as $acc)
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
let cashRowIdx = 2;
const coaOptionsHtml = `@foreach ($expenseAndAssetAccounts as $acc)<option value="{{ $acc->id }}" data-code="{{ $acc->account_code }}" data-name="{{ $acc->account_code }}-{{ $acc->account_name }}">{{ $acc->account_code }}</option>@endforeach`;
const cashTemplates = @json($templates->keyBy('id'));
const budgetCache = {};
const coaByCode = {
    @foreach ($expenseAndAssetAccounts as $acc)
        @json(strtoupper(trim($acc->account_code))): { id: {{ $acc->id }}, code: @json($acc->account_code), name: @json($acc->account_code . '-' . $acc->account_name) },
    @endforeach
};
const coaById = {
    @foreach ($expenseAndAssetAccounts as $acc)
        {{ $acc->id }}: { id: {{ $acc->id }}, code: @json($acc->account_code), name: @json($acc->account_code . '-' . $acc->account_name) },
    @endforeach
};

function toggleCashFields() {
    updatePreview();
}

function updateCvPreview() {
    const dateVal = document.getElementById('date').value;
    if (dateVal) {
        const ym = dateVal.slice(0, 7).replace('-', '');
        document.getElementById('cvNumberPreview').value = 'CV-' + ym + '-AUTO';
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

function addCashEntryRow() {
    const tbody = document.getElementById('cashEntriesBody');
    const tr = document.createElement('tr');
    tr.className = 'cash-entry-row';
    tr.innerHTML = `
        <td>
            <input type="text" list="glCodesList" class="form-control form-control-sm font-monospace fw-bold coa-code-input" placeholder="Type Code..." autocomplete="off" oninput="onCoaCodeInput(this)" onchange="onCoaCodeInput(this)" required>
            <input type="hidden" name="entries[${cashRowIdx}][chart_of_account_id]" class="coa-id-input" value="">
            <input type="hidden" name="entries[${cashRowIdx}][gla_code]" class="gla-input" value="">
        </td>
        <td>
            <input type="text" class="form-control form-control-sm bg-light gl-name-input fw-semibold" placeholder="Auto-filled G/L A/C Name" readonly>
            <div class="budget-badge mt-1" style="font-size: 0.72rem;"></div>
        </td>
        <td><input type="number" step="0.01" min="0" name="entries[${cashRowIdx}][debit_amount]" class="form-control form-control-sm text-end line-amt-debit" placeholder="0.00" oninput="onCashLineAmount(this)"></td>
        <td><input type="number" step="0.01" min="0" name="entries[${cashRowIdx}][credit_amount]" class="form-control form-control-sm text-end line-amt-credit" placeholder="0.00" oninput="onCashLineAmount(this)"></td>
        <td>
            <div class="input-group input-group-sm">
                <input type="text" name="entries[${cashRowIdx}][other_office_name]" class="form-control form-control-sm particulars-input" placeholder="Particulars (optional)" autocomplete="off">
                <button type="button" class="btn btn-outline-primary add-contractor-btn d-none" onclick="openContractorModal(this)" title="Add New Contractor">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
        </td>
        <input type="hidden" name="entries[${cashRowIdx}][amount]" class="line-amount-hidden" value="0">
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeCashRow(this)" title="Remove">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    cashRowIdx++;
    updateCashRemoveButtons();
    updatePreview();
    return tr;
}

function removeCashRow(btn) {
    const rows = document.querySelectorAll('.cash-entry-row');
    if (rows.length > 1) {
        btn.closest('tr').remove();
        updateCashRemoveButtons();
        updatePreview();
    }
}

function updateCashRemoveButtons() {
    const rows = document.querySelectorAll('.cash-entry-row');
    rows.forEach((row) => {
        const btn = row.querySelector('button[onclick^="removeCashRow"]');
        if (btn) btn.disabled = rows.length <= 1;
    });
}

function onCashLineAmount(inputEl) {
    const row = inputEl.closest('tr');
    const isDebit = inputEl.classList.contains('line-amt-debit');
    const val = parseFloat(inputEl.value) || 0;
    row.querySelector('.line-amount-hidden').value = val.toFixed(2);

    if (val > 0) {
        if (isDebit) {
            row.querySelector('.line-amt-credit').value = '';
        } else {
            row.querySelector('.line-amt-debit').value = '';
        }
    }
    updatePreview();
}

function updatePreview() {
    let totalDebit = 0;
    let totalCredit = 0;

    document.querySelectorAll('.cash-entry-row').forEach((row) => {
        const drInput = row.querySelector('.line-amt-debit');
        const crInput = row.querySelector('.line-amt-credit');
        const hiddenInput = row.querySelector('.line-amount-hidden');

        drInput.readOnly = false;
        crInput.readOnly = false;
        drInput.classList.remove('bg-light');
        crInput.classList.remove('bg-light');

        const dr = parseFloat(drInput.value) || 0;
        const cr = parseFloat(crInput.value) || 0;
        hiddenInput.value = (dr > 0 ? dr : cr).toFixed(2);
        totalDebit += dr;
        totalCredit += cr;
    });

    // Update line-by-line Cash/Bank Codes (130-140 excl. 131) in header & sum their Credit amounts
    const cashLines = [];
    let cashBankCreditTotal = 0;
    document.querySelectorAll('.cash-entry-row').forEach((row) => {
        const code = (row.querySelector('.coa-code-input')?.value || '').trim();
        const num = parseInt(code, 10);
        if (!isNaN(num) && num >= 130 && num <= 140 && num !== 131) {
            const name = row.querySelector('.gl-name-input')?.value || code;
            const part = row.querySelector('.particulars-input')?.value || '';
            const cr = parseFloat(row.querySelector('.line-amt-credit')?.value) || 0;
            if (cr > 0) cashBankCreditTotal += cr;
            cashLines.push(`<div class="text-dark fw-semibold"><span class="font-monospace text-primary">${code}</span> — ${name}${part ? ' <span class="text-success">(' + part + ')</span>' : ''}</div>`);
        }
    });
    const cashBox = document.getElementById('selectedCashCodesBox');
    if (cashBox) {
        cashBox.innerHTML = cashLines.length > 0
            ? cashLines.join('')
            : '<span class="text-muted">No cash/bank code (130–140, excl. 131) selected yet.</span>';
    }

    const total = Math.max(totalDebit, totalCredit);
    document.getElementById('totalDebitCell').textContent = totalDebit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('totalCreditCell').textContent = totalCredit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('totalAmountHidden').value = total.toFixed(2);

    const diff = Math.abs(totalDebit - totalCredit);
    const badge = document.getElementById('balanceStatusBadge');
    if (badge) {
        if (totalDebit > 0 && diff < 0.01) {
            badge.className = 'badge bg-success me-2';
            badge.innerHTML = '<i class="fa-solid fa-check-circle me-1"></i>Balanced (৳ ' + totalDebit.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ')';
        } else {
            badge.className = 'badge bg-danger me-2';
            badge.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i>Out of Balance (Diff: ৳ ' + diff.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ')';
        }
    }
    const words = cashBankCreditTotal > 0 ? numberToWordsTaka(cashBankCreditTotal) : '';
    document.getElementById('amountWordsLine').textContent = words ? ('**** ' + words.replace(/^Taka\s+/i, '').toUpperCase().replace(/\s+ONLY$/i, '') + ' TAKA ONLY') : '**** ZERO TAKA ONLY';
    recheckAllBudgets();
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

    const lineAmt = parseFloat(row.querySelector('.line-amount-hidden')?.value) || 0;
    const type = document.getElementById('cash_type').value;
    const isPayment = type.endsWith('_payment');

    if (!data.has_budget) {
        badgeEl.innerHTML = `<span class="text-warning-emphasis"><i class="fa-solid fa-circle-info me-1"></i>No budget allocated for this Cost Center</span>`;
        row.dataset.budgetExceeded = isPayment && lineAmt > 0 ? '1' : '0';
        row.dataset.budgetMsg = `${data.account_code} (${data.account_name}): কোনো বাজেট বরাদ্দ নেই`;
    } else {
        const rem = parseFloat(data.remaining);
        const remFmt = rem.toLocaleString('en-US', { minimumFractionDigits: 2 });
        if (isPayment && lineAmt > rem) {
            const over = (lineAmt - rem).toLocaleString('en-US', { minimumFractionDigits: 2 });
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
    document.querySelectorAll('.cash-entry-row').forEach(row => checkRowBudget(row));
}

function updateBudgetBanner() {
    const warnings = [];
    document.querySelectorAll('.cash-entry-row').forEach(row => {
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

async function saveCashTemplate() {
    const name = prompt('টেমপ্লেটের নাম লিখুন (যেমন: Monthly Office Electricity Bill):');
    if (!name || !name.trim()) return;

    const entries = [];
    document.querySelectorAll('.cash-entry-row').forEach(row => {
        const coaId = row.querySelector('.coa-id-input')?.value;
        if (!coaId) return;
        entries.push({
            chart_of_account_id: coaId,
            gla_code: row.querySelector('.gla-input')?.value || '',
            other_office_name: row.querySelector('input[name$="[other_office_name]"]')?.value || '',
            amount: parseFloat(row.querySelector('.line-amount-hidden')?.value) || 0,
        });
    });

    if (entries.length === 0) {
        alert('টেমপ্লেট সংরক্ষণ করতে অন্তত একটি Account Head নির্বাচন করুন।');
        return;
    }

    const payload = {
        name: name.trim(),
        voucher_type: 'cash_voucher',
        cash_type: document.getElementById('cash_type').value,
        cost_center_id: document.getElementById('cost_center_id').value || null,
        bank_account_id: document.getElementById('bank_account_id').value || null,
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
        cashTemplates[json.template.id] = json.template;
        const sel = document.getElementById('templateSelector');
        const opt = new Option(json.template.name, json.template.id, true, true);
        sel.add(opt);
        alert('টেমপ্লেট সফলভাবে সংরক্ষণ করা হয়েছে!');
    } else {
        alert('টেমপ্লেট সংরক্ষণ করা যায়নি। অনুগ্রহ করে তথ্য যাচাই করুন।');
    }
}

function loadCashTemplate(tplId) {
    const tpl = cashTemplates[tplId];
    if (!tpl) return;

    if (tpl.cash_type) document.getElementById('cash_type').value = tpl.cash_type;
    toggleCashFields();

    if (tpl.cost_center_id) document.getElementById('cost_center_id').value = tpl.cost_center_id;
    if (tpl.bank_account_id) document.getElementById('bank_account_id').value = tpl.bank_account_id;
    const expInputs = document.querySelectorAll('.exp-line-input');
    expInputs.forEach(el => el.value = '');
    if (tpl.narration && expInputs.length > 0) {
        tpl.narration.split(' | ').forEach((p, idx) => {
            if (expInputs[idx]) expInputs[idx].value = p;
        });
    }
    syncExplanation();

    const tbody = document.getElementById('cashEntriesBody');
    tbody.innerHTML = '';
    cashRowIdx = 0;

    const isPayment = (tpl.cash_type || 'bank_payment').endsWith('_payment');
    (tpl.entries || []).forEach(item => {
        const tr = addCashEntryRow();
        const codeInput = tr.querySelector('.coa-code-input');
        const acc = coaById[item.chart_of_account_id];
        codeInput.value = acc ? acc.code : (item.gla_code || '');
        onCoaCodeInput(codeInput);
        const officeInput = tr.querySelector('input[name$="[other_office_name]"]');
        if (officeInput) officeInput.value = item.other_office_name || '';

        const amt = parseFloat(item.amount) || 0;
        if (isPayment) {
            tr.querySelector('.line-amt-debit').value = amt > 0 ? amt.toFixed(2) : '';
        } else {
            tr.querySelector('.line-amt-credit').value = amt > 0 ? amt.toFixed(2) : '';
        }
        tr.querySelector('.line-amount-hidden').value = amt.toFixed(2);
    });

    if (cashRowIdx === 0) addCashEntryRow();
    updatePreview();
}

function numberToWordsTaka(amount) {
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    function convertBelowThousand(n) {
        let str = '';
        if (n >= 100) {
            str += ones[Math.floor(n / 100)] + ' Hundred ';
            n %= 100;
        }
        if (n >= 20) {
            str += tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
        } else if (n > 0) {
            str += ones[n];
        }
        return str.trim();
    }

    function convertNumber(num) {
        if (num === 0) return 'Zero';
        let parts = [];
        const crore = Math.floor(num / 10000000);
        num %= 10000000;
        const lakh = Math.floor(num / 100000);
        num %= 100000;
        const thousand = Math.floor(num / 1000);
        num %= 1000;

        if (crore) parts.push(convertBelowThousand(crore) + ' Crore');
        if (lakh) parts.push(convertBelowThousand(lakh) + ' Lakh');
        if (thousand) parts.push(convertBelowThousand(thousand) + ' Thousand');
        if (num) parts.push(convertBelowThousand(num));
        return parts.join(' ').trim();
    }

    const whole = Math.floor(amount);
    const paisa = Math.round((amount - whole) * 100);
    let result = 'Taka ' + convertNumber(whole);
    if (paisa > 0) {
        result += ' and Paisa ' + convertNumber(paisa);
    }
    return result + ' Only';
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
    toggleCashFields();
    updateCvPreview();
    syncExplanation();
});
</script>
@endpush
