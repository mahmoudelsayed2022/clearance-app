<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\ClearanceRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Creating and editing clearance requests while they are drafts.
 * Submitting and every later status change belong to the workflow engine.
 */
class ClearanceRequestService
{
    public function __construct(private readonly RequestNumberGenerator $numbers) {}

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function createDraft(array $data, User $hrUser): ClearanceRequest
    {
        return DB::transaction(function () use ($data, $hrUser) {
            $request = new ClearanceRequest($data);
            $this->applyDepartment($request);
            $request->request_number = $this->numbers->next();
            $request->status = RequestStatus::Draft;
            $request->created_by = $hrUser->id;
            $request->save();

            return $request;
        });
    }

    /**
     * @param  array<string, mixed>  $data  validated form data
     */
    public function updateDraft(ClearanceRequest $request, array $data, User $hrUser): ClearanceRequest
    {
        return DB::transaction(function () use ($request, $data, $hrUser) {
            /** @var ClearanceRequest $locked */
            $locked = ClearanceRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isDraft()) {
                throw new LogicException('Only draft requests can be edited.');
            }

            $locked->fill($data);
            $this->applyDepartment($locked);
            $locked->updated_by = $hrUser->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * The reporting manager always comes from the employee's department,
     * and the department name is copied so the request keeps it if the
     * department is renamed later.
     */
    private function applyDepartment(ClearanceRequest $request): void
    {
        $department = Department::query()->with('manager')->findOrFail($request->employee_department_id);

        $request->employee_department = $department->name;
        $request->reporting_manager_id = $department->manager_id;
    }
}
