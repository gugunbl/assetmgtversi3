<?php

namespace Tests\Feature;

use App\Company;
use App\MCustomer;
use App\Project;
use App\Services\CompanyContext;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MultiCompanyIsolationTest extends TestCase
{
    protected Company $companyA;
    protected Company $companyB;
    protected User $superAdmin;
    protected User $userA;
    protected User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        // Build in-memory tables for SQLite testing
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->unsignedBigInteger('current_nextcloud_integration_id')->nullable();
            $table->timestamps();
        });

        Schema::create('company_nextcloud_integrations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('company_id');
            $table->text('webdav_url');
            $table->text('browser_url');
            $table->string('username', 255);
            $table->text('password');
            $table->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject', 'subject');
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
        });

        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role')->default('member');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('id_project')->nullable();
            $table->timestamps();
        });

        Schema::create('m_customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('name');
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::create('m_project', function (Blueprint $table) {
            $table->id('id_project');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('nama_project');
            $table->string('tahun')->nullable();
            $table->string('nomor_spk')->nullable();
            $table->tinyInteger('status_implementation')->default(1);
            $table->string('nextcloud_root')->nullable();
            $table->unsignedBigInteger('nextcloud_integration_id')->nullable();
            $table->timestamps();
        });

        // 1. Setup Company A (ISDU) and Company B (SMAS)
        $this->companyA = Company::create([
            'name' => 'Info Solusindo Data Utama',
            'code' => 'ISDU',
            'slug' => 'isdu',
            'is_active' => true,
        ]);

        $this->companyB = Company::create([
            'name' => 'SMAS Tenant',
            'code' => 'SMAS',
            'slug' => 'smas',
            'is_active' => true,
        ]);

        // 2. Setup Super Admin
        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@email.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
            'status' => 1,
        ]);
        $this->superAdmin->setRelation('roles', collect([(object) ['name' => 'super-admin']]));

        // 3. User A belongs only to Company A
        $this->userA = User::create([
            'name' => 'User Company A',
            'email' => 'usera@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
            'status' => 1,
        ]);
        $this->userA->setRelation('roles', collect([(object) ['name' => 'PM']]));
        $this->companyA->users()->attach($this->userA->id, ['role' => 'member', 'is_active' => true]);

        // 4. User B belongs only to Company B
        $this->userB = User::create([
            'name' => 'User Company B',
            'email' => 'userb@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
            'status' => 1,
        ]);
        $this->userB->setRelation('roles', collect([(object) ['name' => 'PM']]));
        $this->companyB->users()->attach($this->userB->id, ['role' => 'member', 'is_active' => true]);
    }

    public function test_user_a_only_sees_company_a_projects(): void
    {
        // Project in Company A
        Project::withoutGlobalScopes()->create([
            'nama_project' => 'Project Milik Company A',
            'tahun' => '2026',
            'nomor_spk' => 'SPK-A-1',
            'company_id' => $this->companyA->id,
            'status_implementation' => 1,
        ]);

        // Project in Company B
        Project::withoutGlobalScopes()->create([
            'nama_project' => 'Project Milik Company B',
            'tahun' => '2026',
            'nomor_spk' => 'SPK-B-1',
            'company_id' => $this->companyB->id,
            'status_implementation' => 1,
        ]);

        $this->actingAs($this->userA);
        app(CompanyContext::class)->reset();

        $activeContextId = app(CompanyContext::class)->getActiveCompanyId();
        $this->assertEquals($this->companyA->id, $activeContextId);

        $visibleProjects = Project::pluck('nama_project')->all();

        $this->assertContains('Project Milik Company A', $visibleProjects);
        $this->assertNotContains('Project Milik Company B', $visibleProjects);
    }

    public function test_user_b_only_sees_company_b_customers(): void
    {
        $customerA = MCustomer::withoutGlobalScopes()->create([
            'name' => 'Customer Company A',
            'status' => 'Aktif',
            'company_id' => $this->companyA->id,
        ]);

        $customerB = MCustomer::withoutGlobalScopes()->create([
            'name' => 'Customer Company B',
            'status' => 'Aktif',
            'company_id' => $this->companyB->id,
        ]);

        $this->actingAs($this->userB);
        app(CompanyContext::class)->reset();

        $activeContextId = app(CompanyContext::class)->getActiveCompanyId();
        $this->assertEquals($this->companyB->id, $activeContextId);

        $visibleCustomers = MCustomer::pluck('name')->all();

        $this->assertContains($customerB->name, $visibleCustomers);
        $this->assertNotContains($customerA->name, $visibleCustomers);
    }

    public function test_unauthorized_user_cannot_switch_to_another_company(): void
    {
        $this->actingAs($this->userA);
        app(CompanyContext::class)->reset();

        $response = $this->from('/home')->post(route('companies.switch'), [
            'company_id' => $this->companyB->id,
        ]);

        $response->assertRedirect('/home');
        $response->assertSessionHas('error');
        $this->assertEquals($this->companyA->id, app(CompanyContext::class)->getActiveCompanyId());
    }

    public function test_super_admin_can_switch_to_any_company(): void
    {
        $this->actingAs($this->superAdmin);
        app(CompanyContext::class)->reset();

        // Switch to Company B
        $response = $this->from('/home')->post(route('companies.switch'), [
            'company_id' => $this->companyB->id,
        ]);

        $response->assertRedirect('/home');
        $response->assertSessionHas('status');
        $this->assertEquals($this->companyB->id, app(CompanyContext::class)->getActiveCompanyId());

        // Switch back to Company A
        $response2 = $this->from('/home')->post(route('companies.switch'), [
            'company_id' => $this->companyA->id,
        ]);

        $response2->assertRedirect('/home');
        $response2->assertSessionHas('status');
        $this->assertEquals($this->companyA->id, app(CompanyContext::class)->getActiveCompanyId());
    }

    public function test_creating_model_automatically_attaches_active_company_id(): void
    {
        $this->actingAs($this->userB);
        app(CompanyContext::class)->reset();

        $customer = MCustomer::create([
            'name' => 'Customer Auto Tenant',
            'status' => 'Aktif',
        ]);

        $this->assertEquals($this->companyB->id, $customer->company_id);
    }
}
