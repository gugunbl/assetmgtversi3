<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPhotosToMPerangkatTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $columns = [
            'foto_1' => fn (Blueprint $table) => $table->string('foto_1')->nullable()->after('upload_do'),
            'foto_2' => fn (Blueprint $table) => $table->string('foto_2')->nullable()->after('foto_1'),
            'foto_3' => fn (Blueprint $table) => $table->string('foto_3')->nullable()->after('foto_2'),
        ];

        foreach ($columns as $column => $definition) {
            if (! Schema::hasColumn('m_perangkat', $column)) {
                Schema::table('m_perangkat', $definition);
            }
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
