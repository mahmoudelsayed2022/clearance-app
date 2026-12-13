<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Writes audit entries. Call it inside the same transaction as the change,
 * so an entry exists for every committed change and none for rolled-back ones.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?ClearanceRequest $request = null,
        ?Department $department = null,
        ?int $departmentId = null,
        ?string $departmentName = null,
        bool $system = false,
        ?User $actor = null,
    ): AuditLog {
        $user = $system ? null : ($actor ?? Auth::user());
        $http = app()->runningInConsole() ? null : request();

        return AuditLog::create([
            'user_id' => $user?->getKey(),
            'user_name' => $user instanceof User ? $user->name : ($system ? 'System' : null),
            'action' => $action,
            'description' => mb_substr($description, 0, 500),
            'auditable_type' => $subject ? class_basename($subject) : null,
            'auditable_id' => $subject?->getKey(),
            'clearance_request_id' => $request?->getKey(),
            'request_number' => $request?->request_number,
            'department_id' => $department?->getKey() ?? $departmentId,
            'department_name' => $department?->name ?? $departmentName,
            'old_values' => $old === [] ? null : $this->normalise($old),
            'new_values' => $new === [] ? null : $this->normalise($new),
            'ip_address' => $http?->ip(),
            'user_agent' => $http ? mb_substr((string) $http->userAgent(), 0, 255) : null,
        ]);
    }

    /**
     * Only the attributes that really changed, as [old, new].
     *
     * @param  array<int, string>  $ignore
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public function diff(Model $model, array $ignore = ['updated_at', 'password', 'remember_token']): array
    {
        $old = [];
        $new = [];

        // After save(), getOriginal() already holds the new values; getPrevious() keeps the old ones.
        $previous = $model->getPrevious();

        foreach ($model->getChanges() as $key => $value) {
            if (in_array($key, $ignore, true)) {
                continue;
            }
            $old[$key] = $previous[$key] ?? null;
            $new[$key] = $value;
        }

        return [$old, $new];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalise(array $values): array
    {
        return array_map(function ($v) {
            return match (true) {
                $v instanceof BackedEnum => $v->value,
                $v instanceof DateTimeInterface => $v->format('Y-m-d H:i:s'),
                is_array($v) => $this->normalise($v),
                default => $v,
            };
        }, $values);
    }
}
