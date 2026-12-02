<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyMPerangkatTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $columns = [
            'dimensi' => fn (Blueprint $table) => $table->string('dimensi')->nullable()->after('jenis'),
            'koordinat' => fn (Blueprint $table) => $table->string('koordinat')->nullable()->after('dimensi'),
            'id_lokasi' => fn (Blueprint $table) => $table->unsignedBigInteger('id_lokasi')->nullable()->after('site'),
            'status_server' => fn (Blueprint $table) => $table->string('status_server')->nullable()->after('status'),
            'id_warehouse_transaksi' => fn (Blueprint $table) => $table->unsignedBigInteger('id_warehouse_transaksi')->nullable()->after('id_project'),
            'upload_do' => fn (Blueprint $table) => $table->string('upload_do')->nullable()->after('keterangan'),
            'type_lisensi' => fn (Blueprint $table) => $table->string('type_lisensi')->nullable()->after('upload_do'),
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
