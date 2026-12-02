<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that directly belong to a company.
     */
    protected array $companyOwnedTables = [
        'm_customers',
        'm_sales',
        'm_project',
        'm_lokasi',
        'm_jenis_perangkat',
        'm_perangkat',
        'm_cases',
        'daily_monitorings',
        'm_team_supports',
        't_warehouse',
        'categories',
        'posts',
        'entertainment_types',
        'interference_ratios',
        'ap_floors',
        'project_reports',
        'project_top_maintenance',
        'ap_traffic_logs',
        'activity_log',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ensure default company "Info Solusindo Data Utama" exists
        $now = now();
        $defaultCompanyId = DB::table('companies')->where('code', 'ISDU')->value('id');

        if (!$defaultCompanyId) {
            $defaultCompanyId = DB::table('companies')->insertGetId([
                'name' => 'Info Solusindo Data Utama',
                'code' => 'ISDU',
                'slug' => 'isdu',
                'email' => 'admin@idsolusi.com',
                'phone' => null,
                'address' => 'Jakarta, Indonesia',
                'is_active' => 1,
                'settings' => json_encode(['company_name' => 'Info Solusindo Data Utama']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Add company_id column to company-owned tables if missing, and populate with defaultCompanyId
        foreach ($this->companyOwnedTables as $table) {
            if (Schema::hasTable($table)) {
                if (!Schema::hasColumn($table, 'company_id')) {
                    Schema::table($table, function (Blueprint $tableBlueprint) {
                        $tableBlueprint->unsignedBigInteger('company_id')->nullable()->index();
                    });
                }

                // Backfill existing records that have null company_id
                DB::table($table)->whereNull('company_id')->update([
                    'company_id' => $defaultCompanyId,
                ]);
            }
        }

        // 3. Associate all existing users to default company
        if (Schema::hasTable('users') && Schema::hasTable('company_user')) {
            $users = DB::table('users')->get();
            foreach ($users as $user) {
                $exists = DB::table('company_user')
                    ->where('company_id', $defaultCompanyId)
                    ->where('user_id', $user->id)
                    ->exists();

                if (!$exists) {
                    DB::table('company_user')->insert([
                        'company_id' => $defaultCompanyId,
                        'user_id' => $user->id,
                        'role' => $user->id == 1 ? 'super-admin' : 'member',
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->companyOwnedTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'company_id')) {
                Schema::table($table, function (Blueprint $tableBlueprint) {
                    $tableBlueprint->dropColumn('company_id');
                });
            }
        }
    }
};
