<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The duplicate pairs are taken from the site review. Keep the lower ID as
     * the canonical row, but only merge when the database confirms the same
     * city and equivalent Arabic name. Every district_id data table identified
     * in repository migrations is reassigned before the duplicate is removed.
     */
    public function up(): void
    {
        $pairs = [
            254 => 75,  // جامعة الإمام محمد بن سعود
            252 => 145, // الأندلس
            248 => 151, // حي الملك سلمان
            255 => 216, // حي الصفا
        ];
        $referenceTables = [
            'addresses',
            'profiles',
            'map_points',
            'coverage_notifications',
            'companies',
            'company_branches',
            'orders',
            'delivery_prices',
            'purchase_providers',
        ];

        $knownTables = array_merge($referenceTables, ['district_translations', 'district_slot_exclusions']);
        $otherTables = [];
        foreach (Schema::getTables() as $table) {
            $name = $table['name'];
            if (!in_array($name, $knownTables, true) && Schema::hasColumn($name, 'district_id')) {
                $otherTables[] = $name;
            }
        }

        DB::transaction(function () use ($pairs, $referenceTables, $otherTables): void {
            foreach ($pairs as $duplicateId => $canonicalId) {
                $duplicate = DB::table('districts')->where('id', $duplicateId)->first();
                $canonical = DB::table('districts')->where('id', $canonicalId)->first();

                // A pair can already be merged in a restored or seeded database.
                if (!$duplicate || !$canonical) {
                    continue;
                }

                foreach ($otherTables as $table) {
                    if (DB::table($table)->where('district_id', $duplicateId)->exists()) {
                        throw new RuntimeException("District merge requires reviewing references in {$table} for district {$duplicateId}.");
                    }
                }

                $arabicNames = DB::table('district_translations')
                    ->where('locale', 'ar')
                    ->whereIn('district_id', [$duplicateId, $canonicalId])
                    ->pluck('name', 'district_id');
                $normalize = static function (?string $name): string {
                    $name = trim((string) $name);
                    $name = preg_replace('/^حي\s+/u', '', $name) ?? $name;
                    return strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي']);
                };

                if ($duplicate->city_id !== $canonical->city_id
                    || !$arabicNames->has($duplicateId)
                    || !$arabicNames->has($canonicalId)
                    || $normalize($arabicNames->get($duplicateId)) !== $normalize($arabicNames->get($canonicalId))) {
                    throw new RuntimeException("District merge safety check failed for {$duplicateId} -> {$canonicalId}.");
                }

                foreach ($referenceTables as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'district_id')) {
                        DB::table($table)->where('district_id', $duplicateId)->update(['district_id' => $canonicalId]);
                    }
                }

                // Exclusions have a unique key per district and period; retain
                // both districts' rules without violating that key.
                if (Schema::hasTable('district_slot_exclusions')) {
                    $rules = DB::table('district_slot_exclusions')->where('district_id', $duplicateId)->get();
                    foreach ($rules as $rule) {
                        $key = [
                            'district_id' => $canonicalId,
                            'type' => $rule->type,
                            'from' => $rule->from,
                            'to' => $rule->to,
                        ];
                        if (!DB::table('district_slot_exclusions')->where($key)->exists()) {
                            DB::table('district_slot_exclusions')->insert($key + [
                                'created_at' => $rule->created_at,
                                'updated_at' => $rule->updated_at,
                            ]);
                        }
                    }
                    DB::table('district_slot_exclusions')->where('district_id', $duplicateId)->delete();
                }

                DB::table('districts')->where('id', $duplicateId)->delete();
            }
        });
    }

    public function down(): void
    {
        // Merged address and map references cannot be safely split back.
    }
};
