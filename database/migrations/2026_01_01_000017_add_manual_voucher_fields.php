<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('vouchers', 'payee_address')) {
                $table->string('payee_address', 255)->nullable()->after('payee_payer_name');
            }
            if (! Schema::hasColumn('vouchers', 'amount_in_words')) {
                $table->string('amount_in_words', 500)->nullable()->after('total_credit');
            }
            if (! Schema::hasColumn('vouchers', 'attachment_path')) {
                $table->string('attachment_path', 255)->nullable()->after('narration');
            }
            if (! Schema::hasColumn('vouchers', 'checked_by_id')) {
                $table->foreignId('checked_by_id')->nullable()->after('prepared_by_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('vouchers', 'checked_at')) {
                $table->timestamp('checked_at')->nullable()->after('checked_by_id');
            }
            if (! Schema::hasColumn('vouchers', 'posted_gl_by_id')) {
                $table->foreignId('posted_gl_by_id')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('vouchers', 'posted_sl_by_id')) {
                $table->foreignId('posted_sl_by_id')->nullable()->after('posted_gl_by_id')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('voucher_entries', function (Blueprint $table) {
            if (! Schema::hasColumn('voucher_entries', 'gla_code')) {
                $table->string('gla_code', 30)->nullable()->after('chart_of_account_id');
            }
            if (! Schema::hasColumn('voucher_entries', 'sa1_code')) {
                $table->string('sa1_code', 30)->nullable()->after('gla_code');
            }
            if (! Schema::hasColumn('voucher_entries', 'sa2_code')) {
                $table->string('sa2_code', 30)->nullable()->after('sa1_code');
            }
            if (! Schema::hasColumn('voucher_entries', 'ledger_folio')) {
                $table->string('ledger_folio', 30)->nullable()->after('sa2_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('voucher_entries', function (Blueprint $table) {
            $cols = array_filter(['gla_code', 'sa1_code', 'sa2_code', 'ledger_folio'], fn($c) => Schema::hasColumn('voucher_entries', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('vouchers', function (Blueprint $table) {
            foreach (['checked_by_id', 'posted_gl_by_id', 'posted_sl_by_id'] as $fk) {
                if (Schema::hasColumn('vouchers', $fk)) {
                    $table->dropForeign([$fk]);
                }
            }
            $cols = array_filter([
                'payee_address',
                'amount_in_words',
                'attachment_path',
                'checked_by_id',
                'checked_at',
                'posted_gl_by_id',
                'posted_sl_by_id',
            ], fn($c) => Schema::hasColumn('vouchers', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
