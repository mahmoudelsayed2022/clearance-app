<?php

namespace App\Support;

use App\Enums\IssueReviewStatus;
use App\Enums\TaskStatus;
use App\Models\ClearanceIssueReview;
use App\Models\ClearanceRequest;
use App\Models\ClearanceWorkflowTask;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Builds the sidebar for the signed-in user from config/navigation.php.
 *
 * An item is shown only when its route exists and the user holds its
 * permission (items with a null permission are shown to every user).
 * Sections left with no visible items are dropped.
 */
class Navigation
{
    /**
     * @return array<int, array{heading: ?string, items: array<int, array<string, mixed>>}>
     */
    public function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $sections = [];

        foreach (config('navigation', []) as $section) {
            $items = [];

            foreach ($section['items'] as $item) {
                if (! Route::has($item['route'])) {
                    continue;
                }

                if ($item['permission'] !== null && ! $user->can($item['permission'])) {
                    continue;
                }

                $items[] = $item + [
                    'url' => route($item['route']),
                    'is_active' => request()->routeIs($item['active']),
                    'count' => isset($item['badge']) ? $this->count($item['badge'], $user) : 0,
                ];
            }

            if ($items !== []) {
                $sections[] = ['heading' => $section['heading'], 'items' => $items];
            }
        }

        return $sections;
    }

    /**
     * Small counters shown next to menu items.
     */
    private function count(string $key, User $user): int
    {
        return match ($key) {
            'manager_pending' => ClearanceRequest::query()->awaitingManager($user)->count(),
            'tasks_open' => ClearanceWorkflowTask::query()
                ->whereIn('status', [TaskStatus::InProgress->value, TaskStatus::ReturnedToDepartment->value])
                ->whereHas('assignees', fn ($q) => $q->whereKey($user->getKey()))
                ->count(),
            'issues_open' => ClearanceIssueReview::query()->where('status', IssueReviewStatus::Open->value)->count(),
            default => 0,
        };
    }
}
