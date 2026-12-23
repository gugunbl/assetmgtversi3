<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->changeStatusEnum([
            'planned',
            'wait_reporting',
            'submitted',
            'revision',
            'paid',
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('project_top_maintenance')) {
            return;
        }

        DB::table('project_top_maintenance')
            ->where('status', 'wait_reporting')
            ->update(['status' => 'submitted']);

        $this->changeStatusEnum([
            'planned',
            'submitted',
            'revision',
            'paid',
        ]);
    }

    private function changeStatusEnum(array $statuses): void
    {
        if (
            !Schema::hasTable('project_top_maintenance')
            || !Schema::hasColumn('project_top_maintenance', 'status')
        ) {
            return;
        }

        $driver = DB::connection()->getDriverName();
        if (!in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $values = implode(', ', array_map(function ($status) {
            return "'" . $status . "'";
        }, $statuses));

        DB::statement(
            "ALTER TABLE project_top_maintenance MODIFY COLUMN status ENUM({$values}) DEFAULT 'planned'"
        );
    }
};
