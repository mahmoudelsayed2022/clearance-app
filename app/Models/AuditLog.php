<?php

namespace App\Models;

use App\Enums\ApprovalMode;
use App\Enums\ClearanceReason;
use App\Enums\IssueReviewStatus;
use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Enums\TaskStatus;
use App\Exceptions\AuditLogIsReadOnly;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One audit entry. Created through App\Services\AuditLogger only; existing
 * entries can never be changed or deleted (also enforced by DB triggers).
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new AuditLogIsReadOnly);
        static::deleting(fn () => throw new AuditLogIsReadOnly);
    }

    /** @param Builder<AuditLog> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
        $query->where(fn (Builder $q) => $q->where('description', 'like', $like)
            ->orWhere('request_number', 'like', $like)
            ->orWhere('user_name', 'like', $like));
    }

    /** Filter groups: key => label. */
    public const AREAS = [
        'request' => 'Requests',
        'manager' => 'Manager decisions',
        'task' => 'Department clearance',
        'issue' => 'HR issue review',
        'workflow' => 'Workflow configuration',
        'department' => 'Departments',
        'item' => 'Clearance items',
        'user' => 'Users',
        'auth' => 'Sign-in',
    ];

    /** Bootstrap colour per area. */
    public function color(): string
    {
        return match ($this->area()) {
            'request' => str_contains($this->action, 'deleted') ? 'danger' : 'primary',
            'manager' => $this->action === 'manager.rejected' ? 'danger' : 'success',
            'task' => 'info',
            'issue' => 'warning',
            'workflow', 'department', 'item' => 'secondary',
            'user' => 'dark',
            'auth' => $this->action === 'auth.failed' ? 'danger' : 'light',
            default => 'secondary',
        };
    }

    private const LABELS = [
        'auth.login' => 'Signed in',
        'auth.logout' => 'Signed out',
        'auth.failed' => 'Failed sign-in',
        'request.deleted_all' => 'All requests deleted',
        'task.activated' => 'Department started',
        'task.submitted' => 'Department submitted',
        'task.approved' => 'Department cleared',
        'task.signed_off' => 'User signed off',
        'issue.raised' => 'Issue reported',
        'issue.resolved' => 'Issue resolved by HR',
        'issue.returned' => 'Returned by HR',
        'workflow.saved' => 'Workflow saved',
    ];

    /** Human label for the action, e.g. "Manager approved". */
    public function label(): string
    {
        return __(self::LABELS[$this->action] ?? ucfirst(str_replace(['.', '_'], ' ', $this->action)));
    }

    /**
     * Readable form of a stored value: status codes become their labels.
     */
    public static function display(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if ($value === null || $value === '') {
            return '—';
        }
        if (is_string($value)) {
            foreach ([RequestStatus::class, TaskStatus::class, IssueReviewStatus::class, ItemStatus::class, ClearanceReason::class, ApprovalMode::class] as $enum) {
                if ($case = $enum::tryFrom($value)) {
                    return $case->label();
                }
            }
        }

        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
    }

    /** Group shown in the filter and as the badge colour. */
    public function area(): string
    {
        return explode('.', $this->action)[0];
    }

    /**
     * Keys present in either old or new values, for the details table.
     *
     * @return array<int, string>
     */
    public function changedKeys(): array
    {
        return array_values(array_unique(array_merge(array_keys($this->old_values ?? []), array_keys($this->new_values ?? []))));
    }
}
