<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFilesToMCasesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $addEvidencePhoto = ! Schema::hasColumn('m_cases', 'evidence_photo');
        $addRcaFile = ! Schema::hasColumn('m_cases', 'rca_file');

        if ($addEvidencePhoto || $addRcaFile) {
            Schema::table('m_cases', function (Blueprint $table) use ($addEvidencePhoto, $addRcaFile) {
                if ($addEvidencePhoto) {
                    $table->string('evidence_photo')->nullable()->after('resolution_detail');
                }

                if ($addRcaFile) {
                    $table->string('rca_file')->nullable()->after('evidence_photo');
                }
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
        // The columns may have existed before this migration was recorded.
    }
}
