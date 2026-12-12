<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('cost_centers')
            ->whereRaw("UPPER(code) LIKE 'CC-%'")
            ->delete();
    }

    public function down(): void
    {
        // Demo CC-* cost centers are intentionally removed.
    }
};
