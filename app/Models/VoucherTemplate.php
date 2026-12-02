<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherTemplate extends Model
{
    protected $fillable = [
        'name',
        'voucher_type',
        'cash_type',
        'cost_center_id',
        'bank_account_id',
        'payee_payer_name',
        'payee_address',
        'narration',
        'entries',
        'created_by',
    ];

    protected $casts = [
        'entries' => 'array',
    ];

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
