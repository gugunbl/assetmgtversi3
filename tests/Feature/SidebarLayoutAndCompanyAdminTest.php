<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SidebarLayoutAndCompanyAdminTest extends TestCase
{
    protected Company $isdu;
    protected Company $smas;
    protected User $platformAdmin;
    protected User $companyAdminSmas;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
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
            $table->string('profile_photo')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('id_project')->nullable();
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

        Schema::create('permissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });

        $this->isdu = Company::create([
            'name' => 'Info Solusindo Data Utama',
            'code' => 'ISDU',
            'slug' => 'isdu',
            'is_active' => true,
        ]);

        $this->smas = Company::create([
            'name' => 'PT. Sinergi Multi Adi Solusi',
            'code' => 'SMAS',
            'slug' => 'smas',
            'is_active' => true,
        ]);

        $this->platformAdmin = User::create([
            'name' => 'Admin',
            'email' => 'admin@email.com',
            'email_verified_at' => now(),
            'password' => 'secret',
            'status' => 1,
        ]);
        $this->platformAdmin->setRelation('roles', collect([(object) ['name' => 'super-admin']]));

        $this->companyAdminSmas = User::create([
            'name' => 'Admin SMAS',
            'email' => 'smas@email.com',
            'email_verified_at' => now(),
            'password' => 'secret',
            'status' => 1,
        ]);
        $this->companyAdminSmas->setRelation('roles', collect([(object) ['name' => 'super-admin']]));
        $this->smas->users()->attach($this->companyAdminSmas->id, ['role' => 'super-admin', 'is_active' => true]);
    }

    public function test_navbar_renders_toggle_button_and_bottom_profile_logout_with_long_company_name(): void
    {
        $this->actingAs($this->platformAdmin);

        $html = view('includes.navbar', [
            'currentCompany' => $this->isdu,
        ])->render();

        $this->assertStringContainsString('Info Solusindo Data Utama', $html);
        $this->assertStringContainsString('data-sidebar-toggle', $html);
        $this->assertStringContainsString('app-sidenav-scroll', $html);
        $this->assertStringContainsString('app-sidenav-footer', $html);
        $this->assertStringContainsString(route('profile.edit', $this->platformAdmin), $html);
        $this->assertStringContainsString(route('logout'), $html);
        $this->assertStringNotContainsString('Dokumen Masuk dan Keluar Gudang', $html);
        $this->assertStringNotContainsString('Monitoring Perangkat Warehouse', $html);
    }

    public function test_header_renders_company_switcher_without_duplicate_profile_dropdown(): void
    {
        $this->actingAs($this->platformAdmin);

        $html = view('includes.header', [
            'currentCompany' => $this->isdu,
            'userCompanies' => collect([$this->isdu, $this->smas]),
        ])->render();

        $this->assertStringContainsString('Info Solusindo Data Utama', $html);
        $this->assertStringContainsString(route('companies.switch'), $html);
        $this->assertStringNotContainsString('My profile', $html);
        $this->assertStringNotContainsString('logout-form', $html);
    }

    public function test_company_admin_cannot_access_platform_company_management(): void
    {
        $this->actingAs($this->companyAdminSmas)
            ->withSession(['active_company_id' => $this->smas->id]);

        $response = $this->get(route('companies.index'));
        $response->assertStatus(403);
    }
}
