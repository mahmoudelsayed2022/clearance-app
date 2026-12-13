<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\User;
use App\Services\UserService;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin screens for user accounts. The whole controller sits behind the
 * "users.manage" permission (see routes/web.php).
 */
class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(Access::roles())],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $users = User::query()
            ->with('roles:id,name')
            ->search($filters['q'] ?? null)
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->role($role))
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Access::roles(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', ['user' => new User(['is_active' => true]), 'roles' => Access::roles()]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->validated());

        return redirect()->route('admin.users.index')->with('success', __('User :name created.', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user, 'roles' => Access::roles()]);
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($user, $request->validated(), $request->user());

        return redirect()->route('admin.users.index')->with('success', __('User :name updated.', ['name' => $user->name]));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $active = ! $user->is_active;
        $this->users->setActive($user, $active, $request->user());

        return back()->with('success', $active ? __(':name activated.', ['name' => $user->name]) : __(':name deactivated.', ['name' => $user->name]));
    }
}
