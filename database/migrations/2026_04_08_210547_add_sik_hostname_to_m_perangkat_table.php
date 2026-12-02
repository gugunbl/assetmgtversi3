<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSikHostnameToMPerangkatTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasColumn('m_perangkat', 'sik')) {
            Schema::table('m_perangkat', function (Blueprint $table) {
                $table->string('sik')->nullable()->after('serialnumber');
            });
        }

        if (! Schema::hasColumn('m_perangkat', 'hostname')) {
            Schema::table('m_perangkat', function (Blueprint $table) {
                $table->string('hostname')->nullable()->after('sik');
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
        // Columns may have existed before this migration was recorded.
    }
}
