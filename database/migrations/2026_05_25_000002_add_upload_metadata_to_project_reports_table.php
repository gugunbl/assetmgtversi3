<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUploadMetadataToProjectReportsTable extends Migration
{
    public function up()
    {
        $addUploadedDisk = ! Schema::hasColumn('project_reports', 'uploaded_disk');
        $addUploadedOriginalName = ! Schema::hasColumn('project_reports', 'uploaded_original_name');

        if ($addUploadedDisk || $addUploadedOriginalName) {
            Schema::table('project_reports', function (Blueprint $table) use ($addUploadedDisk, $addUploadedOriginalName) {
                if ($addUploadedDisk) {
                    $table->string('uploaded_disk')->nullable()->after('uploaded_file');
                }

                if ($addUploadedOriginalName) {
                    $table->string('uploaded_original_name')->nullable()->after('uploaded_disk');
                }
            });
        }
    }

    public function down()
    {
        // The columns may have existed before this migration was recorded.
    }
}
