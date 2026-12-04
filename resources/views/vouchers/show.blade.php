@extends('layouts.app')

@section('title', $voucher->voucher_number . ' | বিউবো অ্যাকাউন্টস')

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
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] {
        -moz-appearance: textfield;
    }
</style>
@endpush

@section('content')
@php
    $isEditable = ! $voucher->isPosted();
    $canApprove = auth()->user()->isSystemAdmin() || auth()->user()->isDirectorAccounts() || auth()->user()->hasRole('accounts_officer');
@endphp

<div class="container-fluid px-0">
    <!-- Top Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <a href="{{ route('vouchers.index') }}" class="text-decoration-none text-secondary small">
                <i class="fa-solid fa-arrow-left me-1"></i>ভাউচার তালিকায় ফিরে যান (Back to Vouchers)
            </a>
            <h5 class="fw-bold text-dark mt-1 mb-0">
                {{ $voucher->voucher_number }}
                <span class="badge {{ $voucher->status === 'posted' ? 'bg-success' : ($voucher->status === 'submitted' ? 'bg-warning text-dark' : ($voucher->status === 'rejected' ? 'bg-danger' : 'bg-secondary')) }} fs-6 ms-2">
                    {{ $voucher->bangla_status }}
                </span>
            </h5>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if ($isEditable)
                <button type="button" id="toggleEditBtn" class="btn btn-outline-primary btn-sm rounded-pill px-3 shadow-sm" onclick="toggleEditMode()">
                    <i class="fa-solid fa-pen-to-square me-1"></i>সংশোধন করুন (Modify)
                </button>
            @endif
            <a href="{{ route('vouchers.print', $voucher) }}" target="_blank" class="btn btn-dark btn-sm rounded-pill px-3 shadow-sm">
                <i class="fa-solid fa-print me-1"></i>Print / PDF
            </a>

            @if ($voucher->status === 'draft')
                <form method="POST" action="{{ route('vouchers.submit', $voucher) }}" class="d-inline" onsubmit="return confirm('ভাউচারটি অনুমোদনের জন্য পেশ করতে চান?')">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm">
                        <i class="fa-solid fa-paper-plane me-1"></i>অনুমোদনের জন্য পেশ করুন
                    </button>
                </form>

                <form method="POST" action="{{ route('vouchers.destroy', $voucher) }}" class="d-inline" onsubmit="return confirm('খসড়া ভাউচারটি মুছে ফেলতে চান?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-trash-can me-1"></i>মুছে ফেলুন
                    </button>
                </form>
            @endif

            @if ($voucher->status === 'submitted' && $canApprove)
                <form method="POST" action="{{ route('vouchers.approve', $voucher) }}" class="d-inline" onsubmit="return confirm('আপনি কি নিশ্চিত যে ভাউচারটি অনুমোদন ও পোস্ট করবেন?')">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm">
                        <i class="fa-solid fa-check me-1"></i>অনুমোদন ও পোস্টিং
                    </button>
                </form>

                <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                    <i class="fa-solid fa-xmark me-1"></i>প্রত্যাখ্যান
                </button>
            @endif
        </div>
    </div>

    @if ($voucher->rejection_reason)
        <div class="alert alert-danger rounded-3 shadow-sm mb-3 py-2">
            <strong>প্রত্যাখ্যানের কারণ:</strong> {{ $voucher->rejection_reason }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 shadow-sm mb-3">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- CLEAN VIEW SHEET (Matches Official Print Layout) -->
    <div id="cleanViewSheet" class="bpdb-voucher-sheet mb-4" style="font-family: 'Times New Roman', Georgia, serif;">
        <div class="row g-0 border-bottom border-dark border-2">
            <div class="col-7 p-2 border-end border-dark d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('images/bpdb-logo.png') }}" alt="BPDB" style="width: 38px; height: 38px; object-fit: contain;">
                    <div class="fw-bold fs-5" style="letter-spacing: 0.04em;">BANGLADESH POWER DEVELOPMENT BOARD</div>
                </div>
                <div class="mt-2 pt-1 border-top border-dark">
                    <span class="v-label">OFFICE :</span>
                    <span class="fw-bold ms-1">{{ $voucher->costCenter?->code }} - {{ $voucher->costCenter?->name }}</span>
                </div>
            </div>
            <div class="col-5 p-2">
                <div class="text-center fw-bold fs-5 border-bottom border-dark pb-1 mb-1" style="letter-spacing: 0.08em;">
                    {{ $voucher->isCashVoucher() ? 'CASH VOUCHER' : 'JOURNAL VOUCHER' }}
                </div>
                <table class="w-100" style="font-size: 0.9rem;">
                    <tr>
                        <td class="v-label" style="width: 40%;">DATE :</td>
                        <td class="fw-bold border-bottom border-dark">{{ $voucher->date->format('d-M-Y') }}</td>
                    </tr>
                    <tr>
                        <td class="v-label">{{ $voucher->isCashVoucher() ? 'CV. NO :' : 'JA NO :' }}</td>
                        <td class="fw-bold border-bottom border-dark">{{ $voucher->voucher_number }}</td>
                    </tr>
                    @if ($voucher->isCashVoucher())
                        <tr>
                            <td class="v-label">CHEQUE NO. :</td>
                            <td class="fw-bold border-bottom border-dark">
                                {{ $voucher->cheque_number ?: 'N/A' }}
                                @if($voucher->cheque_date) ({{ $voucher->cheque_date->format('d/m/y') }}) @endif
                            </td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>

        @if ($voucher->isCashVoucher())
            <div class="row g-0 border-bottom border-dark border-2">
                <div class="col-9 p-2 border-end border-dark">
                    <div class="v-label text-center border-bottom border-dark pb-1 mb-1">IN PAYMENT OF</div>
                    <div style="min-height: 36px;">{{ $voucher->narration }}</div>
                </div>
                <div class="col-3 p-2">
                    <div class="v-label text-center border-bottom border-dark pb-1 mb-1">AMOUNT</div>
                    <div class="text-end fw-bold fs-6 mt-1">{{ number_format($voucher->total_debit, 2) }}</div>
                </div>
            </div>
        @else
            <div class="p-2 border-bottom border-dark border-2">
                <div class="v-label text-center border-bottom border-dark pb-1 mb-1">EXPLANATION</div>
                <div style="min-height: 36px;">{{ $voucher->narration }}</div>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-sm v-table mb-0">
                <thead style="background-color: #d9d9d9;">
                    <tr>
                        <th style="width: 13%;">G/L A/C No</th>
                        <th style="width: 37%;">G/L A/C Name</th>
                        <th style="width: 15%;">Debit Amount</th>
                        <th style="width: 15%;">Credit Amount</th>
                        <th style="width: 20%;">Particulars</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($voucher->entries as $entry)
                        <tr>
                            <td class="font-monospace">{{ $entry->gla_code ?: $entry->chartOfAccount?->account_code }}</td>
                            <td>{{ $entry->chartOfAccount?->account_code }}-{{ $entry->chartOfAccount?->account_name }}</td>
                            <td class="text-end font-monospace">{{ number_format($entry->debit_amount, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($entry->credit_amount, 2) }}</td>
                            <td>{{ $entry->other_office_name ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="2" class="text-end">Total</td>
                        <td class="text-end font-monospace">{{ number_format($voucher->total_debit, 2) }}</td>
                        <td class="text-end font-monospace">{{ number_format($voucher->total_credit, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @php
            $wordsAmount = (float) $voucher->total_debit;
            if ($voucher->isCashVoucher()) {
                $cashBankCr = 0.0;
                foreach ($voucher->entries as $e) {
                    $cNum = (int) ($e->gla_code ?: $e->chartOfAccount?->account_code);
                    if ($cNum >= 130 && $cNum <= 140 && $cNum !== 131 && (float) $e->credit_amount > 0) {
                        $cashBankCr += (float) $e->credit_amount;
                    }
                }
                if ($cashBankCr > 0) {
                    $wordsAmount = $cashBankCr;
                }
            }
            $takaToWords = function (float $amount): string {
                $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
                    'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
                $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
                $below1000 = function (int $n) use ($ones, $tens): string {
                    $s = '';
                    if ($n >= 100) { $s .= $ones[intdiv($n, 100)] . ' Hundred '; $n %= 100; }
                    if ($n >= 20) { $s .= $tens[intdiv($n, 10)] . ($n % 10 ? ' ' . $ones[$n % 10] : ''); }
                    elseif ($n > 0) { $s .= $ones[$n]; }
                    return trim($s);
                };
                $convert = function (int $num) use ($below1000): string {
                    if ($num === 0) return 'Zero';
                    $parts = [];
                    $crore = intdiv($num, 10000000); $num %= 10000000;
                    $lakh = intdiv($num, 100000); $num %= 100000;
                    $thousand = intdiv($num, 1000); $num %= 1000;
                    if ($crore) $parts[] = $below1000($crore) . ' Crore';
                    if ($lakh) $parts[] = $below1000($lakh) . ' Lakh';
                    if ($thousand) $parts[] = $below1000($thousand) . ' Thousand';
                    if ($num) $parts[] = $below1000($num);
                    return trim(implode(' ', $parts));
                };
                $whole = (int) floor($amount);
                $paisa = (int) round(($amount - $whole) * 100);
                $res = $convert($whole) . ' Taka';
                if ($paisa > 0) { $res .= ' and ' . $convert($paisa) . ' Paisa'; }
                return $res . ' Only';
            };
            $formattedWords = $takaToWords($wordsAmount);
        @endphp
        <div class="p-3">
            <div class="mb-5" style="font-size: 0.95rem;">
                <strong>Amount in words:</strong>
                <span class="ms-1">**** {{ $formattedWords }}</span>
            </div>
            <div class="row text-center pt-4 mt-3">
                <div class="col-4">
                    <div class="mx-auto border-top border-dark pt-1" style="width: 80%;">
                        <div class="small">Prepared By</div>
                        <div class="fw-bold text-uppercase mt-1 small">{{ $voucher->preparedBy?->name ?: '-' }}</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="mx-auto border-top border-dark pt-1" style="width: 80%;">
                        <div class="small">Checked By</div>
                        <div class="fw-bold text-uppercase mt-1 small">{{ $voucher->checkedBy?->name ?: '' }}</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="mx-auto border-top border-dark pt-1" style="width: 80%;">
                        <div class="small">Approved By</div>
                        <div class="fw-bold text-uppercase mt-1 small">{{ $voucher->approvedBy?->name ?: '' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('vouchers.update', $voucher) }}" id="voucherEditForm" class="d-none">
        @csrf
        @method('PUT')

        <div class="bpdb-voucher-sheet">
            <!-- 1. HEADER SECTION -->
            <div class="row g-0 border-bottom border-dark border-2">
                <div class="col-12 col-lg-7 p-3 border-end border-dark">
                    <h4 class="fw-bold mb-1" style="letter-spacing: 0.03em;">BANGLADESH POWER DEVELOPMENT BOARD</h4>
                    <div class="text-muted small mb-2">বাংলাদেশ বিদ্যুৎ উন্নয়ন বোর্ড (বিউবো)</div>

                    <div class="row g-2 align-items-center mt-1">
                        <div class="col-auto">
                            <label for="cost_center_id" class="v-label mb-0">OFFICE (Cost Center) <span class="text-danger">*</span> :</label>
                        </div>
                        <div class="col">
                            <select class="form-select v-select" id="cost_center_id" name="cost_center_id" {{ $isEditable ? 'required' : 'disabled' }}>
                                @foreach ($costCenters as $cc)
                                    <option value="{{ $cc->id }}" @selected($voucher->cost_center_id == $cc->id)>
                                        {{ $cc->code }} - {{ $cc->name }} ({{ $cc->name_bn }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5 p-3 bg-light bg-opacity-50">
                    <div class="v-title-box mb-2">{{ $voucher->isCashVoucher() ? 'CASH VOUCHER' : 'JOURNAL VOUCHER' }}</div>
                    <div class="row g-2 align-items-center mb-1">
                        <div class="col-4"><label for="date" class="v-label mb-0">DATE <span class="text-danger">*</span> :</label></div>
                        <div class="col-8">
                            <input type="date" class="form-control v-input" id="date" name="date" value="{{ $voucher->date->format('Y-m-d') }}" {{ $isEditable ? 'required' : 'readonly' }}>
                        </div>
                    </div>
                    <div class="row g-2 align-items-center mb-1">
                        <div class="col-4"><span class="v-label">{{ $voucher->isCashVoucher() ? 'CV. NO :' : 'JA NO :' }}</span></div>
                        <div class="col-8">
                            <input type="text" class="form-control v-input fw-bold text-primary" value="{{ $voucher->voucher_number }}" readonly>
                        </div>
                    </div>
                    @if ($voucher->isCashVoucher())
                        <div class="row g-2 align-items-center">
                            <div class="col-4"><label for="cheque_number" class="v-label mb-0">CHEQUE NO. :</label></div>
                            <div class="col-4">
                                <input type="text" class="form-control v-input" id="cheque_number" name="cheque_number" value="{{ $voucher->cheque_number }}" placeholder="CHQ-..." {{ $isEditable ? '' : 'readonly' }}>
                            </div>
                            <div class="col-4">
                                <input type="date" class="form-control v-input" id="cheque_date" name="cheque_date" value="{{ $voucher->cheque_date?->format('Y-m-d') }}" {{ $isEditable ? '' : 'readonly' }}>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 2. IN PAYMENT OF / EXPLANATION (Dynamic Table) -->
            <div class="p-3 border-bottom border-dark border-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div style="width: 85px;"></div>
                    <div class="text-center fw-semibold" style="font-size: 0.9rem;">
                        {{ $voucher->isCashVoucher() ? 'IN PAYMENT OF (Narration / Particulars)' : 'EXPLANATION (Narration & Adjustment Reference)' }}
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2" onclick="addEditExpRow()">
                        <i class="fa-solid fa-plus me-1"></i>Add Line
                    </button>
                </div>
                <input type="hidden" name="narration" id="editNarrationHidden" value="{{ $voucher->narration }}">
                @php
                    $expLines = array_filter(explode(' | ', (string) $voucher->narration));
                    if (empty($expLines)) $expLines = [''];
                @endphp
                <table class="table table-sm v-table mb-0">
                    <thead>
                        <tr style="background-color: #a6a6a6;">
                            <th colspan="2" class="text-center text-dark fw-bold" style="width: 72%; letter-spacing: 0.18em;">IN PAYMENT OF</th>
                            <th class="text-center fw-bold" style="width: 24%; color: #0000cc; letter-spacing: 0.12em;">AMOUNT (Taka)</th>
                            <th style="width: 4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="editExpBody">
                        @foreach ($expLines as $idx => $line)
                            <tr class="edit-exp-row">
                                <td class="text-center fw-semibold edit-exp-num" style="width: 5%;">{{ $idx + 1 }}</td>
                                <td style="width: 67%;">
                                    <input type="text" class="form-control form-control-sm border-0 bg-transparent edit-exp-line" value="{{ $line }}" oninput="syncEditExplanation()">
                                </td>
                                <td style="width: 24%;">
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm border-0 bg-transparent text-end edit-exp-amt" placeholder="-" oninput="syncEditExplanation()">
                                </td>
                                <td class="text-center" style="width: 4%;">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeEditExpRow(this)" title="Remove">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="2" class="text-center">Total Amount</td>
                            <td class="text-end font-monospace pe-2" id="editExpTotal">-</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- 3. ACCOUNTING ENTRY TABLE -->
            <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom border-dark">
                <span class="v-label mb-0">ACCOUNTING ENTRY</span>
                @if ($isEditable)
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-3" onclick="addEditRow()">
                        <i class="fa-solid fa-plus me-1"></i>Add Line
                    </button>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-sm v-table mb-0">
                    <thead style="background-color: #d9d9d9;">
                        <tr>
                            <th style="width: 12%;">G/L A/C No</th>
                            <th style="width: 36%;">G/L A/C Name <span class="text-danger">*</span></th>
                            <th style="width: 15%;">Debit Amount</th>
                            <th style="width: 15%;">Credit Amount</th>
                            <th style="width: 18%;">Particulars</th>
                            @if ($isEditable) <th style="width: 4%;"></th> @endif
                        </tr>
                    </thead>
                    <tbody id="editEntriesBody">
                        @foreach ($voucher->entries as $idx => $entry)
                            <tr class="edit-entry-row">
                                <td>
                                    <input type="text" list="glCodesList" class="form-control form-control-sm font-monospace fw-bold coa-code-input" value="{{ $entry->gla_code ?: $entry->chartOfAccount?->account_code }}" autocomplete="off" oninput="onCoaCodeInput(this)" onchange="onCoaCodeInput(this)" {{ $isEditable ? 'required' : 'readonly' }}>
                                    <input type="hidden" name="entries[{{ $idx }}][chart_of_account_id]" class="coa-id-input" value="{{ $entry->chart_of_account_id }}">
                                    <input type="hidden" name="entries[{{ $idx }}][gla_code]" class="gla-input" value="{{ $entry->gla_code ?: $entry->chartOfAccount?->account_code }}">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm bg-light gl-name-input fw-semibold" value="{{ $entry->chartOfAccount?->account_code }}-{{ $entry->chartOfAccount?->account_name }}" readonly>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="entries[{{ $idx }}][debit_amount]" class="form-control form-control-sm text-end debit-input" value="{{ $entry->debit_amount > 0 ? $entry->debit_amount : '' }}" placeholder="0.00" oninput="recalcEditTotals(this, 'debit')" {{ $isEditable ? '' : 'readonly' }}>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="entries[{{ $idx }}][credit_amount]" class="form-control form-control-sm text-end credit-input" value="{{ $entry->credit_amount > 0 ? $entry->credit_amount : '' }}" placeholder="0.00" oninput="recalcEditTotals(this, 'credit')" {{ $isEditable ? '' : 'readonly' }}>
                                </td>
                                <td>
                                    <input type="text" name="entries[{{ $idx }}][other_office_name]" class="form-control form-control-sm particulars-input" value="{{ $entry->other_office_name }}" placeholder="Particulars (optional)" {{ $isEditable ? '' : 'readonly' }}>
                                </td>
                                @if ($isEditable)
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeEditRow(this)" title="Remove">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold bg-light">
                            <td colspan="2" class="text-end pe-3">
                                <span id="balanceStatusBadge" class="badge bg-success me-2">Balanced</span>
                                Total
                            </td>
                            <td class="text-end font-monospace" id="totalDebitDisplay">{{ number_format($voucher->total_debit, 2) }}</td>
                            <td class="text-end font-monospace" id="totalCreditDisplay">{{ number_format($voucher->total_credit, 2) }}</td>
                            <td colspan="{{ $isEditable ? 2 : 1 }}"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- 4. AMOUNT IN WORDS & SIGNATORIES -->
            <div class="p-3 border-top border-dark">
                <div class="mb-4 fw-bold" style="font-size: 0.92rem;">
                    Amount in words: <span id="amountWordsLine" class="fw-normal ms-1">**** {{ $formattedWords }}</span>
                </div>

                <div class="row text-center pt-4 mt-3 g-3">
                    <div class="col-4">
                        <div class="mx-auto border-top border-dark pt-1" style="max-width: 220px;">
                            <div class="fw-semibold small">Prepared By</div>
                            <div class="text-uppercase small fw-bold mt-1">{{ $voucher->preparedBy?->name ?: '-' }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="mx-auto border-top border-dark pt-1" style="max-width: 220px;">
                            <div class="fw-semibold small">Checked By</div>
                            <div class="text-uppercase small fw-bold mt-1">{{ $voucher->checkedBy?->name ?: 'Pending' }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="mx-auto border-top border-dark pt-1" style="max-width: 220px;">
                            <div class="fw-semibold small">Approved By</div>
                            <div class="text-uppercase small fw-bold mt-1">{{ $voucher->approvedBy?->name ?: 'Pending' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($isEditable)
            <div class="d-flex justify-content-end mt-3 mb-4">
                <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm fw-semibold">
                    <i class="fa-regular fa-floppy-disk me-2"></i>পরিবর্তন সংরক্ষণ করুন (Save Changes)
                </button>
            </div>
        @endif
    </form>

    <datalist id="glCodesList">
        @foreach ($accounts as $acc)
            <option value="{{ $acc->account_code }}">{{ $acc->account_name }}</option>
        @endforeach
    </datalist>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('vouchers.reject', $voucher) }}" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-danger text-white py-2">
                <h6 class="modal-title fw-bold">ভাউচার প্রত্যাখ্যান করুন</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">প্রত্যাখ্যানের কারণ <span class="text-danger">*</span></label>
                <textarea name="rejection_reason" class="form-control form-control-sm" rows="3" required placeholder="কারণ উল্লেখ করুন..."></textarea>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">বাতিল</button>
                <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">প্রত্যাখ্যান নিশ্চিত করুন</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function addEditExpRow() {
    const tbody = document.getElementById('editExpBody');
    const tr = document.createElement('tr');
    tr.className = 'edit-exp-row';
    tr.innerHTML = `
        <td class="text-center fw-semibold edit-exp-num" style="width: 5%;"></td>
        <td style="width: 67%;"><input type="text" class="form-control form-control-sm border-0 bg-transparent edit-exp-line" oninput="syncEditExplanation()"></td>
        <td style="width: 24%;"><input type="number" step="0.01" min="0" class="form-control form-control-sm border-0 bg-transparent text-end edit-exp-amt" placeholder="-" oninput="syncEditExplanation()"></td>
        <td class="text-center" style="width: 4%;"><button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeEditExpRow(this)" title="Remove"><i class="fa-solid fa-trash-can"></i></button></td>
    `;
    tbody.appendChild(tr);
    renumberEditExp();
}

function removeEditExpRow(btn) {
    const rows = document.querySelectorAll('.edit-exp-row');
    if (rows.length > 1) {
        btn.closest('tr').remove();
        renumberEditExp();
        syncEditExplanation();
    }
}

function renumberEditExp() {
    document.querySelectorAll('.edit-exp-row').forEach((r, i) => {
        r.querySelector('.edit-exp-num').textContent = i + 1;
    });
}

function syncEditExplanation() {
    const lines = [];
    document.querySelectorAll('.edit-exp-line').forEach(el => {
        const v = el.value.trim();
        if (v) lines.push(v);
    });
    document.getElementById('editNarrationHidden').value = lines.join(' | ');
    let total = 0;
    document.querySelectorAll('.edit-exp-amt').forEach(el => total += parseFloat(el.value) || 0);
    document.getElementById('editExpTotal').textContent = total > 0 ? total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '-';
}

function toggleEditMode() {
    const clean = document.getElementById('cleanViewSheet');
    const form  = document.getElementById('voucherEditForm');
    const btn   = document.getElementById('toggleEditBtn');
    if (form.classList.contains('d-none')) {
        clean.classList.add('d-none');
        form.classList.remove('d-none');
        if (btn) btn.innerHTML = '<i class="fa-solid fa-eye me-1"></i>প্রিভিউ দেখুন (View)';
    } else {
        form.classList.add('d-none');
        clean.classList.remove('d-none');
        if (btn) btn.innerHTML = '<i class="fa-solid fa-pen-to-square me-1"></i>সংশোধন করুন (Modify)';
    }
}

let editRowIdx = {{ $voucher->entries->count() }};
const coaByCode = {
    @foreach ($accounts as $acc)
        @json(strtoupper(trim($acc->account_code))): { id: {{ $acc->id }}, code: @json($acc->account_code), name: @json($acc->account_code . '-' . $acc->account_name) },
    @endforeach
};

function onCoaCodeInput(inputEl) {
    const val = inputEl.value.trim();
    const row = inputEl.closest('tr');
    const acc = coaByCode[val.toUpperCase()];
    row.querySelector('.coa-id-input').value = acc ? acc.id : '';
    row.querySelector('.gla-input').value = acc ? acc.code : val;
    const nameInput = row.querySelector('.gl-name-input');
    if (nameInput) nameInput.value = acc ? acc.name : '';
}

function addEditRow() {
    const tbody = document.getElementById('editEntriesBody');
    const tr = document.createElement('tr');
    tr.className = 'edit-entry-row';
    tr.innerHTML = `
        <td>
            <input type="text" list="glCodesList" class="form-control form-control-sm font-monospace fw-bold coa-code-input" placeholder="Type Code..." autocomplete="off" oninput="onCoaCodeInput(this)" onchange="onCoaCodeInput(this)" required>
            <input type="hidden" name="entries[${editRowIdx}][chart_of_account_id]" class="coa-id-input" value="">
            <input type="hidden" name="entries[${editRowIdx}][gla_code]" class="gla-input" value="">
        </td>
        <td><input type="text" class="form-control form-control-sm bg-light gl-name-input fw-semibold" placeholder="Auto-filled G/L A/C Name" readonly></td>
        <td><input type="number" step="0.01" min="0" name="entries[${editRowIdx}][debit_amount]" class="form-control form-control-sm text-end debit-input" placeholder="0.00" oninput="recalcEditTotals(this, 'debit')"></td>
        <td><input type="number" step="0.01" min="0" name="entries[${editRowIdx}][credit_amount]" class="form-control form-control-sm text-end credit-input" placeholder="0.00" oninput="recalcEditTotals(this, 'credit')"></td>
        <td><input type="text" name="entries[${editRowIdx}][other_office_name]" class="form-control form-control-sm particulars-input" placeholder="Particulars (optional)"></td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeEditRow(this)" title="Remove"><i class="fa-solid fa-trash-can"></i></button>
        </td>
    `;
    tbody.appendChild(tr);
    editRowIdx++;
}

function removeEditRow(btn) {
    const rows = document.querySelectorAll('.edit-entry-row');
    if (rows.length > 2) {
        btn.closest('tr').remove();
        recalcEditTotals();
    }
}

function recalcEditTotals(inputEl = null, type = null) {
    if (inputEl && type) {
        const row = inputEl.closest('tr');
        const val = parseFloat(inputEl.value) || 0;
        if (val > 0) {
            if (type === 'debit') row.querySelector('.credit-input').value = '';
            else row.querySelector('.debit-input').value = '';
        }
    }
    let dr = 0, cr = 0;
    document.querySelectorAll('.debit-input').forEach(e => dr += parseFloat(e.value) || 0);
    document.querySelectorAll('.credit-input').forEach(e => cr += parseFloat(e.value) || 0);
    document.getElementById('totalDebitDisplay').textContent = dr.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('totalCreditDisplay').textContent = cr.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const diff = Math.abs(dr - cr);
    const badge = document.getElementById('balanceStatusBadge');
    if (dr > 0 && diff < 0.01) {
        badge.className = 'badge bg-success me-2';
        badge.textContent = 'Balanced';
    } else {
        badge.className = 'badge bg-danger me-2';
        badge.textContent = 'Out of Balance (Diff: ৳ ' + diff.toFixed(2) + ')';
    }
}
</script>
@endpush
