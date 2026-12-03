<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            'users' => ['view', 'create', 'edit', 'delete'],
            'roles' => ['view', 'edit'],
            'plans' => ['view', 'create', 'edit', 'delete'],
            'subscriptions' => ['view', 'assign', 'cancel'],
            'payment_gateway' => ['view', 'edit'],
            'transactions' => ['view', 'export'],
            'settings' => ['view', 'edit'],
            'activity_logs' => ['view'],
            'turfs' => ['view', 'create', 'edit', 'approve', 'delete'],
            'services' => ['view', 'create', 'edit', 'delete'],
            'bookings' => ['view', 'create', 'edit', 'cancel'],
            'analytics' => ['view', 'export'],
            'leads' => ['view', 'create', 'edit', 'convert'],
        ];

        $permissionIdsBySlug = [];

        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                $slug = $module . '.' . $action;
                $perm = Permission::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'module' => $module,
                        'action' => $action,
                        'label' => ucfirst($action) . ' ' . ucfirst(str_replace('_', ' ', $module)),
                    ]
                );
                $permissionIdsBySlug[$slug] = $perm->id;
            }
        }

        $defaults = [
            'admin' => array_keys($permissionIdsBySlug),
            'owner' => [
                'turfs.view', 'turfs.create', 'turfs.edit',
                'services.view', 'services.create', 'services.edit', 'services.delete',
                'bookings.view', 'bookings.create', 'bookings.edit', 'bookings.cancel',
                'analytics.view', 'analytics.export',
                'leads.view', 'leads.create', 'leads.edit', 'leads.convert',
            ],
            'customer' => [
                'turfs.view',
                'bookings.view', 'bookings.create', 'bookings.cancel',
            ],
        ];

        foreach ($defaults as $role => $slugs) {
            foreach ($slugs as $slug) {
                if (! isset($permissionIdsBySlug[$slug])) {
                    continue;
                }
                RolePermission::firstOrCreate([
                    'role' => $role,
                    'permission_id' => $permissionIdsBySlug[$slug],
                ]);
            }
        }
    }
}
