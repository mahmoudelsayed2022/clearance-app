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

            $user->save();
            $user->syncRoles($roles);

            return $user;
        });
    }

    public function setActive(User $user, bool $active, User $actor): void
    {
        DB::transaction(function () use ($user, $active, $actor) {
            $this->guardAgainstLockout($user, $actor, $user->getRoleNames()->all(), $active);
            $user->forceFill(['is_active' => $active])->save();
        });
    }

    /**
     * @param  array<int, string>  $newRoles
     */
    private function guardAgainstLockout(User $user, User $actor, array $newRoles, bool $active): void
    {
        $willBeAdmin = in_array(Access::ROLE_ADMIN, $newRoles, true);

        if ($user->is($actor) && ! $active) {
            throw ValidationException::withMessages(['is_active' => 'You cannot deactivate your own account.']);
        }

        if ($user->is($actor) && $user->hasRole(Access::ROLE_ADMIN) && ! $willBeAdmin) {
            throw ValidationException::withMessages(['roles' => 'You cannot remove the System Administrator role from your own account.']);
        }

        $losingAdmin = $user->hasRole(Access::ROLE_ADMIN) && $user->is_active && (! $willBeAdmin || ! $active);

        if ($losingAdmin) {
            $otherActiveAdmins = User::query()
                ->active()
                ->role(Access::ROLE_ADMIN)
                ->whereKeyNot($user->getKey())
                ->lockForUpdate()
                ->count();

            if ($otherActiveAdmins === 0) {
                throw ValidationException::withMessages(['roles' => 'At least one active System Administrator is required.']);
            }
        }
    }
}
