<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProjectPermissionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
    }

    public function test_project_permission_migration_maps_existing_roles(): void
    {
        $oldPermissions = [
            'view-project',
            'maintenance-project',
            'create-project',
            'monitoring-laporan-upload-laporan',
        ];

        foreach ($oldPermissions as $name) {
            DB::table('permissions')->insert([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $pmRoleId = DB::table('roles')->insertGetId([
            'name' => 'PM',
            'guard_name' => 'web',
        ]);

        $permissionIds = DB::table('permissions')->pluck('id', 'name');
        foreach ($oldPermissions as $name) {
            DB::table('role_has_permissions')->insert([
                'permission_id' => $permissionIds[$name],
                'role_id' => $pmRoleId,
            ]);
        }

        $superAdminRoleId = DB::table('roles')->insertGetId([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);

        $migration = require database_path(
            'migrations/2026_12_24_000002_add_project_submenu_permissions.php'
        );
        $migration->up();

        $pmPermissions = DB::table('role_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('role_has_permissions.role_id', $pmRoleId)
            ->pluck('permissions.name')
            ->all();

        foreach ([
            'menu-project',
            'edit-project',
            'edit-maintenance-project',
            'view-monitoring-laporan',
            'edit-monitoring-laporan',
            'view-monitoring-ba',
            'edit-monitoring-ba',
        ] as $permission) {
            $this->assertContains($permission, $pmPermissions);
        }

        $superAdminPermissions = DB::table('role_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->where('role_has_permissions.role_id', $superAdminRoleId)
            ->pluck('permissions.name')
            ->all();

        foreach ([
            'menu-project',
            'edit-project',
            'edit-maintenance-project',
            'view-monitoring-laporan',
            'edit-monitoring-laporan',
            'view-monitoring-ba',
            'edit-monitoring-ba',
        ] as $permission) {
            $this->assertContains($permission, $superAdminPermissions);
        }
    }

    public function test_project_routes_apply_view_and_edit_permissions(): void
    {
        $routes = app('router')->getRoutes();

        $expectations = [
            'project.index' => 'permission:view-project|edit-project',
            'project.create' => 'permission:create-project',
            'project.maintenance' => 'permission:maintenance-project|edit-maintenance-project',
            'project.maintenance.edit' => 'permission:edit-maintenance-project',
            'project.edit' => 'permission:edit-project',
            'project.update' => 'permission:edit-project|edit-maintenance-project',
            'project.report.monitoring' => 'permission:view-monitoring-laporan|edit-monitoring-laporan',
            'project.report.monitoring.update' => 'permission:edit-monitoring-laporan',
            'project.ba.monitoring' => 'permission:view-monitoring-ba|edit-monitoring-ba',
            'project.ba.monitoring.update' => 'permission:edit-monitoring-ba',
            'project.ba.monitoring.signers.update' => 'permission:edit-monitoring-ba',
        ];

        foreach ($expectations as $routeName => $middleware) {
            $route = $routes->getByName($routeName);
            $this->assertNotNull($route, "Route {$routeName} tidak ditemukan.");
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware(),
                "Route {$routeName} tidak memiliki middleware {$middleware}."
            );
        }
    }
}
