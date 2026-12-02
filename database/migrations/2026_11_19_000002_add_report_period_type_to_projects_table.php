<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReportPeriodTypeToProjectsTable extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('m_project', 'project_report_period_type')) {
            Schema::table('m_project', function (Blueprint $table) {
                $table->string('project_report_period_type', 40)
                    ->default('manual')
                    ->after('project_report_total');
            });
        }
    }

    public function down()
    {
        // The column may have existed before this migration was recorded.
    }
}
