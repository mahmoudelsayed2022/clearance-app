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
    public function __construct(
        private readonly RequestNumberGenerator $numbers,
        private readonly AuditLogger $audit,
    ) {}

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

            $this->audit->log('request.created', "Created draft {$request->request_number} for {$request->employee_name}", $request,
                new: $request->only(['request_number', 'request_date', 'employee_code', 'employee_name', 'employee_department', 'clearance_reason', 'reporting_manager_id']),
                request: $request);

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

            [$old, $new] = $this->audit->diff($locked, ['updated_at', 'updated_by']);
            if ($new !== []) {
                $this->audit->log('request.updated', "Edited draft {$locked->request_number}", $locked, $old, $new, request: $locked);
            }

            return $locked;
        });
    }

    /**
     * Permanently delete one request with its tasks, items, answers and issue reviews
     * (removed by the database's cascading foreign keys).
     */
    public function delete(ClearanceRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $this->audit->log('request.deleted', "Deleted {$request->request_number} ({$request->employee_name}) permanently", $request,
                old: $request->only(['request_number', 'employee_code', 'employee_name', 'employee_department', 'clearance_reason', 'status']),
                request: $request);

            ClearanceRequest::query()->whereKey($request->getKey())->delete();
        });
    }

    /**
     * Permanently delete every request and restart numbering at 00001.
     *
     * @return int number of requests deleted
     */
    public function deleteAll(): int
    {
        return DB::transaction(function () {
            $count = ClearanceRequest::query()->count();
            $numbers = ClearanceRequest::query()->orderBy('id')->pluck('request_number')->all();
            ClearanceRequest::query()->delete();
            DB::table('request_number_sequences')->delete();

            $this->audit->log('request.deleted_all', "Deleted all {$count} clearance requests permanently; numbering restarted",
                old: ['count' => $count, 'request_numbers' => $numbers]);

            return $count;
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
        $request->employee_department_ar = $department->name_ar;
        $request->reporting_manager_id = $department->manager_id;
    }
}
