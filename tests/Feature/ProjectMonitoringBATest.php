<?php

namespace Tests\Feature;

use App\Http\Controllers\ProjectController;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProjectMonitoringBATest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('m_project_manager', function (Blueprint $table) {
            $table->increments('id_pm');
            $table->string('nama_pm');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('m_project', function (Blueprint $table) {
            $table->increments('id_project');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('nama_project');
            $table->string('nomor_spk')->nullable();
            $table->string('customer')->nullable();
            $table->unsignedBigInteger('pm_maintenance')->nullable();
            $table->unsignedBigInteger('status_maintenance')->nullable();
            $table->date('tanggal_mulai_maintenance')->nullable();
            $table->date('tanggal_akhir_maintenance')->nullable();
            $table->integer('top_maintenance_signer_total')->default(0);
            $table->text('top_maintenance_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('project_top_maintenance', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('project_id');
            $table->integer('top_ke')->nullable();
            $table->date('periode_start')->nullable();
            $table->date('periode_end')->nullable();
            $table->string('status')->default('planned');
            $table->text('keterangan')->nullable();
            $table->text('signers')->nullable();
            $table->text('uploaded_file')->nullable();
            $table->string('uploaded_disk')->nullable();
            $table->string('uploaded_original_name')->nullable();
            $table->timestamp('uploaded_at')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });

        Schema::create('project_top_maintenance_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_top_maintenance_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('project_top_maintenance_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_top_maintenance_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('old_status')->nullable();
            $table->string('new_status')->nullable();
            $table->timestamps();
        });

        Schema::create('project_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        $user = new class {
            public $id = 99;

            public function can($ability)
            {
                return true;
            }
        };
        Auth::shouldReceive('user')->andReturn($user);

        DB::table('m_project_manager')->insert([
            'id_pm' => 1,
            'nama_pm' => 'PM Test',
            'status' => 1,
            'user_id' => 2,
        ]);

        DB::table('m_project')->insert([
            [
                'id_project' => 1,
                'nama_project' => 'Project Aktif Dengan BA',
                'nomor_spk' => 'SPK-1',
                'pm_maintenance' => 1,
                'status_maintenance' => 1,
            ],
            [
                'id_project' => 2,
                'nama_project' => 'Project Aktif Tanpa BA',
                'nomor_spk' => 'SPK-2',
                'pm_maintenance' => 1,
                'status_maintenance' => 1,
            ],
            [
                'id_project' => 3,
                'nama_project' => 'Project Maintenance Nonaktif',
                'nomor_spk' => 'SPK-3',
                'pm_maintenance' => 1,
                'status_maintenance' => 0,
            ],
        ]);

        $past = Carbon::today()->subMonth()->toDateString();
        $future = Carbon::today()->addMonth()->toDateString();

        DB::table('project_top_maintenance')->insert([
            ['id' => 1, 'project_id' => 1, 'top_ke' => 1, 'periode_start' => $past, 'periode_end' => $past, 'status' => 'paid'],
            ['id' => 2, 'project_id' => 1, 'top_ke' => 2, 'periode_start' => $past, 'periode_end' => $past, 'status' => 'planned'],
            ['id' => 3, 'project_id' => 1, 'top_ke' => 3, 'periode_start' => $past, 'periode_end' => $past, 'status' => 'submitted'],
            ['id' => 4, 'project_id' => 1, 'top_ke' => 4, 'periode_start' => $past, 'periode_end' => $past, 'status' => 'revision'],
            ['id' => 5, 'project_id' => 1, 'top_ke' => 5, 'periode_start' => $past, 'periode_end' => $past, 'status' => 'wait_reporting'],
            ['id' => 6, 'project_id' => 1, 'top_ke' => 6, 'periode_start' => $past, 'periode_end' => $past, 'status' => 'wait_reporting'],
            ['id' => 7, 'project_id' => 1, 'top_ke' => 7, 'periode_start' => $future, 'periode_end' => $future, 'status' => 'wait_reporting'],
            ['id' => 8, 'project_id' => 1, 'top_ke' => 8, 'periode_start' => $future, 'periode_end' => $future, 'status' => 'wait_reporting'],
            ['id' => 9, 'project_id' => 1, 'top_ke' => 9, 'periode_start' => $future, 'periode_end' => $future, 'status' => 'wait_reporting'],
            ['id' => 10, 'project_id' => 1, 'top_ke' => 10, 'periode_start' => $future, 'periode_end' => $future, 'status' => 'wait_reporting'],
            ['id' => 11, 'project_id' => 3, 'top_ke' => 1, 'periode_start' => $past, 'periode_end' => $past, 'status' => 'paid'],
        ]);
    }

    public function test_monitoring_ba_uses_active_maintenance_projects_and_new_kpi_definitions(): void
    {
        $response = app(ProjectController::class)->monitoringBA(
            Request::create('/project/monitoring-ba', 'GET')
        );
        $data = $response->getData();

        $this->assertSame(2, $data['kpi']['total_projects']);
        $this->assertSame(9, $data['kpi']['total_ba']);
        $this->assertSame(10, $data['kpi']['total_registered_ba']);
        $this->assertSame(1, $data['kpi']['selesai']);
        $this->assertSame(2, $data['kpi']['berjalan']);
        $this->assertSame(3, $data['kpi']['overdue']);
        $this->assertSame(10, $data['kpi']['selesai_pct']);
        $this->assertSame(20, $data['kpi']['berjalan_pct']);
        $this->assertSame(30, $data['kpi']['overdue_pct']);
        $this->assertArrayNotHasKey('waiting_signer', $data['kpi']);

        $this->assertSame(2, $data['filterCounts']['all']);
        $this->assertSame(1, $data['filterCounts']['attention']);
        $this->assertSame(1, $data['filterCounts']['overdue']);

        $projects = $data['numberedProjects']->keyBy('id');
        $active = $projects->get(1);
        $withoutBa = $projects->get(2);

        $this->assertNotNull($active);
        $this->assertNotNull($withoutBa);
        $this->assertNull($projects->get(3));

        $this->assertSame(10, $active['total_ba']);
        $this->assertSame(9, $active['unpaid_ba_count']);
        $this->assertSame([
            'planned' => 1,
            'wait_reporting' => 6,
            'submitted' => 1,
            'revision' => 1,
            'paid' => 1,
        ], $active['status_counts']);
        $this->assertSame(3, $active['overdue_count']);
        $this->assertSame(2, $active['berjalan_count']);
        $this->assertTrue($active['has_overdue']);
        $this->assertSame('attention', $active['health_key']);

        $this->assertSame(0, $withoutBa['total_ba']);
        $this->assertSame(0, $withoutBa['unpaid_ba_count']);
        $this->assertSame('in_progress', $withoutBa['health_key']);

        $waitReporting = collect($active['bas'])->firstWhere('status', 'wait_reporting');
        $this->assertNotNull($waitReporting);
        $this->assertSame('Wait Reporting', $waitReporting['status_label']);
    }
}
