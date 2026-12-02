<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PostLoginCompanySelectionTest extends TestCase
{
    protected Company $company1;
    protected Company $company2;
    protected User $superAdmin;
    protected User $multiCompanyUser;
    protected User $singleCompanyUser;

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
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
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

        $this->company1 = Company::create([
            'name' => 'Info Solusindo Data Utama',
            'code' => 'ISDU',
            'slug' => 'isdu',
            'is_active' => true,
        ]);

        $this->company2 = Company::create([
            'name' => 'PT Solusi Mitra Adi Sarana',
            'code' => 'SMAS',
            'slug' => 'smas',
            'is_active' => true,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@email.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
            'status' => 1,
        ]);
        $this->superAdmin->setRelation('roles', collect([(object) ['name' => 'super-admin']]));

        $this->multiCompanyUser = User::create([
            'name' => 'Multi User',
            'email' => 'multi@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
            'status' => 1,
        ]);
        $this->multiCompanyUser->setRelation('roles', collect([(object) ['name' => 'PM']]));
        $this->company1->users()->attach($this->multiCompanyUser->id, ['role' => 'member', 'is_active' => true]);
        $this->company2->users()->attach($this->multiCompanyUser->id, ['role' => 'member', 'is_active' => true]);

        $this->singleCompanyUser = User::create([
            'name' => 'Single User',
            'email' => 'single@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
            'status' => 1,
        ]);
        $this->singleCompanyUser->setRelation('roles', collect([(object) ['name' => 'PM']]));
        $this->company2->users()->attach($this->singleCompanyUser->id, ['role' => 'member', 'is_active' => true]);
    }

    public function test_user_without_session_is_redirected_to_select_company_screen(): void
    {
        $this->actingAs($this->multiCompanyUser);

        // Attempt to access /home without active company chosen
        $response = $this->get('/home');
        $response->assertRedirect(route('companies.select'));
    }

    public function test_select_company_screen_renders_options(): void
    {
        $this->actingAs($this->multiCompanyUser);

        $response = $this->get(route('companies.select'));
        $response->assertStatus(200);
        $response->assertSee('Pilih Company / Tenant');
        $response->assertSee('Info Solusindo Data Utama');
        $response->assertSee('PT Solusi Mitra Adi Sarana');
    }

    public function test_selecting_company_sets_session_and_redirects_to_home(): void
    {
        $this->actingAs($this->multiCompanyUser);

        $response = $this->post(route('companies.switch'), [
            'company_id' => $this->company2->id,
            'redirect_to' => '/home',
        ]);

        $response->assertRedirect('/home');
        $this->assertEquals($this->company2->id, session('active_company_id'));
    }

    public function test_single_company_user_is_auto_assigned_on_select_screen(): void
    {
        $this->actingAs($this->singleCompanyUser);

        $response = $this->get(route('companies.select'));
        $this->assertEquals($this->company2->id, session('active_company_id'));

        $selectScreenResponse = $this->get(route('companies.select'));
        $selectScreenResponse->assertOk();
        $selectScreenResponse->assertSee('Pilih Company / Tenant');
    }
}
