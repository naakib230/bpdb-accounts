<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $voucher->voucher_number }} - {{ $voucher->isCashVoucher() ? 'CASH VOUCHER' : 'JOURNAL VOUCHER' }} | BPDB</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Times New Roman', Georgia, serif;
            background: #fff;
            color: #000;
            padding: 20px;
            font-size: 10.5pt;
        }
        .voucher-frame {
            border: 2px solid #000;
            max-width: 900px;
            margin: 0 auto;
        }
        .v-label {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .v-table {
            width: 100%;
            border-collapse: collapse;
        }
        .v-table th, .v-table td {
            border: 1px solid #000;
            padding: 4px 6px;
            font-size: 9.5pt;
        }
        .v-table thead th {
            text-align: center;
            font-weight: bold;
            font-size: 8.5pt;
        }
        .sig-cell {
            border-bottom: 1px solid #000;
            padding: 8px 10px;
            min-height: 58px;
        }
        .sig-cell:last-child {
            border-bottom: none;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .voucher-frame { max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="no-print mb-3 text-end" style="max-width: 900px; margin: 0 auto;">
        <button onclick="window.print()" class="btn btn-dark btn-sm rounded-pill px-3">
            Print Voucher
        </button>
        <button onclick="window.close()" class="btn btn-secondary btn-sm rounded-pill px-3 ms-2">
            Close
        </button>
    </div>

    <div class="voucher-frame">
        <!-- HEADER -->
        <div class="row g-0 border-bottom border-dark border-2">
            <div class="col-7 p-2 border-end border-dark d-flex flex-column justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('images/bpdb-logo.png') }}" alt="BPDB" style="width: 38px; height: 38px; object-fit: contain;">
                    <div>
                        <div class="fw-bold fs-5" style="letter-spacing: 0.04em;">POWER DEVELOPMENT BOARD</div>
                    </div>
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
                <table class="w-100" style="font-size: 9.5pt;">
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
            <!-- CASH VOUCHER: NAME & ADDRESS + AMOUNT IN WORDS -->
            <div class="p-2 border-bottom border-dark">
                <div class="mb-1 border-bottom border-dark pb-1">
                    <span class="v-label">NAME &amp; ADDRESS :</span>
                    <span class="ms-2 fw-bold">{{ $voucher->payee_payer_name ?: '-' }}</span>
                    @if ($voucher->payee_address)
                        <span class="ms-2">— {{ $voucher->payee_address }}</span>
                    @endif
                </div>
                <div class="row g-0 align-items-center">
                    <div class="col-9">
                        <span class="v-label">AMOUNT (IN WORDS) :</span>
                        <span class="ms-2 fst-italic fw-bold">{{ $voucher->amount_in_words ?: ('Taka ' . number_format($voucher->total_debit, 2) . ' Only') }}</span>
                    </div>
                    <div class="col-3 text-end border-start border-dark ps-2">
                        <span class="v-label">TK.</span>
                        <span class="fw-bold fs-6 ms-1">{{ number_format($voucher->total_debit, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- IN PAYMENT OF | AMOUNT -->
            <div class="row g-0 border-bottom border-dark border-2">
                <div class="col-9 p-2 border-end border-dark">
                    <div class="v-label text-center border-bottom border-dark pb-1 mb-1">IN PAYMENT OF</div>
                    <div style="min-height: 45px;">{{ $voucher->narration }}</div>
                </div>
                <div class="col-3 p-2">
                    <div class="v-label text-center border-bottom border-dark pb-1 mb-1">AMOUNT</div>
                    <div class="text-end fw-bold fs-6 mt-2">{{ number_format($voucher->total_debit, 2) }}</div>
                </div>
            </div>
        @else
            <!-- JOURNAL VOUCHER: EXPLANATION -->
            <div class="p-2 border-bottom border-dark border-2">
                <div class="v-label text-center border-bottom border-dark pb-1 mb-1">EXPLANATION</div>
                <div style="min-height: 45px;">{{ $voucher->narration }}</div>
            </div>
        @endif

        <!-- BOTTOM SPLIT: ACCOUNTING ENTRY + SIGNATORY BLOCK -->
        <div class="row g-0">
            <div class="col-8 border-end border-dark d-flex flex-column justify-content-between">
                <div>
                    <div class="text-center v-label py-1 border-bottom border-dark">ACCOUNTING ENTRY</div>
                    <table class="v-table">
                        <thead>
                            <tr>
                                <th colspan="3" style="width: 24%;">CODE NO.</th>
                                <th rowspan="2" style="width: 8%;">LF</th>
                                <th rowspan="2" style="width: 36%;">ACCOUNT HEAD</th>
                                <th colspan="2" style="width: 32%;">AMOUNT</th>
                            </tr>
                            <tr>
                                <th style="width: 8%;">GLA</th>
                                <th style="width: 8%;">SA</th>
                                <th style="width: 8%;">SA</th>
                                <th style="width: 16%;">DEBIT</th>
                                <th style="width: 16%;">CREDIT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($voucher->entries as $entry)
                                <tr>
                                    <td class="text-center font-monospace">{{ $entry->gla_code ?: $entry->chartOfAccount?->account_code }}</td>
                                    <td class="text-center font-monospace">{{ $entry->sa1_code ?: '' }}</td>
                                    <td class="text-center font-monospace">{{ $entry->sa2_code ?: '' }}</td>
                                    <td class="text-center">{{ $entry->ledger_folio ?: '' }}</td>
                                    <td>
                                        <strong>{{ $entry->chartOfAccount?->account_name }}</strong>
                                        @if ($entry->line_narration)
                                            <div style="font-size: 8.5pt; color: #333;">{{ $entry->line_narration }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end font-monospace">{{ $entry->debit_amount > 0 ? number_format($entry->debit_amount, 2) : '' }}</td>
                                    <td class="text-end font-monospace">{{ $entry->credit_amount > 0 ? number_format($entry->credit_amount, 2) : '' }}</td>
                                </tr>
                            @endforeach

                            @for ($blank = $voucher->entries->count(); $blank < 10; $blank++)
                                <tr>
                                    <td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td>
                                </tr>
                            @endfor
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="5" class="text-end">TOTAL :</td>
                                <td class="text-end font-monospace">{{ number_format($voucher->total_debit, 2) }}</td>
                                <td class="text-end font-monospace">{{ number_format($voucher->total_credit, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="text-center v-label py-1 border-top border-dark">CONTINUE AT THE BACK IF NECESSARY</div>
            </div>

            <!-- RIGHT SIGNATORIES -->
            <div class="col-4 d-flex flex-column justify-content-between">
                <div>
                    @if ($voucher->isCashVoucher())
                        <div class="sig-cell">
                            <div style="font-size: 8.5pt; margin-bottom: 24px;">Received amount for purpose indicated above</div>
                            <div class="border-top border-dark text-center v-label pt-1">PRINTED NAME AND SIGNATURE</div>
                        </div>
                    @else
                        <div class="sig-cell text-center" style="min-height: 90px; background: #f8f9fa;">
                            <div class="v-label mb-1">REFERENCE / AUDIT STAMP</div>
                            <div style="font-size: 8pt; color: #555;">
                                FY: {{ $voucher->fiscalYear?->name }}<br>
                                Status: {{ strtoupper($voucher->status) }}
                            </div>
                        </div>
                    @endif

                    <div class="sig-cell">
                        <div class="v-label">PREPARED BY</div>
                        <div class="mt-2 small fw-bold">{{ $voucher->preparedBy?->name ?: '-' }}</div>
                    </div>
                    <div class="sig-cell">
                        <div class="v-label">CHECKED BY</div>
                        <div class="mt-2 small fw-bold">{{ $voucher->checkedBy?->name ?: '' }}</div>
                    </div>
                    <div class="sig-cell">
                        <div class="v-label">APPROVED BY</div>
                        <div class="mt-2 small fw-bold">{{ $voucher->approvedBy?->name ?: '' }}</div>
                    </div>
                    <div class="sig-cell">
                        <div class="v-label">POSTED TO GENERAL LEDGER BY</div>
                        <div class="mt-2 small fw-bold">{{ $voucher->postedGlBy?->name ?: '' }}</div>
                    </div>
                    <div class="sig-cell">
                        <div class="v-label">POSTED TO SUBSIDIARY LEDGER BY</div>
                        <div class="mt-2 small fw-bold">{{ $voucher->postedSlBy?->name ?: '' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
