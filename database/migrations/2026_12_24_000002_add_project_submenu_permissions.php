<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private array $newPermissions = [
        'menu-project',
        'edit-project',
        'edit-maintenance-project',
        'view-monitoring-laporan',
        'edit-monitoring-laporan',
        'view-monitoring-ba',
        'edit-monitoring-ba',
    ];

    public function up(): void
    {
        $now = now();

        foreach ($this->newPermissions as $name) {
            $exists = DB::table('permissions')
                ->where('name', $name)
                ->where('guard_name', 'web')
                ->exists();

            if (!$exists) {
                DB::table('permissions')->insert([
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $permissionIds = DB::table('permissions')
            ->whereIn('name', array_merge($this->newPermissions, [
                'view-project',
                'maintenance-project',
                'create-project',
                'monitoring-laporan-upload-laporan',
            ]))
            ->where('guard_name', 'web')
            ->pluck('id', 'name');

        $roles = DB::table('roles')->get();
        foreach ($roles as $role) {
            $current = DB::table('role_has_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->where('role_has_permissions.role_id', $role->id)
                ->pluck('permissions.name')
                ->all();

            $grants = $role->name === 'super-admin'
                ? $this->newPermissions
                : $this->grantsFor($current);

            foreach (array_unique($grants) as $permission) {
                if (!isset($permissionIds[$permission])) {
                    continue;
                }

                DB::table('role_has_permissions')->insertOrIgnore([
                    'role_id' => $role->id,
                    'permission_id' => $permissionIds[$permission],
                ]);
            }
        }

        $directAssignments = DB::table('model_has_permissions as mp')
            ->join('permissions as p', 'p.id', '=', 'mp.permission_id')
            ->select('mp.model_type', 'mp.model_id', 'p.name')
            ->get()
            ->groupBy(function ($row) {
                return $row->model_type . '|' . $row->model_id;
            });

        foreach ($directAssignments as $rows) {
            $first = $rows->first();
            $grants = $this->grantsFor($rows->pluck('name')->all());

            foreach (array_unique($grants) as $permission) {
                if (!isset($permissionIds[$permission])) {
                    continue;
                }

                DB::table('model_has_permissions')->insertOrIgnore([
                    'model_type' => $first->model_type,
                    'model_id' => $first->model_id,
                    'permission_id' => $permissionIds[$permission],
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('name', $this->newPermissions)
            ->where('guard_name', 'web')
            ->pluck('id');

        if ($permissionIds->isNotEmpty()) {
            DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function grantsFor(array $current): array
    {
        $permissions = array_flip($current);
        $grants = [];

        $hasProjectAccess = isset($permissions['view-project'])
            || isset($permissions['maintenance-project'])
            || isset($permissions['create-project'])
            || isset($permissions['monitoring-laporan-upload-laporan']);

        if ($hasProjectAccess) {
            $grants[] = 'menu-project';
        }

        if (isset($permissions['view-project'])) {
            $grants[] = 'edit-project';
            $grants[] = 'view-monitoring-laporan';
            $grants[] = 'view-monitoring-ba';
            $grants[] = 'edit-monitoring-ba';
        }

        if (isset($permissions['maintenance-project'])) {
            $grants[] = 'edit-maintenance-project';
        }

        if (isset($permissions['monitoring-laporan-upload-laporan'])) {
            $grants[] = 'view-monitoring-laporan';
            $grants[] = 'edit-monitoring-laporan';
            $grants[] = 'view-monitoring-ba';
            $grants[] = 'edit-monitoring-ba';
        }

        return array_values(array_unique($grants));
    }
};
