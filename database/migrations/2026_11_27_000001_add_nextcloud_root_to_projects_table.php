<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('m_project', 'nextcloud_root')) {
            Schema::table('m_project', function (Blueprint $table) {
                $table->text('nextcloud_root')->nullable();
            });
        }

        DB::table('m_project')
            ->whereNull('nextcloud_root')
            ->update([
                'nextcloud_root' => trim((string) config('filesystems.project_report_nextcloud_root', ''), '/'),
            ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('m_project', 'nextcloud_root')) {
            Schema::table('m_project', function (Blueprint $table) {
                $table->dropColumn('nextcloud_root');
            });
        }
    }
};
