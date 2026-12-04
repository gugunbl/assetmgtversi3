<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMopFileToMCasesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasColumn('m_cases', 'mop_file')) {
            Schema::table('m_cases', function (Blueprint $table) {
                $table->string('mop_file')->nullable()->after('rca_file');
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
