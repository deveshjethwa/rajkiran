<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()->staffMembers()
            ->withCount(['assignedOrders as open_orders_count' => fn ($q) => $q->open()])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('email', 'like', '%'.$request->string('q').'%')))
            ->orderByRaw("case role when 'super_admin' then 0 when 'admin' then 1 else 2 end")->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.staff.index', ['users' => $users]);
    }

    public function create(Request $request): View
    {
        return view('admin.staff.form', ['user' => new User(['role' => Role::Staff, 'is_active' => true, 'permissions' => []]), 'roles' => $this->roles($request->user()), 'permissions' => Permission::options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        User::query()->create($data);

        return redirect()->route('admin.staff.index')->with('success', 'Team member created.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->guard($request->user(), $user);

        return view('admin.staff.form', ['user' => $user, 'roles' => $this->roles($request->user()), 'permissions' => Permission::options()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guard($request->user(), $user);
        $data = $this->validated($request, $user);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($user->is($request->user())) {
            $data['role'] = $user->role;
            $data['is_active'] = true;
        }

        $user->update($data);

        return redirect()->route('admin.staff.index')->with('success', 'Team member updated.');
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->guard($request->user(), $user);

        if ($user->is($request->user())) {
            return $this->fail($request, 'You cannot delete your own account.');
        }

        if ($user->assignedOrders()->open()->exists()) {
            return $this->fail($request, 'Reassign this person\'s open orders before deleting, or deactivate the account instead.');
        }

        $user->delete();

        return $this->done($request, 'Team member deleted.', route('admin.staff.index'));
    }

    /**
     * Admins can manage staff; only super admins can manage admins.
     */
    protected function guard(User $actor, User $target): void
    {
        abort_if($target->isCustomer(), 404);
        abort_if($target->isAdmin() && ! $actor->isSuperAdmin() && ! $actor->is($target), 403, 'Only a super admin can manage admin accounts.');
    }

    /**
     * @return array<string, string>
     */
    protected function roles(User $actor): array
    {
        $roles = [Role::Staff->value => Role::Staff->label()];

        if ($actor->isSuperAdmin()) {
            $roles[Role::Admin->value] = Role::Admin->label();
            $roles[Role::SuperAdmin->value] = Role::SuperAdmin->label();
        }

        return $roles;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20'],
            'designation' => ['nullable', 'string', 'max:80'],
            'role' => ['required', Rule::in(array_keys($this->roles($request->user())))],
            'password' => [$user ? 'nullable' : 'required', Password::defaults()],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::enum(Permission::class)],
        ]);

        $data['permissions'] = $data['role'] === Role::Staff->value ? array_values($data['permissions'] ?? []) : [];
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
