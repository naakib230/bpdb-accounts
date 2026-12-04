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
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; font-size: 9.5pt; }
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
                        <div class="fw-bold fs-5" style="letter-spacing: 0.04em;">BANGLADESH POWER DEVELOPMENT BOARD</div>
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
                                @if($voucher->cheque_date) ({{ $voucher->cheque_date->format('j-M-y') }}) @endif
                            </td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>

        @if ($voucher->isCashVoucher())
            <!-- CASH VOUCHER: NAME & ADDRESS -->
            @if ($voucher->payee_payer_name || $voucher->payee_address)
                <div class="p-2 border-bottom border-dark">
                    <span class="v-label">NAME &amp; ADDRESS :</span>
                    <span class="ms-2 fw-bold">{{ $voucher->payee_payer_name ?: '-' }}</span>
                    @if ($voucher->payee_address)
                        <span class="ms-2">— {{ $voucher->payee_address }}</span>
                    @endif
                </div>
            @endif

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

        <!-- FULL-WIDTH ACCOUNTING ENTRY TABLE (1st Screenshot Style) -->
        <table class="v-table">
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
                        <td>
                            {{ $entry->chartOfAccount?->account_code }}-{{ $entry->chartOfAccount?->account_name }}
                            @if ($entry->line_narration)
                                <div style="font-size: 8pt; color: #444;">{{ $entry->line_narration }}</div>
                            @endif
                        </td>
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

        <!-- AMOUNT IN WORDS & HORIZONTAL SIGNATORIES -->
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
        @endphp
        <div class="p-3">
            <div class="mb-5" style="font-size: 10.5pt;">
                <strong>Amount in words:</strong>
                <span class="ms-1">**** {{ $takaToWords($wordsAmount) }}</span>
            </div>

            <div class="row text-center pt-4 mt-4">
                <div class="col-4">
                    <div class="mx-auto border-top border-dark pt-1" style="width: 80%;">
                        <div style="font-size: 10pt;">Prepared By</div>
                        <div class="fw-bold text-uppercase mt-2" style="font-size: 9.5pt;">
                            {{ $voucher->preparedBy?->name ?: '-' }}
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="mx-auto border-top border-dark pt-1" style="width: 80%;">
                        <div style="font-size: 10pt;">Checked By</div>
                        <div class="fw-bold text-uppercase mt-2" style="font-size: 9.5pt;">
                            {{ $voucher->checkedBy?->name ?: '' }}
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="mx-auto border-top border-dark pt-1" style="width: 80%;">
                        <div style="font-size: 10pt;">Approved By</div>
                        <div class="fw-bold text-uppercase mt-2" style="font-size: 9.5pt;">
                            {{ $voucher->approvedBy?->name ?: '' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
