<?php

namespace Tests\Feature;

use App\Http\Controllers\ProjectController;
use App\Services\CompanyContext;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class ProjectMaintenanceCompanyFilterTest extends TestCase
{
    public function test_maintenance_page_only_uses_active_company_data(): void
    {
        Schema::create('m_project', function (Blueprint $table) {
            $table->unsignedBigInteger('id_project')->primary();
            $table->unsignedBigInteger('company_id');
            $table->string('nama_project');
            $table->string('nomor_spk')->nullable();
            $table->date('tanggal_mulai_maintenance')->nullable();
            $table->date('tanggal_akhir_maintenance')->nullable();
            $table->unsignedInteger('status_maintenance');
            $table->string('customer')->nullable();
            $table->unsignedBigInteger('pm_maintenance')->nullable();
        });

        Schema::create('project_top_maintenance', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('project_id');
            $table->string('status');
        });

        Schema::create('m_project_manager', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pm')->primary();
            $table->string('nama_pm');
            $table->boolean('status');
            $table->unsignedBigInteger('user_id');
        });

        Schema::create('m_customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('name');
            $table->boolean('status');
        });

        DB::connection()->getPdo()->sqliteCreateFunction('YEAR', function ($date) {
            return $date ? date('Y', strtotime($date)) : null;
        });

        DB::table('m_project_manager')->insert([
            'id_pm' => 7,
            'nama_pm' => 'PM Bersama',
            'status' => 1,
            'user_id' => 2,
        ]);

        DB::table('m_project')->insert([
            [
                'id_project' => 1,
                'company_id' => 10,
                'nama_project' => 'Project Company A',
                'tanggal_mulai_maintenance' => '2026-01-01',
                'tanggal_akhir_maintenance' => '2026-12-31',
                'status_maintenance' => 1,
                'customer' => 'Customer A',
                'pm_maintenance' => 7,
            ],
            [
                'id_project' => 2,
                'company_id' => 20,
                'nama_project' => 'Project Company B',
                'tanggal_mulai_maintenance' => '2026-01-01',
                'tanggal_akhir_maintenance' => '2026-12-31',
                'status_maintenance' => 1,
                'customer' => 'Customer B',
                'pm_maintenance' => 7,
            ],
        ]);

        DB::table('m_customers')->insert([
            ['company_id' => 10, 'name' => 'Customer A', 'status' => 1],
            ['company_id' => 20, 'name' => 'Customer B', 'status' => 1],
        ]);

        DB::table('project_top_maintenance')->insert([
            ['id' => 1, 'company_id' => 10, 'project_id' => 1, 'status' => 'paid'],
            ['id' => 2, 'company_id' => 20, 'project_id' => 1, 'status' => 'paid'],
        ]);

        $companyContext = Mockery::mock(CompanyContext::class);
        $companyContext->shouldReceive('getActiveCompanyId')->once()->andReturn(10);
        $this->app->instance(CompanyContext::class, $companyContext);

        $view = app(ProjectController::class)->maintenance(Request::create('/project/maintenance'));
        $data = $view->getData();

        $this->assertSame(1, $data['projects']->total());
        $this->assertSame('Project Company A', $data['projects']->items()[0]->nama_project);
        $this->assertSame(1, (int) $data['projects']->items()[0]->total_paid);
        $this->assertSame(['Customer A'], $data['listCustomer']->values()->all());
        $this->assertSame(['2026'], $data['listTahun']->map(fn ($year) => (string) $year)->all());
        $this->assertSame(1, $data['pmProjectCounts']->first()->total_projects);
    }
}
