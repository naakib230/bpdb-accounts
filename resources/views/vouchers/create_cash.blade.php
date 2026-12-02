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
                    <h4 class="fw-bold mb-1 tracking-wide" style="letter-spacing: 0.03em;">POWER DEVELOPMENT BOARD</h4>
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

                    <!-- Transaction Mode & Bank Account -->
                    <div class="row g-2 mt-2 pt-2 border-top">
                        <div class="col-12 col-md-6">
                            <label for="cash_type" class="v-label">Transaction Type <span class="text-danger">*</span></label>
                            <select class="form-select v-select" id="cash_type" name="cash_type" required onchange="toggleCashFields(); updatePreview();">
                                <option value="bank_payment" @selected(old('cash_type', 'bank_payment') === 'bank_payment')>Bank Payment (ব্যাংক চেক প্রদান)</option>
                                <option value="cash_payment" @selected(old('cash_type') === 'cash_payment')>Cash Payment (নগদ প্রদান)</option>
                                <option value="bank_receipt" @selected(old('cash_type') === 'bank_receipt')>Bank Receipt (ব্যাংক প্রাপ্তি)</option>
                                <option value="cash_receipt" @selected(old('cash_type') === 'cash_receipt')>Cash Receipt (নগদ প্রাপ্তি)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6" id="bankAccountCol">
                            <label for="bank_account_id" class="v-label">Bank Account <span class="text-danger">*</span></label>
                            <select class="form-select v-select" id="bank_account_id" name="bank_account_id" onchange="updatePreview()">
                                <option value="">-- Select Bank Account --</option>
                                @foreach ($bankAccounts as $ba)
                                    <option value="{{ $ba->id }}"
                                            data-code="{{ $ba->chartOfAccount?->account_code ?? '101020' }}"
                                            data-name="{{ $ba->bank_name }} - {{ $ba->account_number }}"
                                            @selected(old('bank_account_id') == $ba->id)>
                                        {{ $ba->bank_name }} - {{ $ba->account_number }}
                                    </option>
                                @endforeach
                            </select>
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

            <!-- 2. NAME & ADDRESS + AMOUNT (IN WORDS) -->
            <div class="p-3 border-bottom border-dark">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-12 col-md-2"><label for="payee_payer_name" class="v-label mb-0">NAME &amp; ADDRESS :</label></div>
                    <div class="col-12 col-md-5">
                        <input type="text" class="form-control v-input" id="payee_payer_name" name="payee_payer_name" value="{{ old('payee_payer_name') }}" placeholder="Payee / Payer Full Name">
                    </div>
                    <div class="col-12 col-md-5">
                        <input type="text" class="form-control v-input" id="payee_address" name="payee_address" value="{{ old('payee_address') }}" placeholder="Address / Office / Designation">
                    </div>
                </div>

                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-2"><label for="amount_in_words" class="v-label mb-0">AMOUNT (IN WORDS) :</label></div>
                    <div class="col-12 col-md-7">
                        <input type="text" class="form-control v-input fst-italic fw-semibold text-dark" id="amount_in_words" name="amount_in_words" value="{{ old('amount_in_words') }}" placeholder="Auto-generated in words...">
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold bg-dark text-white">TK.</span>
                            <input type="text" class="form-control fw-bold text-end fs-6 bg-white" id="tkDisplay" value="0.00" readonly>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. IN PAYMENT OF | AMOUNT -->
            <div class="row g-0 border-bottom border-dark border-2">
                <div class="col-12 col-md-9 p-3 border-end border-dark">
                    <div class="v-label text-center border-bottom pb-1 mb-2">IN PAYMENT OF (Narration / Particulars) <span class="text-danger">*</span></div>
                    <textarea class="form-control v-input" id="narration" name="narration" rows="2" placeholder="Enter detailed payment/receipt purpose, bill/memo reference, sanction order..." required>{{ old('narration') }}</textarea>
                </div>
                <div class="col-12 col-md-3 p-3 d-flex flex-column justify-content-between bg-light bg-opacity-50">
                    <div class="v-label text-center border-bottom pb-1 mb-2">AMOUNT (TK.)</div>
                    <div class="text-end fw-bold fs-4 text-success my-auto" id="inPaymentAmountDisplay">৳ 0.00</div>
                    <div class="text-muted text-end" style="font-size: 0.7rem;">Auto-summed from Accounting Entries</div>
                </div>
            </div>

            <!-- 4. BOTTOM SPLIT: ACCOUNTING ENTRY (LEFT) + SIGNATORIES (RIGHT) -->
            <div class="row g-0">
                <!-- LEFT: ACCOUNTING ENTRY TABLE -->
                <div class="col-12 col-lg-8 border-end border-dark d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom border-dark">
                            <span class="v-label mb-0">ACCOUNTING ENTRY</span>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2" onclick="addCashEntryRow()">
                                <i class="fa-solid fa-plus me-1"></i>Add Line
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm v-table mb-0" id="cashEntriesTable">
                                <thead>
                                    <tr>
                                        <th colspan="3" style="width: 24%;">CODE NO.</th>
                                        <th rowspan="2" style="width: 7%;">LF</th>
                                        <th rowspan="2" style="width: 35%;">ACCOUNT HEAD (GLA / Description) <span class="text-danger">*</span></th>
                                        <th colspan="2" style="width: 29%;">AMOUNT</th>
                                        <th rowspan="2" style="width: 5%;"></th>
                                    </tr>
                                    <tr>
                                        <th style="width: 9%;">GLA</th>
                                        <th style="width: 7.5%;">SA</th>
                                        <th style="width: 7.5%;">SA</th>
                                        <th style="width: 14.5%;">DEBIT</th>
                                        <th style="width: 14.5%;">CREDIT</th>
                                    </tr>
                                </thead>
                                <tbody id="cashEntriesBody">
                                    <tr class="cash-entry-row">
                                        <td><input type="text" name="entries[0][gla_code]" class="v-code-input gla-input" placeholder="GLA"></td>
                                        <td><input type="text" name="entries[0][sa1_code]" class="v-code-input sa1-input" placeholder="SA"></td>
                                        <td><input type="text" name="entries[0][sa2_code]" class="v-code-input sa2-input" placeholder="SA"></td>
                                        <td><input type="text" name="entries[0][ledger_folio]" class="v-code-input" placeholder="LF"></td>
                                        <td>
                                            <select name="entries[0][chart_of_account_id]" class="form-select form-select-sm coa-select" required onchange="onCoaChange(this)">
                                                <option value="">-- Select Account Head --</option>
                                                @foreach ($expenseAndAssetAccounts as $acc)
                                                    <option value="{{ $acc->id }}" data-code="{{ $acc->account_code }}">
                                                        {{ $acc->account_code }} - {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="budget-badge mt-1" style="font-size: 0.72rem;"></div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end line-amt-debit" placeholder="0.00" oninput="onCashLineAmount(this)">
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end line-amt-credit" placeholder="0.00" oninput="onCashLineAmount(this)">
                                        </td>
                                        <input type="hidden" name="entries[0][amount]" class="line-amount-hidden" value="0">
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeCashRow(this)" disabled title="Remove">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <!-- Auto-Balancing Cash/Bank Row -->
                                    <tr class="v-auto-row" id="autoOffsetRow">
                                        <td class="text-center font-monospace small fw-bold" id="offsetGla">101020</td>
                                        <td class="text-center font-monospace small" id="offsetSa1">-</td>
                                        <td class="text-center font-monospace small" id="offsetSa2">-</td>
                                        <td class="text-center small text-muted">-</td>
                                        <td class="small fw-semibold text-success">
                                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>
                                            <span id="offsetAccountName">Bank / Cash Account (Auto-Balanced)</span>
                                        </td>
                                        <td class="text-end fw-bold font-monospace small" id="offsetDebit">0.00</td>
                                        <td class="text-end fw-bold font-monospace small" id="offsetCredit">0.00</td>
                                        <td></td>
                                    </tr>
                                    <tr class="table-secondary fw-bold">
                                        <td colspan="5" class="text-end small">TOTAL (DEBIT = CREDIT) :</td>
                                        <td class="text-end font-monospace" id="totalDebitCell">0.00</td>
                                        <td class="text-end font-monospace" id="totalCreditCell">0.00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="px-3 py-2 border-top border-dark bg-light d-flex justify-content-between align-items-center">
                        <span class="v-label mb-0">CONTINUE AT THE BACK IF NECESSARY</span>
                        <div class="d-flex align-items-center gap-2">
                            <label for="attachment" class="v-label mb-0 text-primary"><i class="fa-solid fa-paperclip me-1"></i>Attach Bill/Memo:</label>
                            <input type="file" name="attachment" id="attachment" class="form-control form-control-sm" style="max-width: 220px;" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>
                </div>

                <!-- RIGHT: SIGNATORY & APPROVAL BLOCK -->
                <div class="col-12 col-lg-4 d-flex flex-column justify-content-between bg-light bg-opacity-25">
                    <div>
                        <div class="v-sig-row bg-white">
                            <div class="small fst-italic mb-3">Received amount for purpose indicated above</div>
                            <div class="border-top border-dark pt-1 text-center v-label">PRINTED NAME AND SIGNATURE</div>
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
</div>
@endsection

@push('scripts')
<script>
let cashRowIdx = 1;
const coaOptionsHtml = `@foreach ($expenseAndAssetAccounts as $acc)<option value="{{ $acc->id }}" data-code="{{ $acc->account_code }}">{{ $acc->account_code }} - {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})</option>@endforeach`;
const cashTemplates = @json($templates->keyBy('id'));
const budgetCache = {};

function toggleCashFields() {
    const type = document.getElementById('cash_type').value;
    const bankCol = document.getElementById('bankAccountCol');
    const chequeMeta = document.getElementById('chequeMetaRows');
    const bankSelect = document.getElementById('bank_account_id');

    if (type.startsWith('bank_')) {
        bankCol.style.display = 'block';
        chequeMeta.style.display = 'block';
        bankSelect.setAttribute('required', 'required');
    } else {
        bankCol.style.display = 'none';
        chequeMeta.style.display = 'none';
        bankSelect.removeAttribute('required');
        bankSelect.value = '';
    }
    updatePreview();
}

function updateCvPreview() {
    const dateVal = document.getElementById('date').value;
    if (dateVal) {
        const ym = dateVal.slice(0, 7).replace('-', '');
        document.getElementById('cvNumberPreview').value = 'CV-' + ym + '-AUTO';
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
    checkRowBudget(row);
}

function addCashEntryRow() {
    const tbody = document.getElementById('cashEntriesBody');
    const tr = document.createElement('tr');
    tr.className = 'cash-entry-row';
    tr.innerHTML = `
        <td><input type="text" name="entries[${cashRowIdx}][gla_code]" class="v-code-input gla-input" placeholder="GLA"></td>
        <td><input type="text" name="entries[${cashRowIdx}][sa1_code]" class="v-code-input sa1-input" placeholder="SA"></td>
        <td><input type="text" name="entries[${cashRowIdx}][sa2_code]" class="v-code-input sa2-input" placeholder="SA"></td>
        <td><input type="text" name="entries[${cashRowIdx}][ledger_folio]" class="v-code-input" placeholder="LF"></td>
        <td>
            <select name="entries[${cashRowIdx}][chart_of_account_id]" class="form-select form-select-sm coa-select" required onchange="onCoaChange(this)">
                <option value="">-- Select Account Head --</option>
                ${coaOptionsHtml}
            </select>
            <div class="budget-badge mt-1" style="font-size: 0.72rem;"></div>
        </td>
        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-end line-amt-debit" placeholder="0.00" oninput="onCashLineAmount(this)"></td>
        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm text-end line-amt-credit" placeholder="0.00" oninput="onCashLineAmount(this)"></td>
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
    const type = document.getElementById('cash_type').value;
    const isPayment = type.endsWith('_payment');
    const val = parseFloat(inputEl.value) || 0;
    row.querySelector('.line-amount-hidden').value = val.toFixed(2);

    if (isPayment) {
        row.querySelector('.line-amt-credit').value = '';
    } else {
        row.querySelector('.line-amt-debit').value = '';
    }
    updatePreview();
}

function updatePreview() {
    const type = document.getElementById('cash_type').value;
    const isPayment = type.endsWith('_payment');
    let total = 0;

    document.querySelectorAll('.cash-entry-row').forEach((row) => {
        const drInput = row.querySelector('.line-amt-debit');
        const crInput = row.querySelector('.line-amt-credit');
        const hiddenInput = row.querySelector('.line-amount-hidden');

        if (isPayment) {
            drInput.readOnly = false;
            crInput.readOnly = true;
            crInput.classList.add('bg-light');
            drInput.classList.remove('bg-light');
            if (parseFloat(crInput.value) > 0 && !parseFloat(drInput.value)) {
                drInput.value = crInput.value;
            }
            crInput.value = '';
            const amt = parseFloat(drInput.value) || 0;
            hiddenInput.value = amt.toFixed(2);
            total += amt;
        } else {
            crInput.readOnly = false;
            drInput.readOnly = true;
            drInput.classList.add('bg-light');
            crInput.classList.remove('bg-light');
            if (parseFloat(drInput.value) > 0 && !parseFloat(crInput.value)) {
                crInput.value = drInput.value;
            }
            drInput.value = '';
            const amt = parseFloat(crInput.value) || 0;
            hiddenInput.value = amt.toFixed(2);
            total += amt;
        }
    });

    // Update offsetting Cash/Bank row
    if (type.startsWith('cash_')) {
        document.getElementById('offsetGla').textContent = '101010';
        document.getElementById('offsetSa1').textContent = '-';
        document.getElementById('offsetSa2').textContent = '-';
        document.getElementById('offsetAccountName').textContent = 'Cash in Hand (Auto-Balanced)';
    } else {
        const bankSel = document.getElementById('bank_account_id');
        const opt = bankSel.options[bankSel.selectedIndex];
        const code = opt && opt.value ? (opt.getAttribute('data-code') || '101020') : '101020';
        const name = opt && opt.value ? opt.getAttribute('data-name') : 'Selected Bank Account';
        const parts = code.split(/[.\-\/]/);
        document.getElementById('offsetGla').textContent = parts[0] || code;
        document.getElementById('offsetSa1').textContent = parts[1] || '-';
        document.getElementById('offsetSa2').textContent = parts[2] || '-';
        document.getElementById('offsetAccountName').textContent = name + ' (Auto-Balanced)';
    }

    if (isPayment) {
        document.getElementById('offsetDebit').textContent = '0.00';
        document.getElementById('offsetCredit').textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    } else {
        document.getElementById('offsetDebit').textContent = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('offsetCredit').textContent = '0.00';
    }

    const formatted = total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('totalDebitCell').textContent = formatted;
    document.getElementById('totalCreditCell').textContent = formatted;
    document.getElementById('tkDisplay').value = formatted;
    document.getElementById('inPaymentAmountDisplay').textContent = '৳ ' + formatted;
    document.getElementById('totalAmountHidden').value = total.toFixed(2);
    document.getElementById('amount_in_words').value = total > 0 ? numberToWordsTaka(total) : '';
    recheckAllBudgets();
}

async function checkRowBudget(row) {
    const ccId = document.getElementById('cost_center_id').value;
    const coaId = row.querySelector('.coa-select')?.value;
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
        const coaId = row.querySelector('.coa-select')?.value;
        if (!coaId) return;
        entries.push({
            chart_of_account_id: coaId,
            gla_code: row.querySelector('.gla-input')?.value || '',
            sa1_code: row.querySelector('.sa1-input')?.value || '',
            sa2_code: row.querySelector('.sa2-input')?.value || '',
            ledger_folio: row.querySelector('input[name$="[ledger_folio]"]')?.value || '',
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
        payee_payer_name: document.getElementById('payee_payer_name').value || null,
        payee_address: document.getElementById('payee_address').value || null,
        narration: document.getElementById('narration').value || null,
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
    document.getElementById('payee_payer_name').value = tpl.payee_payer_name || '';
    document.getElementById('payee_address').value = tpl.payee_address || '';
    document.getElementById('narration').value = tpl.narration || '';

    const tbody = document.getElementById('cashEntriesBody');
    tbody.innerHTML = '';
    cashRowIdx = 0;

    const isPayment = (tpl.cash_type || 'bank_payment').endsWith('_payment');
    (tpl.entries || []).forEach(item => {
        const tr = addCashEntryRow();
        tr.querySelector('.coa-select').value = item.chart_of_account_id || '';
        tr.querySelector('.gla-input').value = item.gla_code || '';
        tr.querySelector('.sa1-input').value = item.sa1_code || '';
        tr.querySelector('.sa2-input').value = item.sa2_code || '';
        const lf = tr.querySelector('input[name$="[ledger_folio]"]');
        if (lf) lf.value = item.ledger_folio || '';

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

document.addEventListener('DOMContentLoaded', function () {
    toggleCashFields();
    updateCvPreview();
});
</script>
@endpush
