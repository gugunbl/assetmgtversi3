<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUploadedFileToProjectReportsTable extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('project_reports', 'uploaded_file')) {
            Schema::table('project_reports', function (Blueprint $table) {
                $table->string('uploaded_file')->nullable()->after('keterangan');
            });
        }
    }

    public function down()
    {
        // The column may have existed before this migration was recorded.
    }
}
