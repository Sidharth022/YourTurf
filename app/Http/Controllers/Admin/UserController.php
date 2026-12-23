<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\Owner;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('owner')->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $users = $query->paginate(12)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $validated['role'],
                'is_active' => $request->boolean('is_active', true),
                'email_verified_at' => now(),
                'password' => Hash::make($validated['password']),
            ]);

            if ($user->isOwner()) {
                $baseSlug = Str::slug($validated['business_name']);
                $slug = $baseSlug ?: 'owner-' . $user->id;
                $counter = 1;
                while (Owner::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = ($baseSlug ?: 'owner') . '-' . $counter++;
                }

                Owner::create([
                    'user_id' => $user->id,
                    'business_name' => $validated['business_name'],
                    'slug' => $slug,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'city' => $validated['city'] ?? null,
                    'state' => $validated['state'] ?? null,
                    'status' => $user->is_active ? 'active' : 'suspended',
                    'verification_fee_paid' => true,
                ]);
            }

            return $user;
        });

        activity_log('admin.user.created', "Admin created user {$user->name} ({$user->role})", $user);

        return redirect()->route('admin.users.index')
            ->with('success', "User {$user->name} created successfully.");
    }

    public function show(User $user): View
    {
        $user->load('owner');
        $logs = ActivityLog::where('user_id', $user->id)->latest('id')->limit(15)->get();

        return view('admin.users.show', compact('user', 'logs'));
    }

    public function edit(User $user): View
    {
        $user->load('owner');

        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request, $user): void {
            $data = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => $validated['role'],
                'is_active' => $request->boolean('is_active'),
            ];

            if (! empty($validated['password'])) {
                $data['password'] = Hash::make($validated['password']);
            }

            $user->update($data);

            if ($user->isOwner() && ! empty($validated['business_name'])) {
                $owner = $user->owner;
                if ($owner) {
                    $owner->update([
                        'business_name' => $validated['business_name'],
                        'city' => $validated['city'] ?? $owner->city,
                        'state' => $validated['state'] ?? $owner->state,
                    ]);
                } else {
                    Owner::create([
                        'user_id' => $user->id,
                        'business_name' => $validated['business_name'],
                        'slug' => Str::slug($validated['business_name']) . '-' . $user->id,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'city' => $validated['city'] ?? null,
                        'state' => $validated['state'] ?? null,
                        'status' => 'active',
                        'verification_fee_paid' => true,
                    ]);
                }
            }
        });

        activity_log('admin.user.updated', "Admin updated user {$user->name}", $user);

        return redirect()->route('admin.users.show', $user)
            ->with('success', "User {$user->name} updated successfully.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own admin account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        if ($user->owner) {
            $user->owner->update(['status' => $user->is_active ? 'active' : 'suspended']);
        }

        $state = $user->is_active ? 'activated' : 'deactivated';
        activity_log('admin.user.status', "Admin {$state} user {$user->name}", $user);

        return back()->with('success', "User {$user->name} has been {$state}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own admin account.');
        }

        $name = $user->name;
        $user->delete();

        activity_log('admin.user.deleted', "Admin soft-deleted user {$name}", $user);

        return redirect()->route('admin.users.index')
            ->with('success', "User {$name} moved to trash.");
    }
}
