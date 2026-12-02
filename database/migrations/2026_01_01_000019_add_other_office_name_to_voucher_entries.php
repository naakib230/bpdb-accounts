<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_entries', function (Blueprint $table) {
            if (! Schema::hasColumn('voucher_entries', 'other_office_name')) {
                $table->string('other_office_name', 191)->nullable()->after('cost_center_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('voucher_entries', function (Blueprint $table) {
            if (Schema::hasColumn('voucher_entries', 'other_office_name')) {
                $table->dropColumn('other_office_name');
            }
        });
    }
};
