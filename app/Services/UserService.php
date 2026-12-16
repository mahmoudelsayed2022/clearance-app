<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creating and updating user accounts from the admin screens.
 *
 * Guards against locking the system out: an administrator cannot
 * deactivate themselves or drop their own admin role, and there must
 * always be at least one active System Administrator.
 */
class UserService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'employee_no' => $data['employee_no'] ?? null,
                'job_title' => $data['job_title'] ?? null,
                'password' => $data['password'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $user->syncRoles($data['roles'] ?? []);

            $this->audit->log('user.created', "Created user {$user->name} ({$user->email})", $user,
                new: $user->only(['name', 'email', 'employee_no', 'job_title', 'is_active']) + ['roles' => $data['roles'] ?? []]);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $roles = $data['roles'] ?? [];
            $active = (bool) ($data['is_active'] ?? true);

            $this->guardAgainstLockout($user, $actor, $roles, $active);
            $oldRoles = $user->getRoleNames()->sort()->values()->all();

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'employee_no' => $data['employee_no'] ?? null,
                'job_title' => $data['job_title'] ?? null,
                'is_active' => $active,
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $passwordChanged = ! empty($data['password']);
            $user->save();
            $user->syncRoles($roles);

            [$old, $new] = $this->audit->diff($user);
            $newRoles = collect($roles)->sort()->values()->all();
            if ($oldRoles !== $newRoles) {
                $old['roles'] = $oldRoles;
                $new['roles'] = $newRoles;
            }
            if ($passwordChanged) {
                $new['password'] = 'changed';
            }
            if ($new !== []) {
                $this->audit->log('user.updated', "Updated user {$user->name}", $user, $old, $new);
            }

            return $user;
        });
    }

    public function setActive(User $user, bool $active, User $actor): void
    {
        DB::transaction(function () use ($user, $active, $actor) {
            $this->guardAgainstLockout($user, $actor, $user->getRoleNames()->all(), $active);
            $user->forceFill(['is_active' => $active])->save();

            $this->audit->log($active ? 'user.activated' : 'user.deactivated', ($active ? 'Activated' : 'Deactivated')." user {$user->name}", $user,
                ['is_active' => ! $active], ['is_active' => $active]);
        });
    }

    /**
     * @param  array<int, string>  $newRoles
     */
    private function guardAgainstLockout(User $user, User $actor, array $newRoles, bool $active): void
    {
        $willBeAdmin = in_array(Access::ROLE_ADMIN, $newRoles, true);

        if ($user->is($actor) && ! $active) {
            throw ValidationException::withMessages(['is_active' => __('You cannot deactivate your own account.')]);
        }

        if ($user->is($actor) && $user->hasRole(Access::ROLE_ADMIN) && ! $willBeAdmin) {
            throw ValidationException::withMessages(['roles' => __('You cannot remove the System Administrator role from your own account.')]);
        }

        $losingAdmin = $user->hasRole(Access::ROLE_ADMIN) && $user->is_active && (! $willBeAdmin || ! $active);

        if ($losingAdmin) {
            $otherActiveAdmins = User::query()
                ->active()
                ->role(Access::ROLE_ADMIN)
                ->whereKeyNot($user->getKey())
                ->lockForUpdate()
                ->pluck('id')   // lock the rows, then count (PostgreSQL refuses FOR UPDATE with count())
                ->count();

            if ($otherActiveAdmins === 0) {
                throw ValidationException::withMessages(['roles' => __('At least one active System Administrator is required.')]);
            }
        }
    }
}
