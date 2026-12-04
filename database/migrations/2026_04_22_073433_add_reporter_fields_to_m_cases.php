<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReporterFieldsToMCases extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $addReporterName = ! Schema::hasColumn('m_cases', 'reporter_name');
        $addReporterContact = ! Schema::hasColumn('m_cases', 'reporter_contact');
        $addNcmCustomer = ! Schema::hasColumn('m_cases', 'ncm_customer');

        if ($addReporterName || $addReporterContact || $addNcmCustomer) {
            Schema::table('m_cases', function (Blueprint $table) use ($addReporterName, $addReporterContact, $addNcmCustomer) {
                if ($addReporterName) {
                    $table->string('reporter_name')->nullable()->after('detail');
                }

                if ($addReporterContact) {
                    $table->string('reporter_contact')->nullable()->after('reporter_name');
                }

                if ($addNcmCustomer) {
                    $table->string('ncm_customer')->nullable()->after('reporter_contact');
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
