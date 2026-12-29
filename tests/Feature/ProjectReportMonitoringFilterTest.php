<?php

namespace Tests\Feature;

use App\Http\Controllers\ProjectController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProjectReportMonitoringFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('m_project', function (Blueprint $table) {
            $table->unsignedBigInteger('id_project')->primary();
            $table->string('customer')->nullable();
            $table->string('nama_project');
            $table->string('nomor_spk')->nullable();
            $table->tinyInteger('status_maintenance')->nullable();
        });

        Schema::create('project_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->integer('report_ke');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('status')->default('progress');
            $table->text('uploaded_file')->nullable();
        });

        Schema::create('m_team_supports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('project_team_support', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('team_support_id');
            $table->timestamps();
        });

        Schema::create('project_report_team_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_report_id');
            $table->unsignedBigInteger('team_support_id');
            $table->text('uploaded_file')->nullable();
            $table->string('uploaded_disk')->nullable();
            $table->text('uploaded_original_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('project_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('project_report_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_report_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('project_report_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_report_id');
            $table->string('notification_type')->default('period_end');
            $table->date('trigger_date');
            $table->text('recipient_snapshot')->nullable();
            $table->string('status')->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        DB::table('m_project')->insert([
            ['id_project' => 1, 'customer' => 'Customer A', 'nama_project' => 'Alpha', 'nomor_spk' => 'SPK-1', 'status_maintenance' => 1],
            ['id_project' => 2, 'customer' => 'Customer A', 'nama_project' => 'Beta', 'nomor_spk' => 'SPK-2', 'status_maintenance' => 1],
            ['id_project' => 3, 'customer' => 'Customer B', 'nama_project' => 'Gamma', 'nomor_spk' => 'SPK-3', 'status_maintenance' => 1],
        ]);

        DB::table('project_reports')->insert([
            ['id' => 11, 'project_id' => 1, 'report_ke' => 1, 'period_end' => '2026-01-31', 'status' => 'progress', 'uploaded_file' => null],
            ['id' => 12, 'project_id' => 2, 'report_ke' => 1, 'period_end' => '2026-02-28', 'status' => 'signoff', 'uploaded_file' => null],
            ['id' => 13, 'project_id' => 3, 'report_ke' => 1, 'period_end' => '2026-03-31', 'status' => 'progress', 'uploaded_file' => 'laporan/customer-b.pdf'],
        ]);
    }

    public function test_customer_and_project_filters_return_only_matching_reports_and_projects(): void
    {
        $request = Request::create('/project/report-monitoring', 'GET', [
            'customer' => 'Customer A',
            'project' => '2',
        ]);

        $viewData = app(ProjectController::class)->reportMonitoring($request)->getData();

        $this->assertSame([12], $viewData['reports']->pluck('id')->all());
        $this->assertSame(['Customer A', 'Customer B'], $viewData['customerOptions']->all());
        $this->assertSame([1, 2], $viewData['projectOptions']->pluck('id_project')->all());
        $this->assertSame(2, $viewData['selectedProjectId']);
    }

    public function test_project_options_are_loaded_without_requiring_a_customer(): void
    {
        $viewData = app(ProjectController::class)
            ->reportMonitoring(Request::create('/project/report-monitoring', 'GET'))
            ->getData();

        $this->assertSame([1, 2, 3], $viewData['projectOptions']->pluck('id_project')->all());
        $this->assertSame(1, $viewData['selectedProjectId']);
        $this->assertSame([11], $viewData['reports']->pluck('id')->all());
    }

    public function test_action_tab_only_shows_unsigned_reports_without_an_uploaded_file(): void
    {
        $viewData = app(ProjectController::class)
            ->reportMonitoring(Request::create('/project/report-monitoring', 'GET', ['tab' => 'action']))
            ->getData();

        $this->assertSame('action', $viewData['activeTab']);
        $this->assertSame([11], $viewData['reports']->pluck('id')->all());
        $this->assertSame(3, $viewData['allReportsCount']);
        $this->assertSame(1, $viewData['actionReportsCount']);
    }

    public function test_project_scope_filters_active_maintenance_projects_and_keeps_pager_order(): void
    {
        DB::table('m_project')->where('id_project', 3)->update(['status_maintenance' => 0]);
        DB::table('m_project')->insert([
            'id_project' => 4,
            'customer' => 'Customer B',
            'nama_project' => 'Zeta',
            'nomor_spk' => 'SPK-4',
            'status_maintenance' => 1,
        ]);

        $active = app(ProjectController::class)
            ->reportMonitoring(Request::create('/project/report-monitoring', 'GET', ['scope' => 'active']))
            ->getData();

        $this->assertSame([1, 2, 4], $active['projectOptions']->pluck('id_project')->all());
        $this->assertSame(3, $active['activeProjectCount']);
        $this->assertSame(4, $active['allProjectCount']);
        $this->assertSame(3, $active['projectTotal']);
        $this->assertSame(1, $active['selectedProjectNumber']);
        $this->assertNull($active['previousProjectId']);
        $this->assertSame(2, $active['nextProjectId']);

        $all = app(ProjectController::class)
            ->reportMonitoring(Request::create('/project/report-monitoring', 'GET', ['scope' => 'all']))
            ->getData();

        $this->assertSame([1, 2, 3, 4], $all['projectOptions']->pluck('id_project')->all());
        $this->assertSame(4, $all['allProjectCount']);
    }
}
