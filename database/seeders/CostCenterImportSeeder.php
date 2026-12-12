<?php

namespace Database\Seeders;

use App\Models\CostCenter;
use App\Models\RegionalAccountsOffice;
use Illuminate\Database\Seeder;

/**
 * Imports the full Cost Center list (Cost_Center.xlsx -> database/data/cost_centers.csv)
 * and maps each Cost Center to its Regional Accounts Office (RAO) by RAO code.
 *
 * Safe to re-run on every deploy: existing Cost Centers keep their manually
 * assigned Trial Balance type, contact info, active flag, etc.
 */
class CostCenterImportSeeder extends Seeder
{
    /** RAO codes present in the Excel but not in the RAO master list (names to be updated by admin). */
    private const EXTRA_RAOS = [
        '138'  => 'RAO 138',
        '1027' => 'RAO 1027',
    ];

    public function run(): void
    {
        $path = database_path('data/cost_centers.csv');
        if (! file_exists($path)) {
            return;
        }

        foreach (self::EXTRA_RAOS as $code => $name) {
            RegionalAccountsOffice::firstOrCreate(
                ['code' => $code],
                [
                    'name'      => $name,
                    'name_bn'   => $name,
                    'type'      => 'regional',
                    'is_active' => true,
                ]
            );
        }

        $raoMap = RegionalAccountsOffice::pluck('id', 'code')->toArray();

        $handle = fopen($path, 'r');
        fgetcsv($handle); // header

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2 || trim($row[0]) === '') {
                continue;
            }

            $code    = trim($row[0]);
            $name    = trim($row[1]);
            $raoCode = isset($row[2]) ? trim($row[2]) : '';
            $raoId   = $raoCode !== '' ? ($raoMap[$raoCode] ?? null) : null;

            $cc = CostCenter::where('code', $code)->first();

            if ($cc) {
                $cc->update([
                    'name'                        => $name,
                    'regional_accounts_office_id' => $raoId ?? $cc->regional_accounts_office_id,
                ]);
                continue;
            }

            CostCenter::create([
                'code'                        => $code,
                'name'                        => $name,
                'name_bn'                     => $name,
                'regional_accounts_office_id' => $raoId,
                // PR_xx project cost centers are development projects
                'trial_balance_type'          => str_starts_with($code, 'PR_') ? 'development' : 'overhead',
                'is_active'                   => true,
            ]);
        }

        fclose($handle);
    }
}
