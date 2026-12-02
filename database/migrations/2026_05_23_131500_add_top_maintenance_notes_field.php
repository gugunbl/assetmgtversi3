<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTopMaintenanceNotesField extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('m_project')) {
            throw new \RuntimeException(
                'Cannot add m_project.top_maintenance_notes; required table m_project is missing.'
            );
        }

        $addNotes = ! Schema::hasColumn('m_project', 'top_maintenance_notes');

        if ($addNotes && ! Schema::hasColumn('m_project', 'top_maintenance_signer_total')) {
            throw new \RuntimeException(
                'Cannot add m_project.top_maintenance_notes; required column m_project.top_maintenance_signer_total is missing.'
            );
        }

        if ($addNotes) {
            Schema::table('m_project', function (Blueprint $table) {
                $table->text('top_maintenance_notes')->nullable()->after('top_maintenance_signer_total');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // The column may have existed before this migration was recorded.
    }
}
