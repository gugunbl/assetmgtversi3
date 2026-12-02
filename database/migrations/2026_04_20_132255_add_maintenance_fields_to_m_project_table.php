<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMaintenanceFieldsToMProjectTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasColumn('m_project', 'tipe_maintenance')) {
            Schema::table('m_project', function (Blueprint $table) {
                $table->string('tipe_maintenance')->nullable()->after('status_maintenance');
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
