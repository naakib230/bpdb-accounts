<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherPostingService
{
    /**
     * Split an account code (e.g. "611.41.01" or "101010") into GLA, SA1, SA2 defaults.
     */
    protected function resolveCodeParts(int $coaId, array $overrides = []): array
    {
        $coa = ChartOfAccount::find($coaId);
        $parts = $coa ? preg_split('/[.\-\/]/', $coa->account_code) : [];

        return [
            'gla_code'     => $overrides['gla_code'] ?? ($parts[0] ?? $coa?->account_code),
            'sa1_code'     => $overrides['sa1_code'] ?? ($parts[1] ?? null),
            'sa2_code'     => $overrides['sa2_code'] ?? ($parts[2] ?? null),
            'ledger_folio' => $overrides['ledger_folio'] ?? null,
        ];
    }

    /**
     * Create and post or save as draft a Cash Voucher.
     *
     * @param array $data
     * @param int $userId
     * @return Voucher
     * @throws ValidationException
     */
    public function createCashVoucher(array $data, int $userId): Voucher
    {
        $currentFy = FiscalYear::current();
        if (! $currentFy) {
            throw ValidationException::withMessages(['date' => 'কোনো সক্রিয় অর্থবছর পাওয়া যায়নি।']);
        }

        // If entries contain explicit debit_amount / credit_amount (new double-entry Cash Voucher UI),
        // validate balance and save all entries directly without requiring a separate top bank_account_id.
        $hasDoubleEntry = ! empty($data['entries']) && collect($data['entries'])->contains(function ($e) {
            return (float) ($e['debit_amount'] ?? 0) > 0 || (float) ($e['credit_amount'] ?? 0) > 0;
        });

        if ($hasDoubleEntry) {
            $validation   = $this->validateBalance($data['entries'], (int) $data['cost_center_id']);
            $totalDebit   = $validation['totalDebit'];
            $totalCredit  = $validation['totalCredit'];
            $cleanEntries = $validation['cleanEntries'];

            return DB::transaction(function () use ($data, $currentFy, $totalDebit, $totalCredit, $cleanEntries, $userId) {
                $prefix = 'CV-' . date('Ym', strtotime($data['date'])) . '-';
                $lastCount = Voucher::where('voucher_number', 'like', $prefix . '%')->count() + 1;
                $voucherNumber = $prefix . str_pad((string)$lastCount, 4, '0', STR_PAD_LEFT);

                $status = ($data['submit_action'] ?? '') === 'submit_for_approval' ? 'submitted' : 'draft';

                $voucher = Voucher::create([
                    'voucher_number'   => $voucherNumber,
                    'voucher_type'     => 'cash_voucher',
                    'cash_type'        => $data['cash_type'] ?? 'bank_payment',
                    'date'             => $data['date'],
                    'fiscal_year_id'   => $currentFy->id,
                    'cost_center_id'   => $data['cost_center_id'],
                    'bank_account_id'  => $data['bank_account_id'] ?? null,
                    'cheque_number'    => $data['cheque_number'] ?? null,
                    'cheque_date'      => $data['cheque_date'] ?? null,
                    'payee_payer_name' => $data['payee_payer_name'] ?? null,
                    'payee_address'    => $data['payee_address'] ?? null,
                    'total_debit'      => $totalDebit,
                    'total_credit'     => $totalCredit,
                    'amount_in_words'  => $data['amount_in_words'] ?? null,
                    'status'           => $status,
                    'narration'        => $data['narration'] ?? '',
                    'attachment_path'  => $data['attachment_path'] ?? null,
                    'prepared_by_id'   => $userId,
                ]);

                foreach ($cleanEntries as $e) {
                    $voucher->entries()->create($e);
                }

                AuditLog::log('CREATE_CASH_VOUCHER', "ক্যাশ ভাউচার {$voucherNumber} তৈরি করা হয়েছে। স্ট্যাটাস: {$status}");

                return $voucher;
            });
        }

        // Legacy single-contra Cash/Bank Voucher flow
        $cashHead = null;
        if (str_starts_with($data['cash_type'], 'cash_')) {
            $cashHead = ChartOfAccount::where('account_code', '101010')->first();
        } else {
            $bankAcc = BankAccount::with('chartOfAccount')->find($data['bank_account_id'] ?? null);
            $cashHead = $bankAcc?->chartOfAccount;
        }

        if (! $cashHead) {
            throw ValidationException::withMessages([
                'bank_account_id' => 'সংশ্লিষ্ট ব্যাংক বা ক্যাশ অ্যাকাউন্ট হেড পাওয়া যায়নি।',
            ]);
        }

        return DB::transaction(function () use ($data, $currentFy, $cashHead, $userId) {
            $prefix = 'CV-' . date('Ym', strtotime($data['date'])) . '-';
            $lastCount = Voucher::where('voucher_number', 'like', $prefix . '%')->count() + 1;
            $voucherNumber = $prefix . str_pad((string)$lastCount, 4, '0', STR_PAD_LEFT);

            $status = ($data['submit_action'] ?? '') === 'submit_for_approval' ? 'submitted' : 'draft';
            $isPayment = in_array($data['cash_type'], ['cash_payment', 'bank_payment'], true);

            // Support multi-line contra entries if provided, otherwise single contra_account_id + amount
            $contraLines = [];
            if (! empty($data['entries']) && is_array($data['entries'])) {
                foreach ($data['entries'] as $entry) {
                    $lineAmt = (float) ($entry['amount'] ?? 0);
                    if ($lineAmt <= 0 || empty($entry['chart_of_account_id'])) {
                        continue;
                    }
                    $contraLines[] = [
                        'chart_of_account_id' => (int) $entry['chart_of_account_id'],
                        'amount'              => $lineAmt,
                        'other_office_name'   => $entry['other_office_name'] ?? null,
                        'line_narration'      => $entry['line_narration'] ?? $data['narration'],
                        'codes'               => $this->resolveCodeParts((int) $entry['chart_of_account_id'], $entry),
                    ];
                }
            }

            if (empty($contraLines) && ! empty($data['contra_account_id'])) {
                $contraLines[] = [
                    'chart_of_account_id' => (int) $data['contra_account_id'],
                    'amount'              => (float) $data['amount'],
                    'line_narration'      => $data['narration'],
                    'codes'               => $this->resolveCodeParts((int) $data['contra_account_id'], $data),
                ];
            }

            if (empty($contraLines)) {
                throw ValidationException::withMessages([
                    'contra_account_id' => 'কমপক্ষে একটি বৈধ হিসাব খাত ও টাকার পরিমাণ প্রদান করুন।',
                ]);
            }

            $totalAmount = array_sum(array_column($contraLines, 'amount'));

            $voucher = Voucher::create([
                'voucher_number'   => $voucherNumber,
                'voucher_type'     => 'cash_voucher',
                'cash_type'        => $data['cash_type'],
                'date'             => $data['date'],
                'fiscal_year_id'   => $currentFy->id,
                'cost_center_id'   => $data['cost_center_id'],
                'bank_account_id'  => $data['bank_account_id'] ?? null,
                'cheque_number'    => $data['cheque_number'] ?? null,
                'cheque_date'      => $data['cheque_date'] ?? null,
                'payee_payer_name' => $data['payee_payer_name'] ?? null,
                'payee_address'    => $data['payee_address'] ?? null,
                'total_debit'      => $totalAmount,
                'total_credit'     => $totalAmount,
                'amount_in_words'  => $data['amount_in_words'] ?? null,
                'status'           => $status,
                'narration'        => $data['narration'] ?? '',
                'attachment_path'  => $data['attachment_path'] ?? null,
                'prepared_by_id'   => $userId,
            ]);

            $cashCodes = $this->resolveCodeParts($cashHead->id);

            if ($isPayment) {
                // Debit: Contra Accounts (Expense / Payable / Asset)
                foreach ($contraLines as $line) {
                    $voucher->entries()->create([
                        'chart_of_account_id' => $line['chart_of_account_id'],
                        'gla_code'            => $line['codes']['gla_code'],
                        'sa1_code'            => $line['codes']['sa1_code'],
                        'sa2_code'            => $line['codes']['sa2_code'],
                        'ledger_folio'        => $line['codes']['ledger_folio'],
                        'cost_center_id'      => $data['cost_center_id'],
                        'other_office_name'   => $line['other_office_name'] ?? null,
                        'debit_amount'        => $line['amount'],
                        'credit_amount'       => 0.00,
                        'line_narration'      => $line['line_narration'],
                    ]);
                }
                // Credit: Cash or Bank
                $voucher->entries()->create([
                    'chart_of_account_id' => $cashHead->id,
                    'gla_code'            => $cashCodes['gla_code'],
                    'sa1_code'            => $cashCodes['sa1_code'],
                    'sa2_code'            => $cashCodes['sa2_code'],
                    'cost_center_id'      => $data['cost_center_id'],
                    'debit_amount'        => 0.00,
                    'credit_amount'       => $totalAmount,
                    'line_narration'      => 'ক্যাশ / ব্যাংক প্রদান',
                ]);
            } else {
                // Receipt: Debit Cash or Bank
                $voucher->entries()->create([
                    'chart_of_account_id' => $cashHead->id,
                    'gla_code'            => $cashCodes['gla_code'],
                    'sa1_code'            => $cashCodes['sa1_code'],
                    'sa2_code'            => $cashCodes['sa2_code'],
                    'cost_center_id'      => $data['cost_center_id'],
                    'debit_amount'        => $totalAmount,
                    'credit_amount'       => 0.00,
                    'line_narration'      => 'ক্যাশ / ব্যাংক প্রাপ্তি',
                ]);
                // Credit: Contra Accounts (Revenue / Receivable)
                foreach ($contraLines as $line) {
                    $voucher->entries()->create([
                        'chart_of_account_id' => $line['chart_of_account_id'],
                        'gla_code'            => $line['codes']['gla_code'],
                        'sa1_code'            => $line['codes']['sa1_code'],
                        'sa2_code'            => $line['codes']['sa2_code'],
                        'ledger_folio'        => $line['codes']['ledger_folio'],
                        'cost_center_id'      => $data['cost_center_id'],
                        'other_office_name'   => $line['other_office_name'] ?? null,
                        'debit_amount'        => 0.00,
                        'credit_amount'       => $line['amount'],
                        'line_narration'      => $line['line_narration'],
                    ]);
                }
            }

            AuditLog::log('CREATE_CASH_VOUCHER', "ক্যাশ ভাউচার {$voucherNumber} তৈরি করা হয়েছে। স্ট্যাটাস: {$status}");

            return $voucher;
        });
    }

    /**
     * Create and post or save as draft a Journal Voucher.
     *
     * @param array $data
     * @param int $userId
     * @return Voucher
     * @throws ValidationException
     */
    public function createJournalVoucher(array $data, int $userId): Voucher
    {
        $currentFy = FiscalYear::current();
        if (! $currentFy) {
            throw ValidationException::withMessages(['date' => 'কোনো সক্রিয় অর্থবছর পাওয়া যায়নি।']);
        }

        // Validate debit & credit balance
        $validation = $this->validateBalance($data['entries'], (int) $data['cost_center_id']);
        $totalDebit   = $validation['totalDebit'];
        $totalCredit  = $validation['totalCredit'];
        $cleanEntries = $validation['cleanEntries'];

        return DB::transaction(function () use ($data, $currentFy, $totalDebit, $totalCredit, $cleanEntries, $userId) {
            $prefix = 'JV-' . date('Ym', strtotime($data['date'])) . '-';
            $lastCount = Voucher::where('voucher_number', 'like', $prefix . '%')->count() + 1;
            $voucherNumber = $prefix . str_pad((string)$lastCount, 4, '0', STR_PAD_LEFT);

            $status = ($data['submit_action'] ?? '') === 'submit_for_approval' ? 'submitted' : 'draft';

            $voucher = Voucher::create([
                'voucher_number'  => $voucherNumber,
                'voucher_type'    => 'journal_voucher',
                'date'            => $data['date'],
                'fiscal_year_id'  => $currentFy->id,
                'cost_center_id'  => $data['cost_center_id'],
                'total_debit'     => $totalDebit,
                'total_credit'    => $totalCredit,
                'status'          => $status,
                'narration'       => $data['narration'] ?? '',
                'attachment_path' => $data['attachment_path'] ?? null,
                'prepared_by_id'  => $userId,
            ]);

            foreach ($cleanEntries as $e) {
                $voucher->entries()->create($e);
            }

            AuditLog::log('CREATE_JOURNAL_VOUCHER', "জার্নাল ভাউচার {$voucherNumber} তৈরি করা হয়েছে। স্ট্যাটাস: {$status}");

            return $voucher;
        });
    }

    /**
     * Validate that entries balance (Debit == Credit) and contain valid positive rows.
     *
     * @param array $entries
     * @param int $costCenterId
     * @return array{totalDebit: float, totalCredit: float, cleanEntries: array}
     * @throws ValidationException
     */
    public function validateBalance(array $entries, int $costCenterId): array
    {
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $cleanEntries = [];

        foreach ($entries as $entry) {
            $debit = (float) ($entry['debit_amount'] ?? 0);
            $credit = (float) ($entry['credit_amount'] ?? 0);

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages([
                    'entries' => 'একটি সারিতে একই সাথে ডেবিট এবং ক্রেডিট উভয় অ্যামাউন্ট থাকতে পারে না।',
                ]);
            }

            if ($debit == 0 && $credit == 0) {
                continue; // skip empty rows
            }

            $totalDebit += $debit;
            $totalCredit += $credit;

            $coaId = ! empty($entry['chart_of_account_id']) ? (int) $entry['chart_of_account_id'] : 0;
            if (! $coaId && ! empty($entry['gla_code'])) {
                $coaId = (int) (ChartOfAccount::whereRaw('LOWER(TRIM(account_code)) = ?', [strtolower(trim($entry['gla_code']))])->value('id') ?? 0);
            }
            if (! $coaId) {
                throw ValidationException::withMessages([
                    'entries' => 'সঠিক G/L A/C No (হিসাব কোড) নির্বাচন করুন।',
                ]);
            }
            $codes = $this->resolveCodeParts($coaId, $entry);

            $cleanEntries[] = [
                'chart_of_account_id' => $coaId,
                'gla_code'            => $codes['gla_code'],
                'sa1_code'            => $codes['sa1_code'],
                'sa2_code'            => $codes['sa2_code'],
                'ledger_folio'        => $codes['ledger_folio'],
                'cost_center_id'      => $costCenterId,
                'other_office_name'   => $entry['other_office_name'] ?? null,
                'debit_amount'        => $debit,
                'credit_amount'       => $credit,
                'line_narration'      => $entry['line_narration'] ?? null,
            ];
        }

        if (count($cleanEntries) < 2) {
            throw ValidationException::withMessages([
                'entries' => 'জার্নাল ভাউচারে কমপক্ষে দুইটি সচল এন্ট্রি (ডেবিট ও ক্রেডিট) থাকতে হবে।',
            ]);
        }

        // Check Debit == Credit (with 0.01 precision)
        if (abs($totalDebit - $totalCredit) > 0.01 || $totalDebit <= 0) {
            throw ValidationException::withMessages([
                'entries' => "ডেবিট (৳ " . number_format($totalDebit, 2) . ") এবং ক্রেডিট (৳ " . number_format($totalCredit, 2) . ") এর যোগফল অবশ্যই সমান হতে হবে।",
            ]);
        }

        return [
            'totalDebit'   => $totalDebit,
            'totalCredit'  => $totalCredit,
            'cleanEntries' => $cleanEntries,
        ];
    }
}
