<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVoucherRequest;
use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\Contractor;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use App\Models\VoucherTemplate;
use App\Services\VoucherPostingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(
        protected VoucherPostingService $voucherPostingService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = Voucher::with(['costCenter', 'bankAccount', 'preparedBy', 'approvedBy'])
            ->latest('date')
            ->latest('id');

        if ($request->filled('type')) {
            $query->where('voucher_type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('cost_center_id')) {
            $query->where('cost_center_id', $request->cost_center_id);
        } elseif (! $user->isSystemAdmin() && ! $user->isDirectorAccounts()) {
            $query->whereIn('cost_center_id', $user->costCenters->pluck('id'));
        }

        if ($request->filled('from_date')) {
            $query->where('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->where('date', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'ilike', "%{$search}%")
                  ->orWhere('narration', 'ilike', "%{$search}%")
                  ->orWhere('payee_payer_name', 'ilike', "%{$search}%");
            });
        }

        $vouchers = $query->paginate(20)->withQueryString();

        $costCenters = $user->isSystemAdmin() || $user->isDirectorAccounts()
            ? CostCenter::active()->get()
            : $user->costCenters;

        return view('vouchers.index', compact('vouchers', 'costCenters'));
    }

    public function createCash(): View
    {
        $user = Auth::user();
        $currentFy = FiscalYear::current();
        
        $costCenters = $user->isSystemAdmin() || $user->isDirectorAccounts()
            ? CostCenter::active()->get()
            : $user->costCenters;

        $bankAccounts = $user->isSystemAdmin() || $user->isDirectorAccounts()
            ? BankAccount::active()->with('chartOfAccount')->get()
            : $user->bankAccounts()->with('chartOfAccount')->get();

        $cashAccount = ChartOfAccount::where('account_code', '101010')->first();
        $expenseAndAssetAccounts = ChartOfAccount::active()->orderBy('account_code')->get();

        $periods = $currentFy ? $currentFy->periods()->where('status', 'open')->get() : collect();
        $templates = VoucherTemplate::where('voucher_type', 'cash_voucher')->orderBy('name')->get();
        $employees = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'name_bn', 'erp_no', 'designation']);
        $generalContractors = Contractor::where('type', 'general')->orderBy('name')->get();
        $fuelContractors = Contractor::where('type', 'fuel')->orderBy('name')->get();

        return view('vouchers.create_cash', compact(
            'costCenters',
            'bankAccounts',
            'cashAccount',
            'expenseAndAssetAccounts',
            'currentFy',
            'periods',
            'templates',
            'employees',
            'generalContractors',
            'fuelContractors'
        ));
    }

    public function storeCash(StoreVoucherRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('voucher-attachments', 'public');
        }

        $this->voucherPostingService->createCashVoucher($data, Auth::id());

        return redirect()->route('vouchers.index')
            ->with('success', 'ক্যাশ ভাউচার সফলভাবে সংরক্ষণ করা হয়েছে।');
    }

    public function createJournal(): View
    {
        $user = Auth::user();
        $currentFy = FiscalYear::current();

        $costCenters = $user->isSystemAdmin() || $user->isDirectorAccounts()
            ? CostCenter::active()->get()
            : $user->costCenters;

        $accounts = ChartOfAccount::leaf()->orderBy('account_code')->get();
        $periods = $currentFy ? $currentFy->periods()->where('status', 'open')->get() : collect();
        $templates = VoucherTemplate::where('voucher_type', 'journal_voucher')->orderBy('name')->get();
        $employees = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'name_bn', 'erp_no', 'designation']);
        $generalContractors = Contractor::where('type', 'general')->orderBy('name')->get();
        $fuelContractors = Contractor::where('type', 'fuel')->orderBy('name')->get();

        return view('vouchers.create_journal', compact('costCenters', 'accounts', 'currentFy', 'periods', 'templates', 'employees', 'generalContractors', 'fuelContractors'));
    }

    public function storeJournal(StoreVoucherRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('voucher-attachments', 'public');
        }

        $this->voucherPostingService->createJournalVoucher($data, Auth::id());

        return redirect()->route('vouchers.index')
            ->with('success', 'জার্নাল ভাউচার সফলভাবে সংরক্ষণ করা হয়েছে।');
    }

    public function show(Voucher $voucher): View
    {
        $voucher->load(['entries.chartOfAccount', 'costCenter', 'bankAccount', 'preparedBy', 'checkedBy', 'approvedBy', 'postedGlBy', 'postedSlBy', 'fiscalYear']);

        $costCenters        = CostCenter::active()->get();
        $accounts           = ChartOfAccount::active()->orderBy('account_code')->get();
        $bankAccounts       = BankAccount::active()->with('chartOfAccount')->get();
        $employees          = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'name_bn', 'erp_no', 'designation']);
        $generalContractors = Contractor::where('type', 'general')->orderBy('name')->get();
        $fuelContractors    = Contractor::where('type', 'fuel')->orderBy('name')->get();

        return view('vouchers.show', compact(
            'voucher',
            'costCenters',
            'accounts',
            'bankAccounts',
            'employees',
            'generalContractors',
            'fuelContractors'
        ));
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        if ($voucher->isPosted()) {
            return back()->with('error', 'অনুমোদিত ও পোস্টকৃত ভাউচার পরিবর্তন করা যাবে না।');
        }

        $data = $request->validate([
            'date'                          => ['required', 'date'],
            'cost_center_id'                => ['required', 'exists:cost_centers,id'],
            'cheque_number'                 => ['nullable', 'string', 'max:50'],
            'cheque_date'                   => ['nullable', 'date'],
            'narration'                     => ['nullable', 'string'],
            'entries'                       => ['required', 'array', 'min:2'],
            'entries.*.chart_of_account_id' => ['nullable', 'exists:chart_of_accounts,id'],
            'entries.*.gla_code'            => ['nullable', 'string', 'max:30'],
            'entries.*.debit_amount'        => ['nullable', 'numeric', 'min:0'],
            'entries.*.credit_amount'       => ['nullable', 'numeric', 'min:0'],
            'entries.*.other_office_name'   => ['nullable', 'string', 'max:191'],
        ]);

        $validation   = $this->voucherPostingService->validateBalance($data['entries'], (int) $data['cost_center_id']);
        $totalDebit   = $validation['totalDebit'];
        $totalCredit  = $validation['totalCredit'];
        $cleanEntries = $validation['cleanEntries'];

        DB::transaction(function () use ($voucher, $data, $totalDebit, $totalCredit, $cleanEntries) {
            $voucher->update([
                'date'           => $data['date'],
                'cost_center_id' => $data['cost_center_id'],
                'cheque_number'  => $data['cheque_number'] ?? null,
                'cheque_date'    => $data['cheque_date'] ?? null,
                'narration'      => $data['narration'] ?? '',
                'total_debit'    => $totalDebit,
                'total_credit'   => $totalCredit,
            ]);

            $voucher->entries()->delete();
            foreach ($cleanEntries as $e) {
                $voucher->entries()->create($e);
            }

            AuditLog::log('UPDATE_VOUCHER', "ভাউচার {$voucher->voucher_number} সংশোধন ও সংরক্ষণ করা হয়েছে।");
        });

        return back()->with('success', "ভাউচার {$voucher->voucher_number} সফলভাবে সংশোধন ও সংরক্ষণ করা হয়েছে।");
    }

    public function print(Voucher $voucher): View
    {
        $voucher->load(['entries.chartOfAccount', 'costCenter', 'bankAccount', 'preparedBy', 'checkedBy', 'approvedBy', 'postedGlBy', 'postedSlBy', 'fiscalYear']);
        return view('vouchers.print', compact('voucher'));
    }

    public function submit(Voucher $voucher): RedirectResponse
    {
        if ($voucher->status !== 'draft') {
            return back()->with('info', 'শুধুমাত্র খসড়া (Draft) ভাউচার অনুমোদনের জন্য পেশ করা যায়।');
        }

        $voucher->update(['status' => 'submitted']);
        AuditLog::log('SUBMIT_VOUCHER', "ভাউচার {$voucher->voucher_number} অনুমোদনের জন্য পেশ করা হয়েছে।");

        return back()->with('success', "ভাউচার {$voucher->voucher_number} সফলভাবে অনুমোদনের জন্য পেশ করা হয়েছে।");
    }

    public function approve(Voucher $voucher): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isSystemAdmin() && ! $user->isDirectorAccounts() && ! $user->hasRole('accounts_officer')) {
            abort(403, 'ভাউচার অনুমোদনের ক্ষমতা আপনার নেই।');
        }

        if ($voucher->isPosted()) {
            return back()->with('info', 'এই ভাউচারটি ইতোমধ্যে অনুমোদিত ও পোস্টকৃত।');
        }

        $voucher->update([
            'status'          => 'posted',
            'checked_by_id'   => $voucher->checked_by_id ?? $user->id,
            'checked_at'      => $voucher->checked_at ?? now(),
            'approved_by_id'  => $user->id,
            'approved_at'     => now(),
            'posted_gl_by_id' => $user->id,
        ]);

        AuditLog::log('APPROVE_VOUCHER', "ভাউচার {$voucher->voucher_number} অনুমোদন ও লেজারে পোস্টিং সম্পন্ন হয়েছে।");

        return back()->with('success', "ভাউচার {$voucher->voucher_number} সফলভাবে অনুমোদিত ও পোস্ট করা হয়েছে।");
    }

    public function reject(Request $request, Voucher $voucher): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isSystemAdmin() && ! $user->isDirectorAccounts() && ! $user->hasRole('accounts_officer')) {
            abort(403, 'ভাউচার প্রত্যাখ্যানের ক্ষমতা আপনার নেই।');
        }

        $request->validate(['rejection_reason' => ['required', 'string', 'max:500']]);

        $voucher->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        AuditLog::log('REJECT_VOUCHER', "ভাউচার {$voucher->voucher_number} প্রত্যাখ্যান করা হয়েছে। কারণ: {$request->rejection_reason}");

        return back()->with('warning', "ভাউচার {$voucher->voucher_number} প্রত্যাখ্যান করা হয়েছে।");
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->isPosted()) {
            return back()->with('error', 'অনুমোদিত ও পোস্টকৃত ভাউচার মুছে ফেলা সম্ভব নয়।');
        }

        $num = $voucher->voucher_number;
        $voucher->entries()->delete();
        $voucher->delete();

        AuditLog::log('DELETE_VOUCHER', "ভাউচার {$num} মুছে ফেলা হয়েছে।");

        return redirect()->route('vouchers.index')->with('success', "ভাউচার {$num} সফলভাবে মুছে ফেলা হয়েছে।");
    }

    public function checkBudget(Request $request): JsonResponse
    {
        $costCenterId = (int) $request->query('cost_center_id');
        $coaId        = (int) $request->query('chart_of_account_id');

        if (! $costCenterId || ! $coaId) {
            return response()->json(['has_budget' => false, 'is_expense' => false]);
        }

        $coa = ChartOfAccount::find($coaId);
        if (! $coa || $coa->account_type !== 'expense') {
            return response()->json(['has_budget' => false, 'is_expense' => false]);
        }

        $currentFy = FiscalYear::current();
        if (! $currentFy) {
            return response()->json(['has_budget' => false, 'is_expense' => true]);
        }

        $budget = Budget::where('fiscal_year_id', $currentFy->id)
            ->where('cost_center_id', $costCenterId)
            ->where('chart_of_account_id', $coaId)
            ->first();

        if (! $budget) {
            return response()->json([
                'has_budget'   => false,
                'is_expense'   => true,
                'account_code' => $coa->account_code,
                'account_name' => $coa->account_name,
                'allocated'    => 0,
                'utilized'     => 0,
                'remaining'    => 0,
            ]);
        }

        $allocated = $budget->active_budget_amount;
        $utilized  = $budget->utilized_amount;
        $remaining = $allocated - $utilized;

        return response()->json([
            'has_budget'   => true,
            'is_expense'   => true,
            'account_code' => $coa->account_code,
            'account_name' => $coa->account_name,
            'allocated'    => round($allocated, 2),
            'utilized'     => round($utilized, 2),
            'remaining'    => round($remaining, 2),
        ]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:191'],
            'voucher_type'     => ['required', 'in:cash_voucher,journal_voucher'],
            'cash_type'        => ['nullable', 'string', 'max:30'],
            'cost_center_id'   => ['nullable', 'exists:cost_centers,id'],
            'bank_account_id'  => ['nullable', 'exists:bank_accounts,id'],
            'payee_payer_name' => ['nullable', 'string', 'max:191'],
            'payee_address'    => ['nullable', 'string', 'max:255'],
            'narration'        => ['nullable', 'string'],
            'entries'          => ['required', 'array', 'min:1'],
        ]);

        $template = VoucherTemplate::create([
            'name'             => $data['name'],
            'voucher_type'     => $data['voucher_type'],
            'cash_type'        => $data['cash_type'] ?? null,
            'cost_center_id'   => $data['cost_center_id'] ?? null,
            'bank_account_id'  => $data['bank_account_id'] ?? null,
            'payee_payer_name' => $data['payee_payer_name'] ?? null,
            'payee_address'    => $data['payee_address'] ?? null,
            'narration'        => $data['narration'] ?? null,
            'entries'          => $data['entries'],
            'created_by'       => Auth::id(),
        ]);

        AuditLog::log('CREATE_VOUCHER_TEMPLATE', "ভাউচার টেমপ্লেট '{$template->name}' সংরক্ষণ করা হয়েছে।");

        return response()->json([
            'success'  => true,
            'message'  => 'টেমপ্লেট সফলভাবে সংরক্ষণ করা হয়েছে।',
            'template' => $template,
        ]);
    }

    public function destroyTemplate(VoucherTemplate $template): JsonResponse
    {
        $name = $template->name;
        $template->delete();
        AuditLog::log('DELETE_VOUCHER_TEMPLATE', "ভাউচার টেমপ্লেট '{$name}' মুছে ফেলা হয়েছে।");

        return response()->json(['success' => true]);
    }

    public function storeContractor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:191'],
            'type'                  => ['required', 'in:general,fuel'],
            'tin_no'                => ['nullable', 'string', 'max:50'],
            'bin_no'                => ['nullable', 'string', 'max:50'],
            'phone'                 => ['nullable', 'string', 'max:50'],
            'address'               => ['nullable', 'string', 'max:255'],
            'confirm_duplicate_tin' => ['nullable', 'boolean'],
        ]);

        // 1. Duplicate BIN check -> strictly blocked
        if (! empty($data['bin_no'])) {
            $binExists = Contractor::where('bin_no', trim($data['bin_no']))->exists();
            if ($binExists) {
                return response()->json([
                    'success' => false,
                    'code'    => 'DUPLICATE_BIN',
                    'message' => 'এই BIN নম্বরটি ইতোমধ্যে বিদ্যমান। ডুপ্লিকেট BIN দিয়ে কন্ট্রাক্টর যোগ করা যাবে না।',
                ], 422);
            }
        }

        // 2. Duplicate TIN check -> warn first, allow if confirmed
        if (! empty($data['tin_no']) && ! $request->boolean('confirm_duplicate_tin')) {
            $tinExists = Contractor::where('tin_no', trim($data['tin_no']))->exists();
            if ($tinExists) {
                return response()->json([
                    'success' => false,
                    'code'    => 'DUPLICATE_TIN',
                    'message' => 'এই TIN নম্বরটি ইতোমধ্যে বিদ্যমান। আপনি কি তবুও এই কন্ট্রাক্টর যোগ করতে চান?',
                ], 409);
            }
        }

        $contractor = Contractor::create([
            'name'       => trim($data['name']),
            'type'       => $data['type'],
            'tin_no'     => ! empty($data['tin_no']) ? trim($data['tin_no']) : null,
            'bin_no'     => ! empty($data['bin_no']) ? trim($data['bin_no']) : null,
            'phone'      => ! empty($data['phone']) ? trim($data['phone']) : null,
            'address'    => ! empty($data['address']) ? trim($data['address']) : null,
            'created_by' => Auth::id(),
        ]);

        AuditLog::log('CREATE_CONTRACTOR', "নতুন কন্ট্রাক্টর '{$contractor->name}' ({$contractor->type}) যোগ করা হয়েছে।");

        return response()->json([
            'success'    => true,
            'contractor' => $contractor,
        ]);
    }

    public function contractorsIndex(Request $request): View
    {
        $query = Contractor::with('creator')->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'ilike', "%{$s}%")
                  ->orWhere('tin_no', 'ilike', "%{$s}%")
                  ->orWhere('bin_no', 'ilike', "%{$s}%");
            });
        }

        $contractors = $query->paginate(25)->withQueryString();
        return view('contractors.index', compact('contractors'));
    }

    public function destroyContractor(Contractor $contractor): RedirectResponse
    {
        $name = $contractor->name;
        $contractor->delete();
        AuditLog::log('DELETE_CONTRACTOR', "কন্ট্রাক্টর '{$name}' মুছে ফেলা হয়েছে।");

        return back()->with('success', "কন্ট্রাক্টর '{$name}' সফলভাবে মুছে ফেলা হয়েছে।");
    }

    public function templatesIndex(): View
    {
        $templates = VoucherTemplate::with(['costCenter', 'creator'])->latest()->paginate(25);
        return view('vouchers.templates', compact('templates'));
    }
}
