<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\RolePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RolePermissionController extends Controller
{
    public function index(): View
    {
        $permissionsByModule = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');

        $assigned = RolePermission::all()
            ->groupBy('role')
            ->map(fn ($items) => $items->pluck('permission_id')->all());

        $roles = ['admin', 'owner', 'customer'];

        return view('admin.roles.index', compact('permissionsByModule', 'assigned', 'roles'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['integer', 'exists:permissions,id'],
        ]);

        $matrix = $validated['permissions'] ?? [];

        DB::transaction(function () use ($matrix): void {
            foreach (['admin', 'owner', 'customer'] as $role) {
                // Keep admin role safe with full permissions if omitted, or store explicitly
                $permIds = $role === 'admin'
                    ? Permission::pluck('id')->all()
                    : ($matrix[$role] ?? []);

                RolePermission::where('role', $role)->delete();

                foreach ($permIds as $pid) {
                    RolePermission::create([
                        'role' => $role,
                        'permission_id' => $pid,
                    ]);
                }
            }
        });

        activity_log('admin.roles.updated', 'Updated Role & Module Permission Matrix');

        return back()->with('success', 'Role permissions matrix updated successfully.');
    }
}
