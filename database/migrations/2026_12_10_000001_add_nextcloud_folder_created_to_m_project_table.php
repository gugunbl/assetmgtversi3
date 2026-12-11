<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('m_project', function (Blueprint $table) {
            if (!Schema::hasColumn('m_project', 'nextcloud_folder_created')) {
                $table->boolean('nextcloud_folder_created')->default(false)->after('link_dokumen');
            }
            if (!Schema::hasColumn('m_project', 'nextcloud_folder_created_at')) {
                $table->timestamp('nextcloud_folder_created_at')->nullable()->after('nextcloud_folder_created');
            }
        });
    }

    public function down(): void
    {
        Schema::table('m_project', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('m_project', 'nextcloud_folder_created_at')) {
                $columnsToDrop[] = 'nextcloud_folder_created_at';
            }
            if (Schema::hasColumn('m_project', 'nextcloud_folder_created')) {
                $columnsToDrop[] = 'nextcloud_folder_created';
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
