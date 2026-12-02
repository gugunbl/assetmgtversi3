<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTopMaintenanceSignerFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $requiredTables = ['m_project', 'project_top_maintenance'];
        $missingTables = array_filter($requiredTables, fn ($table) => ! Schema::hasTable($table));

        if ($missingTables !== []) {
            throw new \RuntimeException(
                'Cannot add TOP maintenance signer fields; required table(s) missing: '.implode(', ', $missingTables).'.'
            );
        }

        $addSignerTotal = ! Schema::hasColumn('m_project', 'top_maintenance_signer_total');
        $addSigners = ! Schema::hasColumn('project_top_maintenance', 'signers');

        if ($addSignerTotal && ! Schema::hasColumn('m_project', 'top_maintenance_total')) {
            throw new \RuntimeException(
                'Cannot add m_project.top_maintenance_signer_total; required column m_project.top_maintenance_total is missing.'
            );
        }

        if ($addSigners && ! Schema::hasColumn('project_top_maintenance', 'keterangan')) {
            throw new \RuntimeException(
                'Cannot add project_top_maintenance.signers; required column project_top_maintenance.keterangan is missing.'
            );
        }

        if ($addSignerTotal) {
            Schema::table('m_project', function (Blueprint $table) {
                $table->integer('top_maintenance_signer_total')->nullable()->default(0)->after('top_maintenance_total');
            });
        }

        if ($addSigners) {
            Schema::table('project_top_maintenance', function (Blueprint $table) {
                $table->text('signers')->nullable()->after('keterangan');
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
        // These columns may have existed before this migration was recorded.
    }
}
