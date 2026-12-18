<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $actor = $request->user();
        $query = User::with('role');

        // Admin cannot view or manage Super Admin accounts.
        if (! $actor->isSuperAdmin()) {
            $query->whereHas('role', fn ($q) => $q->where('slug', '!=', Role::SUPER_ADMIN));
        }

        // Search
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter role
        if ($role = $request->query('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $role));
        }

        // Filter status
        $status = $request->query('status');
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('is_active', $status === 'active');
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();
        $roles = $this->availableRolesFor($actor);

        return view('users.index', compact('users', 'roles', 'search', 'role', 'status'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        $roles = $this->availableRolesFor($request->user());

        return view('users.create', compact('roles'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data    = $request->validated();
        $newRole = Role::findOrFail($data['role_id']);

        $this->authorize('createWithRole', [User::class, $newRole]);

        DB::transaction(function () use ($data, $newRole, $request): void {
            $user = User::create($data);

            AuditLog::create([
                'user_id'     => $request->user()->id,
                'action'      => 'create_user',
                'module'      => 'users',
                'description' => "Created user #{$user->id} ({$user->email}) with role '{$newRole->slug}'.",
                'ip_address'  => $request->ip(),
            ]);
        });

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Display the specified user.
     */
    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load('role');

        return view('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(Request $request, User $user): View
    {
        $this->authorize('update', $user);

        $roles = $this->availableRolesFor($request->user());

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $actor = $request->user();
        $data  = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Prevent non-privileged users from setting active state or role_id directly.
        if (! $actor->isSuperAdmin() && ! $actor->isAdmin()) {
            unset($data['role_id'], $data['is_active']);
        }

        // Prevent users from deactivating their own account.
        if ($actor->id === $user->id && array_key_exists('is_active', $data) && ! $data['is_active']) {
            unset($data['is_active']);
        }

        $oldRoleId   = (int) $user->role_id;
        $oldRoleSlug = $user->role?->slug;
        $newRole     = null;

        if (isset($data['role_id']) && (int) $data['role_id'] !== $oldRoleId) {
            $newRole = Role::findOrFail($data['role_id']);
            $this->authorize('assignRole', [$user, $newRole]);
        }

        DB::transaction(function () use ($user, $data, $newRole, $oldRoleSlug, $actor, $request): void {
            $user->update($data);

            if ($newRole !== null) {
                AuditLog::create([
                    'user_id'     => $actor->id,
                    'action'      => 'change_role',
                    'module'      => 'users',
                    'description' => "Changed role of user #{$user->id} ({$user->email}) from '{$oldRoleSlug}' to '{$newRole->slug}'.",
                    'ip_address'  => $request->ip(),
                ]);
            }
        });

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil diubah.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        DB::transaction(function () use ($user, $request): void {
            AuditLog::create([
                'user_id'     => $request->user()->id,
                'action'      => 'delete_user',
                'module'      => 'users',
                'description' => "Soft-deleted user #{$user->id} ({$user->email}).",
                'ip_address'  => $request->ip(),
            ]);

            $user->delete();
        });

        return redirect()->route('users.index')->with('status', 'Pengguna berhasil dihapus.');
    }

    /**
     * Return roles assignable by the current actor.
     */
    protected function availableRolesFor(User $actor)
    {
        $query = Role::query();

        if (! $actor->isSuperAdmin()) {
            $query->where('slug', '!=', Role::SUPER_ADMIN);
        }

        return $query->orderBy('id')->get();
    }
}
