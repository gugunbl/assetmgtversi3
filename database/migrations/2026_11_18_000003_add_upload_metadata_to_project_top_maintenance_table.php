<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUploadMetadataToProjectTopMaintenanceTable extends Migration
{
    public function up()
    {
        $columns = [
            'uploaded_file' => fn (Blueprint $table) => $table->text('uploaded_file')->nullable()->after('signers'),
            'uploaded_disk' => fn (Blueprint $table) => $table->string('uploaded_disk', 40)->nullable()->after('uploaded_file'),
            'uploaded_original_name' => fn (Blueprint $table) => $table->text('uploaded_original_name')->nullable()->after('uploaded_disk'),
            'uploaded_at' => fn (Blueprint $table) => $table->timestamp('uploaded_at')->nullable()->after('uploaded_original_name'),
            'uploaded_by' => fn (Blueprint $table) => $table->unsignedBigInteger('uploaded_by')->nullable()->after('uploaded_at'),
        ];

        foreach ($columns as $column => $definition) {
            if (! Schema::hasColumn('project_top_maintenance', $column)) {
                Schema::table('project_top_maintenance', $definition);
            }
        }
    }

    public function down()
    {
        // Columns may have existed before this migration was recorded.
    }
}
