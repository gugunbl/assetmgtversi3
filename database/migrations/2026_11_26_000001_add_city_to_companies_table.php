<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && !Schema::hasColumn('companies', 'city')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('city')->nullable()->after('address');
            });
        }

        $this->moveLegacyCompanyDetails();
    }

    public function down(): void
    {
        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'city')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('city');
            });
        }
    }

    private function moveLegacyCompanyDetails(): void
    {
        $settingsTable = config('settings.table', 'settings');
        if (!Schema::hasTable('companies') || !Schema::hasTable($settingsTable)) {
            return;
        }

        $company = DB::table('companies')->where('code', 'ISDU')->first();
        if (!$company) {
            return;
        }

        $keyColumn = config('settings.keyColumn', 'key');
        $valueColumn = config('settings.valueColumn', 'value');
        $legacyKeys = [
            'email' => 'company_email',
            'phone' => 'company_phone',
            'address' => 'company_address',
            'city' => 'company_city',
            'logo' => 'company_logo',
        ];
        $legacyValues = DB::table($settingsTable)
            ->whereIn($keyColumn, array_values($legacyKeys))
            ->pluck($valueColumn, $keyColumn);
        $bootstrapDefaults = [
            'email' => 'admin@idsolusi.com',
            'address' => 'Jakarta, Indonesia',
        ];
        $updates = [];

        foreach ($legacyKeys as $column => $key) {
            $legacyValue = $legacyValues->get($key);
            if (!is_string($legacyValue) || trim($legacyValue) === '') {
                continue;
            }

            $currentValue = $company->{$column} ?? null;
            $canReplace = $currentValue === null
                || trim((string) $currentValue) === ''
                || (isset($bootstrapDefaults[$column]) && $currentValue === $bootstrapDefaults[$column]);

            if ($canReplace) {
                $updates[$column] = $legacyValue;
            }
        }

        if ($updates) {
            DB::table('companies')->where('id', $company->id)->update($updates);
        }
    }
};
