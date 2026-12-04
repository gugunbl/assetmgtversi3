<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $uploadedFile = Schema::hasColumn('project_reports', 'uploaded_file')
            ? Schema::getColumn('project_reports', 'uploaded_file')
            : null;
        $uploadedOriginalName = Schema::hasColumn('project_reports', 'uploaded_original_name')
            ? Schema::getColumn('project_reports', 'uploaded_original_name')
            : null;

        $changeUploadedFile = $uploadedFile !== []
            && $uploadedFile !== null
            && (strtolower($uploadedFile['type']) !== 'text' || ! $uploadedFile['nullable']);
        $changeUploadedOriginalName = $uploadedOriginalName !== []
            && $uploadedOriginalName !== null
            && (strtolower($uploadedOriginalName['type']) !== 'varchar(512)' || ! $uploadedOriginalName['nullable']);

        if ($changeUploadedFile || $changeUploadedOriginalName) {
            Schema::table('project_reports', function (Blueprint $table) use ($changeUploadedFile, $changeUploadedOriginalName) {
                if ($changeUploadedFile) {
                    $table->text('uploaded_file')->nullable()->change();
                }

                if ($changeUploadedOriginalName) {
                    $table->string('uploaded_original_name', 512)->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        // Shrinking these columns can truncate existing file metadata.
    }
};
