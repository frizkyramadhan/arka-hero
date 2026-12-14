<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdministrationResource;
use App\Http\Resources\CompanyResource;
use App\Models\Administration;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class EmployeeApiController extends Controller
{
    /**
     * Display a listing of all administrations with their relationships.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $administrations = Administration::with([
                'employee',
                'employee.company',
                'company',
                'employee.religion',
                'position',
                'position.department',
                'project',
            ])->get();

            if ($administrations->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No administrations found',
                    'data' => [],
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => AdministrationResource::collection($administrations),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display a listing of active administrations.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function activeEmployees()
    {
        try {
            $administrations = Administration::where('is_active', 1)
                ->with([
                    'employee',
                    'employee.company',
                    'company',
                    'employee.religion',
                    'position',
                    'position.department',
                    'project',
                ])->get();

            if ($administrations->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No active administrations found',
                    'data' => [],
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => AdministrationResource::collection($administrations),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get simple employee list for dropdowns
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getEmployees()
    {
        try {
            $employees = Employee::select('id', 'fullname', 'company_id')
                ->with('company')
                ->whereHas('administrations', function ($query) {
                    $query->where('is_active', 1);
                })
                ->orderBy('fullname')
                ->get();

            return response()->json($employees->map(function (Employee $employee) {
                return [
                    'id' => $employee->id,
                    'fullname' => $employee->fullname,
                    'company' => CompanyResource::identifier($employee->company),
                ];
            })->values());
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Active employees: NIK, fullname, and gender for external matching.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function genders()
    {
        try {
            $administrations = Administration::query()
                ->where('is_active', 1)
                ->whereHas('employee')
                ->with(['employee:id,fullname,gender,company_id', 'employee.company', 'company'])
                ->get(['id', 'nik', 'employee_id', 'company_id']);

            $data = $administrations->map(function ($administration) {
                return [
                    'nik' => (string) $administration->nik,
                    'fullname' => $administration->employee->fullname,
                    'gender' => $administration->employee->gender,
                    'company' => CompanyResource::identifier($administration->company ?? $administration->employee->company),
                ];
            })->values();

            return response()->json([
                'status' => 'success',
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display all administrations for an employee.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            // Here we interpret $id as employee_id
            $administrations = Administration::where('employee_id', $id)
                ->with([
                    'employee',
                    'employee.company',
                    'company',
                    'employee.religion',
                    'position',
                    'position.department',
                    'project',
                ])->get();

            if ($administrations->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No administrations found for this employee',
                    'data' => [],
                ], 404);
            }

            // Check if employee has at least one active administration
            $hasActiveAdmin = $administrations->where('is_active', 1)->count() > 0;
            if (! $hasActiveAdmin) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Employee does not have an active administration record',
                    'data' => [],
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => AdministrationResource::collection($administrations),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display all administrations for an employee identified by administration NIK.
     *
     * @param  string  $nik
     * @return \Illuminate\Http\JsonResponse
     */
    public function showByNik($nik)
    {
        try {
            $administrations = Administration::where('nik', $nik)
                ->with([
                    'employee',
                    'employee.company',
                    'company',
                    'employee.religion',
                    'position',
                    'position.department',
                    'project',
                ])->get();

            if ($administrations->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No administrations found for this NIK',
                    'data' => [],
                ], 404);
            }

            $hasActiveAdmin = $administrations->where('is_active', 1)->count() > 0;
            if (! $hasActiveAdmin) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Employee does not have an active administration record',
                    'data' => [],
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => AdministrationResource::collection($administrations),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lightweight person lookup for external binding (e.g. ARAIM).
     * Returns stable employee UUID, fullname, and active NIK.
     *
     * Query: q (required) — matches fullname (LIKE) or active/admin NIK.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function lookup(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Query parameter q is required',
                'data' => [],
            ], 422);
        }

        try {
            $limit = min(50, max(1, (int) $request->query('limit', 20)));

            $employees = Employee::query()
                ->select('employees.id', 'employees.fullname', 'employees.company_id')
                ->where(function (Builder $outer) use ($q) {
                    $outer->where('employees.fullname', 'LIKE', '%'.$q.'%')
                        ->orWhereHas('administrations', function (Builder $admin) use ($q) {
                            $admin->where('is_active', 1)
                                ->where(function (Builder $nik) use ($q) {
                                    $nik->where('nik', 'LIKE', '%'.$q.'%')
                                        ->orWhere('active_nik', 'LIKE', '%'.$q.'%');
                                });
                        });
                })
                ->whereHas('administrations', function (Builder $admin) {
                    $admin->where('is_active', 1);
                })
                ->with(['company', 'administrations' => function ($rel) {
                    $rel->where('is_active', 1)
                        ->orderByDesc('id')
                        ->select('id', 'employee_id', 'nik', 'active_nik', 'is_active');
                }])
                ->orderBy('employees.fullname')
                ->limit($limit)
                ->get();

            $data = $employees->map(function (Employee $employee) {
                $active = $employee->administrations->first();

                return [
                    'id' => $employee->id,
                    'fullname' => $employee->fullname,
                    'company' => CompanyResource::identifier($employee->company),
                    'active_nik' => $active
                        ? (string) ($active->active_nik ?: $active->nik)
                        : null,
                ];
            })->values();

            return response()->json([
                'status' => 'success',
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Active status for an employee identified by administration NIK.
     * Returns only: true, false, or "not found".
     *
     * Body: { "nik": "..." }
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function statusByNik(Request $request)
    {
        $nik = $request->input('nik');
        if ($nik === null || $nik === '') {
            return response()->json(['status' => 'not found'], 404);
        }

        $flags = Administration::where('nik', $nik)->pluck('is_active');
        if ($flags->isEmpty()) {
            return response()->json(['status' => 'not found'], 404);
        }

        return response()->json(['status' => $flags->contains(1)]);
    }

    /**
     * Search for administrations based on various criteria.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        try {
            $query = Administration::query();
            $hasFilters = false;

            // NIK filter
            if ($request->has('nik')) {
                $hasFilters = true;
                $query->where('nik', 'LIKE', '%'.$request->nik.'%');
            }

            // Position filter
            if ($request->has('position')) {
                $hasFilters = true;
                $query->whereHas('position', function (Builder $q) use ($request) {
                    $q->where('position_name', 'LIKE', '%'.$request->position.'%');
                });
            }

            // Department filter
            if ($request->has('department')) {
                $hasFilters = true;
                $query->whereHas('position.department', function (Builder $q) use ($request) {
                    $q->where('department_name', 'LIKE', '%'.$request->department.'%');
                });
            }

            // Project filter
            if ($request->has('project')) {
                $hasFilters = true;
                $query->whereHas('project', function (Builder $q) use ($request) {
                    $q->where('project_code', 'LIKE', '%'.$request->project.'%')
                        ->orWhere('project_name', 'LIKE', '%'.$request->project.'%');
                });
            }

            // Employee name filter
            if ($request->has('name')) {
                $hasFilters = true;
                $query->whereHas('employee', function (Builder $q) use ($request) {
                    $q->where('fullname', 'LIKE', '%'.$request->name.'%');
                });
            }

            // If no filters, default to active administrations
            if (! $hasFilters) {
                $query->where('is_active', 1);
            }

            // Get administrations with all related data
            $administrations = $query->with([
                'employee',
                'employee.company',
                'company',
                'employee.religion',
                'position',
                'position.department',
                'project',
            ])->get();

            if ($administrations->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No administrations found matching your criteria',
                    'data' => [],
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => AdministrationResource::collection($administrations),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
