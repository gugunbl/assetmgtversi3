<?php

namespace Tests\Feature;

use App\Http\Controllers\ProjectController;
use App\Project;
use App\Services\NextcloudWebDav;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class ProjectNextcloudFolderLockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.project_report_disk' => 'nextcloud',
        ]);

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('settings')->nullable();
            $table->unsignedBigInteger('current_nextcloud_integration_id')->nullable();
            $table->timestamps();
        });

        Schema::create('m_project', function (Blueprint $table) {
            $table->increments('id_project');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->integer('tahun')->nullable();
            $table->string('nama_project');
            $table->string('nomor_spk')->nullable();
            $table->date('tanggal_spk')->nullable();
            $table->unsignedBigInteger('status_implementation')->nullable();
            $table->unsignedBigInteger('status_maintenance')->nullable();
            $table->string('customer')->nullable();
            $table->unsignedBigInteger('category')->nullable();
            $table->unsignedBigInteger('pm_implementasi')->nullable();
            $table->unsignedBigInteger('pm_maintenance')->nullable();
            $table->string('sales')->nullable();
            $table->string('link_dokumen')->nullable();
            $table->boolean('nextcloud_folder_created')->default(false);
            $table->timestamp('nextcloud_folder_created_at')->nullable();
            $table->text('keterangan')->nullable();
            $table->date('tanggal_kom')->nullable();
            $table->date('tanggal_akhir_implementasi')->nullable();
            $table->date('tanggal_mulai_maintenance')->nullable();
            $table->date('tanggal_akhir_maintenance')->nullable();
            $table->string('tipe_maintenance')->nullable();
            $table->integer('top_impl_total')->default(0);
            $table->integer('top_maintenance_total')->default(1);
            $table->integer('top_maintenance_signer_total')->default(0);
            $table->text('top_maintenance_notes')->nullable();
            $table->integer('project_report_total')->default(0);
            $table->string('project_report_period_type')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('nextcloud_root')->nullable();
            $table->unsignedBigInteger('nextcloud_integration_id')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('category_name');
            $table->tinyInteger('status')->default(1);
        });

        Schema::create('m_status', function (Blueprint $table) {
            $table->increments('id_status');
            $table->string('nama_status');
            $table->tinyInteger('is_type')->default(1);
        });

        Schema::create('m_project_manager', function (Blueprint $table) {
            $table->increments('id_pm');
            $table->string('nama_pm');
            $table->tinyInteger('status')->default(1);
        });

        Schema::create('m_customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->tinyInteger('status')->default(1);
        });

        Schema::create('m_sales', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->tinyInteger('status')->default(1);
        });

        Schema::create('m_team_supports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->tinyInteger('status')->default(1);
        });

        Schema::create('project_team_support', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('team_support_id');
            $table->timestamps();
        });

        Schema::create('project_top_implementasi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->integer('top_ke');
            $table->date('tanggal_top')->nullable();
            $table->string('status')->nullable();
            $table->string('berita_acara')->nullable();
            $table->timestamps();
        });

        Schema::create('project_top_maintenance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->integer('top_ke');
            $table->string('status')->nullable();
            $table->text('signers')->nullable();
            $table->timestamps();
        });

        Schema::create('project_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->integer('report_ke');
            $table->date('periode_start')->nullable();
            $table->date('periode_end')->nullable();
            $table->date('submission_date')->nullable();
            $table->string('status')->default('open');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        DB::table('categories')->insert(['id' => 1, 'category_name' => 'Infra', 'status' => 1]);
        DB::table('m_status')->insert(['id_status' => 1, 'nama_status' => 'Active', 'is_type' => 1]);
        DB::table('m_project_manager')->insert(['id_pm' => 1, 'nama_pm' => 'PM Test', 'status' => 1]);

        $user = new class {
            public function canEditProject($project)
            {
                return true;
            }

            public function can($ability)
            {
                return true;
            }

            public function canAny($abilities)
            {
                return true;
            }
        };
        Auth::shouldReceive('user')->andReturn($user);
        Auth::shouldReceive('id')->andReturn(1);
    }

    public function test_store_sets_nextcloud_folder_created_flag_when_folder_creation_succeeds(): void
    {
        $nextcloud = Mockery::mock(NextcloudWebDav::class);
        $nextcloud->shouldReceive('projectFolderExists')
            ->once()
            ->with(Mockery::type(Project::class))
            ->andReturn(false);
        $nextcloud->shouldReceive('ensureProjectFolders')->once()->with(Mockery::type(Project::class));
        $this->app->instance(NextcloudWebDav::class, $nextcloud);

        $request = Request::create('/project', 'POST', [
            'tanggal_spk' => '2026-12-01',
            'nama_project' => 'Project Flag Test',
            'nomor_spk' => 'SPK-001',
            'link_dokumen' => '2026_Flag_Test',
            'category' => 1,
            'status_implementation' => 1,
            'status_maintenance' => 1,
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
        ]);

        app(ProjectController::class)->store($request);

        $project = Project::where('link_dokumen', '2026_Flag_Test')->firstOrFail();
        $this->assertTrue((bool) $project->nextcloud_folder_created);
        $this->assertNotNull($project->nextcloud_folder_created_at);
    }

    public function test_store_rejects_folder_name_when_directory_already_exists_in_nextcloud(): void
    {
        $nextcloud = Mockery::mock(NextcloudWebDav::class);
        $nextcloud->shouldReceive('projectFolderExists')
            ->once()
            ->with(Mockery::type(Project::class))
            ->andReturn(true);
        $nextcloud->shouldNotReceive('ensureProjectFolders');
        $this->app->instance(NextcloudWebDav::class, $nextcloud);

        $request = Request::create('/project', 'POST', [
            'tanggal_spk' => '2026-12-01',
            'nama_project' => 'Project Duplicate Folder',
            'nomor_spk' => 'SPK-006',
            'link_dokumen' => '2026_Already_Exists',
            'category' => 1,
            'status_implementation' => 1,
            'status_maintenance' => 1,
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
        ]);

        try {
            app(ProjectController::class)->store($request);
            $this->fail('Expected a validation error for an already existing Nextcloud folder.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('link_dokumen', $e->errors());
        }

        $this->assertSame(0, Project::where('link_dokumen', '2026_Already_Exists')->count());
    }

    public function test_edit_disables_folder_input_when_directory_exists_in_nextcloud(): void
    {
        $project = Project::create([
            'nama_project' => 'Project Existing',
            'nomor_spk' => 'SPK-002',
            'tanggal_spk' => '2026-12-01',
            'category' => 1,
            'status_implementation' => 1,
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'link_dokumen' => '2026_Existing_Dir',
            'nextcloud_folder_created' => true,
        ]);

        $nextcloud = Mockery::mock(NextcloudWebDav::class);
        $nextcloud->shouldReceive('projectFolderExists')
            ->once()
            ->with(Mockery::on(fn ($p) => $p->id_project === $project->id_project))
            ->andReturn(true);
        $this->app->instance(NextcloudWebDav::class, $nextcloud);

        $view = app(ProjectController::class)->edit($project);
        $data = $view->getData();

        $this->assertTrue($data['nextcloudFolderExists']);
        $this->assertTrue($data['isNextcloudFolderLocked']);
    }

    public function test_edit_enables_folder_input_when_directory_does_not_exist_in_nextcloud(): void
    {
        $project = Project::create([
            'nama_project' => 'Project Missing Dir',
            'nomor_spk' => 'SPK-003',
            'tanggal_spk' => '2026-12-01',
            'category' => 1,
            'status_implementation' => 1,
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'link_dokumen' => '2026_Deleted_Dir',
            'nextcloud_folder_created' => true,
        ]);

        $nextcloud = Mockery::mock(NextcloudWebDav::class);
        $nextcloud->shouldReceive('projectFolderExists')
            ->once()
            ->with(Mockery::on(fn ($p) => $p->id_project === $project->id_project))
            ->andReturn(false);
        $this->app->instance(NextcloudWebDav::class, $nextcloud);

        $view = app(ProjectController::class)->edit($project);
        $data = $view->getData();

        $this->assertFalse($data['nextcloudFolderExists']);
        $this->assertFalse($data['isNextcloudFolderLocked']);
    }

    public function test_update_rejects_new_folder_name_when_already_exists_in_nextcloud(): void
    {
        $project = Project::create([
            'nama_project' => 'Project Add Dir',
            'nomor_spk' => 'SPK-004',
            'tanggal_spk' => '2026-12-01',
            'category' => 1,
            'status_implementation' => 1,
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'link_dokumen' => null,
            'nextcloud_folder_created' => false,
        ]);

        $nextcloud = Mockery::mock(NextcloudWebDav::class);
        $nextcloud->shouldReceive('projectFolderExists')
            ->once()
            ->with(Mockery::type(Project::class), '2026_Already_Taken')
            ->andReturn(true);
        $nextcloud->shouldNotReceive('ensureProjectFolders');
        $this->app->instance(NextcloudWebDav::class, $nextcloud);

        $request = Request::create('/project/' . $project->id_project, 'PUT', [
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'nama_project' => 'Project Add Dir',
            'nomor_spk' => 'SPK-004',
            'tanggal_spk' => '2026-12-01',
            'tanggal_mulai_maintenance' => '2026-12-01',
            'tanggal_akhir_maintenance' => '2027-12-01',
            'link_dokumen' => '2026_Already_Taken',
            'top_maintenance_total' => 1,
        ]);

        $response = app(ProjectController::class)->update($request, $project);

        $this->assertTrue($response->getSession()->has('errors'));
        $this->assertNull($project->fresh()->link_dokumen);
    }

    public function test_update_rejects_folder_change_when_current_folder_still_exists(): void
    {
        $project = Project::create([
            'nama_project' => 'Project Locked Dir',
            'nomor_spk' => 'SPK-007',
            'tanggal_spk' => '2026-12-01',
            'category' => 1,
            'status_implementation' => 1,
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'link_dokumen' => '2026_Current_Dir',
            'nextcloud_folder_created' => true,
        ]);

        $nextcloud = Mockery::mock(NextcloudWebDav::class);
        $nextcloud->shouldReceive('projectFolderExists')
            ->once()
            ->with(Mockery::type(Project::class), '2026_Current_Dir')
            ->andReturn(true);
        $nextcloud->shouldNotReceive('ensureProjectFolders');
        $this->app->instance(NextcloudWebDav::class, $nextcloud);

        $request = Request::create('/project/' . $project->id_project, 'PUT', [
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'nama_project' => 'Project Locked Dir',
            'nomor_spk' => 'SPK-007',
            'tanggal_spk' => '2026-12-01',
            'tanggal_mulai_maintenance' => '2026-12-01',
            'tanggal_akhir_maintenance' => '2027-12-01',
            'link_dokumen' => '2026_Other_Dir',
            'top_maintenance_total' => 1,
        ]);

        $response = app(ProjectController::class)->update($request, $project);

        $this->assertTrue($response->getSession()->has('errors'));
        $this->assertSame('2026_Current_Dir', $project->fresh()->link_dokumen);
    }

    public function test_update_creates_new_folder_and_sets_flag_when_available_in_nextcloud(): void
    {
        $project = Project::create([
            'nama_project' => 'Project Add Dir OK',
            'nomor_spk' => 'SPK-005',
            'tanggal_spk' => '2026-12-01',
            'category' => 1,
            'status_implementation' => 1,
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'link_dokumen' => null,
            'nextcloud_folder_created' => false,
        ]);

        $nextcloud = Mockery::mock(NextcloudWebDav::class);
        $nextcloud->shouldReceive('projectFolderExists')
            ->once()
            ->with(Mockery::type(Project::class), '2026_Brand_New_Dir')
            ->andReturn(false);
        $nextcloud->shouldReceive('ensureProjectFolders')
            ->once()
            ->with(Mockery::type(Project::class), '2026_Brand_New_Dir');
        $this->app->instance(NextcloudWebDav::class, $nextcloud);

        $request = Request::create('/project/' . $project->id_project, 'PUT', [
            'pm_implementasi' => 1,
            'pm_maintenance' => 1,
            'nama_project' => 'Project Add Dir OK',
            'nomor_spk' => 'SPK-005',
            'tanggal_spk' => '2026-12-01',
            'tanggal_mulai_maintenance' => '2026-12-01',
            'tanggal_akhir_maintenance' => '2027-12-01',
            'link_dokumen' => '2026_Brand_New_Dir',
            'top_maintenance_total' => 1,
        ]);

        app(ProjectController::class)->update($request, $project);

        $fresh = $project->fresh();
        $this->assertSame('2026_Brand_New_Dir', $fresh->link_dokumen);
        $this->assertTrue((bool) $fresh->nextcloud_folder_created);
        $this->assertNotNull($fresh->nextcloud_folder_created_at);
    }
}
