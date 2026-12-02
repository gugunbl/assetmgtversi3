<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProjectReportsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('project_reports')) {
            Schema::create('project_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id');
                $table->integer('report_ke');
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->date('submission_date')->nullable();
                $table->string('status')->default('progress');
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('m_project', 'project_report_total')) {
            Schema::table('m_project', function (Blueprint $table) {
                $table->integer('project_report_total')->default(0)->nullable();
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
        // Tables may have existed before this migration was recorded.
    }
}
