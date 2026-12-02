<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_nextcloud_integrations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('company_id')->index();
            $table->text('webdav_url');
            $table->text('browser_url');
            $table->string('username', 255);
            $table->text('password');
            $table->timestamps();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedBigInteger('current_nextcloud_integration_id')->nullable()->index();
        });

        Schema::table('m_project', function (Blueprint $table) {
            $table->unsignedBigInteger('nextcloud_integration_id')->nullable()->index();
            $table->foreign('nextcloud_integration_id')
                ->references('id')
                ->on('company_nextcloud_integrations');
        });
    }

    public function down(): void
    {
        Schema::table('m_project', function (Blueprint $table) {
            $table->dropForeign(['nextcloud_integration_id']);
            $table->dropColumn('nextcloud_integration_id');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('current_nextcloud_integration_id');
        });

        Schema::dropIfExists('company_nextcloud_integrations');
    }
};
