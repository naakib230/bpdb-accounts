<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Journal Voucher Rules
        if ($this->routeIs('vouchers.store_journal') || (! $this->has('cash_type') && $this->has('entries'))) {
            return [
                'date'                          => ['required', 'date'],
                'cost_center_id'                => ['required', 'exists:cost_centers,id'],
                'narration'                     => ['required_if:submit_action,submit_for_approval', 'nullable', 'string'],
                'submit_action'                 => ['required', 'in:save_draft,submit_for_approval'],
                'attachment'                    => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                'entries'                       => ['required', 'array', 'min:2'],
                'entries.*.chart_of_account_id' => ['required', 'exists:chart_of_accounts,id'],
                'entries.*.gla_code'            => ['nullable', 'string', 'max:30'],
                'entries.*.sa1_code'            => ['nullable', 'string', 'max:30'],
                'entries.*.sa2_code'            => ['nullable', 'string', 'max:30'],
                'entries.*.ledger_folio'        => ['nullable', 'string', 'max:30'],
                'entries.*.debit_amount'        => ['nullable', 'numeric', 'min:0'],
                'entries.*.credit_amount'       => ['nullable', 'numeric', 'min:0'],
                'entries.*.other_office_name'   => ['nullable', 'string', 'max:191'],
                'entries.*.line_narration'      => ['nullable', 'string', 'max:255'],
            ];
        }

        // Cash / Bank Voucher Rules
        return [
            'date'                          => ['required', 'date'],
            'cash_type'                     => ['required', 'in:cash_payment,cash_receipt,bank_payment,bank_receipt'],
            'cost_center_id'                => ['required', 'exists:cost_centers,id'],
            'bank_account_id'               => ['nullable', 'exists:bank_accounts,id'],
            'cheque_number'                 => ['nullable', 'string', 'max:50'],
            'cheque_date'                   => ['nullable', 'date'],
            'payee_payer_name'              => ['nullable', 'string', 'max:191'],
            'payee_address'                 => ['nullable', 'string', 'max:255'],
            'amount_in_words'               => ['nullable', 'string', 'max:500'],
            'contra_account_id'             => ['nullable', 'required_without:entries', 'exists:chart_of_accounts,id'],
            'gla_code'                      => ['nullable', 'string', 'max:30'],
            'sa1_code'                      => ['nullable', 'string', 'max:30'],
            'sa2_code'                      => ['nullable', 'string', 'max:30'],
            'ledger_folio'                  => ['nullable', 'string', 'max:30'],
            'amount'                        => ['required', 'numeric', 'min:0.01'],
            'narration'                     => ['required_if:submit_action,submit_for_approval', 'nullable', 'string'],
            'submit_action'                 => ['required', 'in:save_draft,submit_for_approval'],
            'attachment'                    => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'entries'                       => ['nullable', 'array'],
            'entries.*.chart_of_account_id' => ['required_with:entries', 'exists:chart_of_accounts,id'],
            'entries.*.gla_code'            => ['nullable', 'string', 'max:30'],
            'entries.*.sa1_code'            => ['nullable', 'string', 'max:30'],
            'entries.*.sa2_code'            => ['nullable', 'string', 'max:30'],
            'entries.*.ledger_folio'        => ['nullable', 'string', 'max:30'],
            'entries.*.amount'              => ['nullable', 'numeric', 'min:0'],
            'entries.*.debit_amount'        => ['nullable', 'numeric', 'min:0'],
            'entries.*.credit_amount'       => ['nullable', 'numeric', 'min:0'],
            'entries.*.other_office_name'   => ['nullable', 'string', 'max:191'],
            'entries.*.line_narration'      => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required'                  => 'ভাউচারের তারিখ প্রদান আবশ্যক।',
            'cost_center_id.required'        => 'কস্ট সেন্টার (Office) নির্বাচন আবশ্যক।',
            'bank_account_id.required_if'    => 'ব্যাংক পেমেন্ট বা প্রাপ্তির ক্ষেত্রে ব্যাংক অ্যাকাউন্ট নির্বাচন আবশ্যক।',
            'contra_account_id.required_without' => 'বিপরীত হিসাব খাত (Accounting Entry) নির্বাচন আবশ্যক।',
            'amount.required'                => 'টাকার পরিমাণ আবশ্যক।',
            'amount.min'                     => 'টাকার পরিমাণ অবশ্যই ০.০১ এর চেয়ে বেশি হতে হবে।',
            'entries.required'               => 'জার্নাল ভাউচারে এন্ট্রি প্রদান আবশ্যক।',
            'entries.min'                    => 'জার্নাল ভাউচারে কমপক্ষে দুইটি এন্ট্রি থাকতে হবে।',
        ];
    }
}
