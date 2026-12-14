<?php

namespace App\Http\Controllers;

use App\Exports\MultipleSheetExport;
use App\Imports\AdministrationImport;
use App\Imports\BankImport;
use App\Imports\InsuranceImport;
use App\Imports\MultipleSheetImport;
use App\Imports\PersonalImport;
use App\Imports\TaxImport;
use App\Models\Additionaldata;
use App\Models\Company;
use App\Models\Administration;
use App\Models\Bank;
use App\Models\Course;
use App\Models\Department;
use App\Models\Education;
use App\Models\Employee;
use App\Models\EmployeeMutation;
use App\Models\Employeebank;
use App\Models\Emrgcall;
use App\Models\Family;
use App\Models\Grade;
use App\Models\Image;
use App\Models\Insurance;
use App\Models\Jobexperience;
use App\Models\Level;
use App\Models\License;
use App\Models\Operableunit;
use App\Models\Position;
use App\Models\Religion;
use App\Models\Taxidentification;
use App\Services\AraimInventoriesClient;
use App\Support\CompanyContext;
use App\Support\EmployeeSupportingDocumentStorage;
use App\Support\UserProject;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class EmployeeController extends Controller
{
    public function __construct()
    {
        $this->middleware('role_or_permission:employees.show')->only('index', 'show', 'getDepartment', 'inventoriesData');
        $this->middleware('role_or_permission:employees.create')->only('create');
        $this->middleware('role_or_permission:employees.edit')->only('edit', 'deleteKtpDocument', 'deleteKkDocument');
        $this->middleware('role_or_permission:employees.delete')->only('destroy');
        $this->middleware('role_or_permission:employees.export')->only('export');
        $this->middleware('role_or_permission:employees.import')->only('import');
    }

    public function index(Request $request)
    {
        $title = 'Employees';
        $subtitle = 'List of Employees';
        $departments = Department::where('department_status', '1')->orderBy('department_name', 'asc')->get();
        $positions = Position::where('position_status', '1')->orderBy('position_name', 'asc')->get();
        $projects = UserProject::projectsForSelect();
        $grades = Grade::where('is_active', 1)->orderBy('name', 'asc')->get();
        $levels = Level::where('is_active', 1)->orderBy('name', 'asc')->get();

        return view('employee.index', compact('subtitle', 'title', 'departments', 'positions', 'projects', 'grades', 'levels'));
    }

    /**
     * Base query for employee DataTable and export (same joins, ordering, project scope).
     */
    protected function employeeDatatableBaseQuery()
    {
        $employee = Employee::leftJoin('administrations', 'employees.id', '=', 'administrations.employee_id')
            ->leftJoin('projects', 'administrations.project_id', '=', 'projects.id')
            ->leftJoin('positions', 'administrations.position_id', '=', 'positions.id')
            ->leftJoin('departments', 'positions.department_id', '=', 'departments.id')
            ->leftJoin('grades', 'administrations.grade_id', '=', 'grades.id')
            ->leftJoin('levels', 'administrations.level_id', '=', 'levels.id')
            ->select('employees.*', 'administrations.nik', 'administrations.poh', 'administrations.doh', 'administrations.class', 'administrations.is_active', 'projects.project_code', 'positions.position_name', 'departments.department_name', 'grades.name as grade_name', 'levels.name as level_name')
            ->orderBy('administrations.nik', 'desc');

        return UserProject::scopeEmployeeListQueryToAssignedProjects($employee);
    }

    protected function applyEmployeeDatatableFilters($query, Request $request): void
    {
        // Date range filter (DOH)
        $date1 = $request->get('date1');
        $date2 = $request->get('date2');
        if (! empty($date1) && ! empty($date2)) {
            $query->whereBetween('doh', [$date1, $date2]);
        }

        // Individual column filters — each is an independent AND condition
        if (! empty($request->get('nik'))) {
            $query->where('nik', 'LIKE', '%' . $request->get('nik') . '%');
        }
        if (! empty($request->get('fullname'))) {
            $query->where('fullname', 'LIKE', '%' . $request->get('fullname') . '%');
        }
        if (! empty($request->get('poh'))) {
            $query->where('poh', 'LIKE', '%' . $request->get('poh') . '%');
        }
        if (! empty($request->get('department_name'))) {
            $query->where('department_name', 'LIKE', '%' . $request->get('department_name') . '%');
        }
        if (! empty($request->get('position_name'))) {
            $query->where('position_name', 'LIKE', '%' . $request->get('position_name') . '%');
        }
        if (! empty($request->get('grade_id'))) {
            $query->where('administrations.grade_id', $request->get('grade_id'));
        }
        if (! empty($request->get('level_id'))) {
            $query->where('administrations.level_id', $request->get('level_id'));
        }
        if (! empty($request->get('project_code'))) {
            $query->where('project_code', 'LIKE', '%' . $request->get('project_code') . '%');
        }
        if (! empty($request->get('class'))) {
            $query->where('class', 'LIKE', '%' . $request->get('class') . '%');
        }

        // Status filter — active (default), inactive, or all
        $status = $request->get('status', 'active');
        if ($status === 'active') {
            $query->where('administrations.is_active', 1);
        } elseif ($status === 'inactive') {
            $query->where('administrations.is_active', 0);
        }
        // status === '' or 'all' → no restriction

        // Global search (DataTable search box equivalent)
        if (! empty($request->get('search'))) {
            $search = $request->get('search');
            $query->where(function ($w) use ($search) {
                $w->where('nik', 'LIKE', "%$search%")
                    ->orWhere('fullname', 'LIKE', "%$search%")
                    ->orWhere('poh', 'LIKE', "%$search%")
                    ->orWhere('doh', 'LIKE', "%$search%")
                    ->orWhere('department_name', 'LIKE', "%$search%")
                    ->orWhere('position_name', 'LIKE', "%$search%")
                    ->orWhere('grades.name', 'LIKE', "%$search%")
                    ->orWhere('levels.name', 'LIKE', "%$search%")
                    ->orWhere('project_code', 'LIKE', "%$search%")
                    ->orWhere('class', 'LIKE', "%$search%")
                    ->orWhere('employees.created_at', 'LIKE', "%$search%");
            });
        }
    }

    protected function employeeDatatableQuery(Request $request)
    {
        $query = $this->employeeDatatableBaseQuery();
        $this->applyEmployeeDatatableFilters($query, $request);

        return $query;
    }

    /**
     * Collect distinct employee IDs that match the current DataTable filters.
     *
     * Uses the SAME query as the DataTable listing so the export always mirrors
     * what the user sees on screen.  ORDER BY is stripped before DISTINCT to avoid
     * MySQL's "ORDER BY not in SELECT" error when the original order column
     * (administrations.nik) is not included in the narrowed SELECT.
     *
     * @return int[]
     */
    protected function filteredEmployeeIdsForExport(Request $request): array
    {
        return $this->employeeDatatableQuery($request)
            ->reorder()                // strip ORDER BY (incompatible with DISTINCT on a single column)
            ->select('employees.id')   // narrow SELECT to just the PK
            ->distinct()
            ->pluck('employees.id')
            ->all();
    }

    public function getEmployees(Request $request)
    {
        $employee = $this->employeeDatatableQuery($request);

        return datatables()->of($employee)
            ->addIndexColumn()
            ->addColumn('nik', function ($employee) {
                return $employee->nik;
            })
            ->addColumn('fullname', function ($employee) {
                return $employee->fullname;
            })
            ->addColumn('poh', function ($employee) {
                return $employee->poh;
            })
            ->addColumn('doh', function ($employee) {
                if ($employee->doh == null) {
                    return null;
                } else {
                    return date('d-M-Y', strtotime($employee->doh));
                }
            })
            ->addColumn('department_name', function ($employee) {
                return $employee->department_name;
            })
            ->addColumn('position_name', function ($employee) {
                return $employee->position_name;
            })
            ->addColumn('grade_name', function ($employee) {
                return $employee->grade_name;
            })
            ->addColumn('level_name', function ($employee) {
                return $employee->level_name;
            })
            ->addColumn('project_code', function ($employee) {
                return $employee->project_code;
            })
            ->addColumn('class', function ($employee) {
                return $employee->class;
            })
            ->addColumn('status', function ($employee) {
                return $employee->is_active == 1
                    ? '<span class="badge badge-success">Active</span>'
                    : '<span class="badge badge-danger">Inactive</span>';
            })
            ->addColumn('action', 'employee.action')
            ->rawColumns(['action', 'status'])
            ->toJson();
    }

    public function create()
    {
        $title = 'Employees';
        $subtitle = 'Add Employee';
        $religions = Religion::orderBy('id', 'asc')->get();
        $banks = Bank::orderBy('bank_name', 'asc')->get();
        $positions = Position::with('department')->orderBy('position_name', 'asc')->get();
        $projects = UserProject::projectsForSelect();
        $grades = Grade::where('is_active', 1)->orderBy('name', 'asc')->get();
        $levels = Level::where('is_active', 1)->orderBy('name', 'asc')->get();

        return view('employee.create', compact('title', 'subtitle', 'religions', 'banks', 'positions', 'projects', 'grades', 'levels'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fullname' => 'required',
            'identity_card' => 'required|unique:employees',
            'emp_pob' => 'required',
            'emp_dob' => 'required',
            'nik' => 'required|unique:administrations',
            'poh' => 'required',
            'doh' => 'required',
            'class' => 'required',
            'position_id' => 'required',
            'project_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (! UserProject::canAccessProjectId((int) $value)) {
                        $fail('The selected project is invalid.');
                    }
                },
            ],
            'grade_id' => 'nullable|exists:grades,id',
            'level_id' => 'nullable|exists:levels,id',
            'filename.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'ktp_document' => EmployeeSupportingDocumentStorage::MIME_RULE,
            'kk_document' => EmployeeSupportingDocumentStorage::MIME_RULE,
            'passbook_document' => EmployeeSupportingDocumentStorage::MIME_RULE,
            'npwp_document' => EmployeeSupportingDocumentStorage::MIME_RULE,
            'insurance_supporting_document.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
            'license_supporting_document.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
            'education_supporting_document.*' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ], [
            'fullname.required' => 'Full Name is required',
            'identity_card.required' => 'Identity Card No is required',
            'identity_card.unique' => 'Identity Card No already exists',
            'emp_pob.required' => 'Place of Birth is required',
            'emp_dob.required' => 'Date of Birth is required',
            'poh.required' => 'Place of Hire is required',
            'doh.required' => 'Date of Hire is required',
            'class.required' => 'Class is required',
            'position_id.required' => 'Position is required',
            'project_id.required' => 'Project is required',
            'nik.required' => 'NIK is required',
            'nik.unique' => 'NIK already exists',
        ]);

        $data = $request->all();

        $employee = new Employee;
        $employee->fullname = $data['fullname'];
        $employee->emp_pob = $data['emp_pob'];
        $employee->emp_dob = $data['emp_dob'];
        $employee->blood_type = $data['blood_type'];
        $employee->religion_id = $data['religion_id'];
        $employee->nationality = $data['nationality'];
        $employee->gender = $data['gender'];
        $employee->marital = $data['marital'];
        $employee->address = $data['address'];
        $employee->village = $data['village'];
        $employee->ward = $data['ward'];
        $employee->district = $data['district'];
        $employee->city = $data['city'];
        $employee->phone = $data['phone'];
        $employee->email = $data['email'];
        $employee->identity_card = $data['identity_card'];
        $employee->user_id = auth()->user()->id;
        $employee->save();

        if ($request->hasFile('ktp_document')) {
            $employee->ktp_document_path = EmployeeSupportingDocumentStorage::storeForEmployee(
                $request->file('ktp_document'),
                $employee->id,
                'ktp'
            );
        }
        if ($request->hasFile('kk_document')) {
            $employee->kk_document_path = EmployeeSupportingDocumentStorage::storeForEmployee(
                $request->file('kk_document'),
                $employee->id,
                'kk'
            );
        }
        if ($request->hasFile('ktp_document') || $request->hasFile('kk_document')) {
            $employee->save();
        }

        $checkBank = $data['bank_id'] == null ? false : true;
        if ($checkBank == true) {
            $bank = new Employeebank;
            $bank->employee_id = $employee->id;
            $bank->bank_id = $data['bank_id'];
            $bank->bank_account_no = $data['bank_account_no'];
            $bank->bank_account_name = $data['bank_account_name'];
            $bank->bank_account_branch = $data['bank_account_branch'];
            $bank->save();
            if ($request->hasFile('passbook_document')) {
                $bank->passbook_document_path = EmployeeSupportingDocumentStorage::storeForEmployee(
                    $request->file('passbook_document'),
                    $employee->id,
                    'bank_passbook'
                );
                $bank->save();
            }
        }

        $checkInsurance = Arr::exists($data, 'health_insurance_type');
        if ($checkInsurance == true) {
            foreach ($data['health_insurance_type'] as $insurance => $value) {
                $docPath = null;
                $insFile = $request->file('insurance_supporting_document.' . $insurance);
                if ($insFile && $insFile->isValid()) {
                    $docPath = EmployeeSupportingDocumentStorage::storeForEmployee(
                        $insFile,
                        $employee->id,
                        'insurance'
                    );
                }
                $insurances = [
                    'employee_id' => $employee->id,
                    'health_insurance_type' => $data['health_insurance_type'][$insurance],
                    'health_insurance_no' => $data['health_insurance_no'][$insurance],
                    'health_facility' => $data['health_facility'][$insurance],
                    'health_insurance_remarks' => $data['health_insurance_remarks'][$insurance] ?? null,
                    'document_path' => $docPath,
                ];
                Insurance::create($insurances);
            }
        }

        $checkFamily = Arr::exists($data, 'family_relationship');
        if ($checkFamily == true) {
            foreach ($data['family_relationship'] as $family => $value) {
                $families = [
                    'employee_id' => $employee->id,
                    'family_relationship' => $data['family_relationship'][$family],
                    'family_name' => $data['family_name'][$family],
                    'family_birthplace' => $data['family_birthplace'][$family],
                    'family_birthdate' => $data['family_birthdate'][$family],
                    'family_remarks' => $data['family_remarks'][$family],
                    'bpjsks_no' => $data['bpjsks_no'][$family],
                ];
                Family::create($families);
            }
        }

        $checkEducation = Arr::exists($data, 'education_name');
        if ($checkEducation == true) {
            foreach ($data['education_name'] as $education => $value) {
                $diplomaPath = null;
                $eduFile = $request->file('education_supporting_document.' . $education);
                if ($eduFile && $eduFile->isValid()) {
                    $diplomaPath = EmployeeSupportingDocumentStorage::storeForEmployee(
                        $eduFile,
                        $employee->id,
                        'education'
                    );
                }
                $educations = [
                    'employee_id' => $employee->id,
                    'education_name' => $data['education_name'][$education],
                    'education_address' => $data['education_address'][$education],
                    'education_year' => $data['education_year'][$education],
                    'education_remarks' => $data['education_remarks'][$education],
                    'diploma_document_path' => $diplomaPath,
                ];
                Education::create($educations);
            }
        }

        $checkCourse = Arr::exists($data, 'course_name');
        if ($checkCourse == true) {
            foreach ($data['course_name'] as $course => $value) {
                $courses = [
                    'employee_id' => $employee->id,
                    'course_name' => $data['course_name'][$course],
                    'course_address' => $data['course_address'][$course],
                    'course_year' => $data['course_year'][$course],
                    'course_remarks' => $data['course_remarks'][$course],
                ];
                Course::create($courses);
            }
        }

        $checkJob = Arr::exists($data, 'company_name');
        if ($checkJob == true) {
            foreach ($data['company_name'] as $job => $value) {
                $jobs = [
                    'employee_id' => $employee->id,
                    'company_name' => $data['company_name'][$job],
                    'company_address' => $data['company_address'][$job],
                    'job_position' => $data['job_position'][$job],
                    'job_duration' => $data['job_duration'][$job],
                    'quit_reason' => $data['quit_reason'][$job],
                ];
                Jobexperience::create($jobs);
            }
        }

        $checkUnit = Arr::exists($data, 'unit_name');
        if ($checkUnit == true) {
            foreach ($data['unit_name'] as $unit => $value) {
                $units = [
                    'employee_id' => $employee->id,
                    'unit_name' => $data['unit_name'][$unit],
                    'unit_type' => $data['unit_type'][$unit],
                    'unit_remarks' => $data['unit_remarks'][$unit],
                ];
                Operableunit::create($units);
            }
        }

        $checkLicense = Arr::exists($data, 'driver_license_type');
        if ($checkLicense == true) {
            foreach ($data['driver_license_type'] as $license => $value) {
                $licDocPath = null;
                $licFile = $request->file('license_supporting_document.' . $license);
                if ($licFile && $licFile->isValid()) {
                    $licDocPath = EmployeeSupportingDocumentStorage::storeForEmployee(
                        $licFile,
                        $employee->id,
                        'license'
                    );
                }
                $licenses = [
                    'employee_id' => $employee->id,
                    'driver_license_type' => $data['driver_license_type'][$license],
                    'driver_license_no' => $data['driver_license_no'][$license],
                    'driver_license_exp' => $data['driver_license_exp'][$license],
                    'document_path' => $licDocPath,
                ];
                License::create($licenses);
            }
        }

        $checkEmergency = Arr::exists($data, 'emrg_call_relation');
        if ($checkEmergency == true) {
            foreach ($data['emrg_call_relation'] as $emergency => $value) {
                $emergencies = [
                    'employee_id' => $employee->id,
                    'emrg_call_relation' => $data['emrg_call_relation'][$emergency],
                    'emrg_call_name' => $data['emrg_call_name'][$emergency],
                    'emrg_call_address' => $data['emrg_call_address'][$emergency],
                    'emrg_call_phone' => $data['emrg_call_phone'][$emergency],
                ];
                Emrgcall::create($emergencies);
            }
        }

        $checkAdditionalData = $data['cloth_size'] == null ? false : true;
        if ($checkAdditionalData == true) {
            $additional = new Additionaldata;
            $additional->employee_id = $employee->id;
            $additional->cloth_size = $data['cloth_size'];
            $additional->pants_size = $data['pants_size'];
            $additional->shoes_size = $data['shoes_size'];
            $additional->height = $data['height'];
            $additional->weight = $data['weight'];
            $additional->glasses = $data['glasses'];
            $additional->save();
        }

        $checkAdministration = $data['nik'] == null ? false : true;
        if ($checkAdministration == true) {
            $administration = new Administration;
            $administration->employee_id = $employee->id;
            $administration->project_id = $data['project_id'];
            $administration->position_id = $data['position_id'];
            $administration->grade_id = $data['grade_id'] ?? null;
            $administration->level_id = $data['level_id'] ?? null;
            $administration->nik = $data['nik'];
            $administration->class = $data['class'];
            $administration->doh = $data['doh'];
            $administration->poh = $data['poh'];
            $administration->foc = $data['foc'];
            $administration->agreement = $data['agreement'];
            $administration->company_program = $data['company_program'];
            $administration->no_fptk = $data['no_fptk'];
            $administration->no_sk_active = $data['no_sk_active'];
            $administration->basic_salary = $data['basic_salary'];
            $administration->site_allowance = $data['site_allowance'];
            $administration->other_allowance = $data['other_allowance'];
            $administration->is_active = $data['is_active'];
            $administration->user_id = auth()->user()->id;
            $administration->save();
        }

        $checkTaxidentification = $data['tax_no'] == null ? false : true;
        if ($checkTaxidentification == true) {
            $taxidentification = new Taxidentification;
            $taxidentification->employee_id = $employee->id;
            $taxidentification->tax_no = $data['tax_no'];
            $taxidentification->tax_valid_date = ! empty($data['tax_valid_date']) ? $data['tax_valid_date'] : null;
            $taxidentification->save();
            if ($request->hasFile('npwp_document')) {
                $taxidentification->npwp_document_path = EmployeeSupportingDocumentStorage::storeForEmployee(
                    $request->file('npwp_document'),
                    $employee->id,
                    'npwp'
                );
                $taxidentification->save();
            }
        }

        if ($request->hasfile('filename')) {
            $directories = Storage::directories('public/images/' . $employee->id);
            if (count($directories) == 0) {
                $path = public_path() . '/images/' . $employee->id;
                File::makeDirectory($path, $mode = 0777, true, true);
            }
            foreach ($request->file('filename') as $image) {
                $name = $image->getClientOriginalName();
                $image->move(public_path() . '/images/' . $employee->id, $name);

                $image = new Image;
                $image->employee_id = $employee->id;
                $image->filename = $name;

                $image->save();
            }
        }

        return redirect('employees')->with('toast_success', 'Employee added successfully!');
    }

    public function show($id)
    {
        $title = 'Employees';
        $subtitle = 'Detail Employee';
        $employee = Employee::with(['religion'])->where('id', $id)->firstOrFail();
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }
        $banks = Bank::orderBy('bank_name', 'asc')->get();
        $bank = Employeebank::with(['banks'])->where('employee_id', $id)->first();
        $tax = Taxidentification::where('employee_id', $id)->first();
        $insurances = Insurance::where('employee_id', $id)->get();
        $families = Family::where('employee_id', $id)->get();
        $educations = Education::where('employee_id', $id)->get();
        $courses = Course::where('employee_id', $id)->get();
        $jobs = Jobexperience::where('employee_id', $id)->get();
        $units = Operableunit::where('employee_id', $id)->get();
        $licenses = License::where('employee_id', $id)->get();
        $emergencies = Emrgcall::where('employee_id', $id)->get();
        $additional = Additionaldata::where('employee_id', $id)->first();
        $administrations = Administration::leftJoin('projects', 'administrations.project_id', '=', 'projects.id')
            ->leftJoin('positions', 'administrations.position_id', '=', 'positions.id')
            ->leftJoin('departments', 'positions.department_id', '=', 'departments.id')
            ->leftJoin('grades', 'administrations.grade_id', '=', 'grades.id')
            ->leftJoin('levels', 'administrations.level_id', '=', 'levels.id')
            ->select('administrations.*', 'projects.project_code', 'positions.position_name', 'departments.department_name', 'grades.name as grade_name', 'levels.name as level_name')
            ->where('employee_id', $id)
            ->orderBy('administrations.nik', 'desc')
            ->get();
        $images = Image::where('employee_id', $id)->get();
        $profile = Image::where('employee_id', $id)->where('is_profile', '=', '1')->first();

        // Get the last administration data for pre-filling Add Employment form
        $lastAdministration = Administration::where('employee_id', $id)
            ->orderBy('created_at', 'desc')
            ->first();
        $mutations = EmployeeMutation::with('project')
            ->where('employee_id', $id)
            ->orderByDesc('mutated_at')
            ->orderByDesc('id')
            ->get();

        $araimConfigured = app(AraimInventoriesClient::class)->isConfigured();

        // for select option
        $religions = Religion::orderBy('id', 'asc')->get();
        $getBanks = Bank::orderBy('bank_name', 'asc')->get();
        $positions = Position::with('department')->orderBy('position_name', 'asc')->get();
        $projects = UserProject::projectsForSelect();
        $grades = Grade::where('is_active', 1)->orderBy('name', 'asc')->get();
        $levels = Level::where('is_active', 1)->orderBy('name', 'asc')->get();

        return view('employee.detail', compact('title', 'subtitle', 'employee', 'banks', 'bank', 'tax', 'insurances', 'families', 'educations', 'courses', 'jobs', 'units', 'licenses', 'emergencies', 'additional', 'administrations', 'images', 'religions', 'getBanks', 'positions', 'projects', 'grades', 'levels', 'profile', 'lastAdministration', 'mutations', 'araimConfigured'));
    }

    /**
     * Server-side DataTable of ARAIM inventories for one employee (live, no local copy).
     */
    public function inventoriesData(Employee $employee)
    {
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }

        return $this->inventoriesDataResponse($employee);
    }

    /**
     * Build inventories DataTable JSON (caller must already authorize access).
     */
    public function inventoriesDataResponse(Employee $employee)
    {
        $result = app(AraimInventoriesClient::class)
            ->inventoriesForEmployee((string) $employee->id);

        if (in_array($result['status'], ['unconfigured', 'error'], true)) {
            return response()->json([
                'draw' => (int) request('draw'),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'araim_status' => $result['status'],
                'araim_message' => $result['message'] ?? null,
            ]);
        }

        $rows = collect($result['items'])->values()->map(function (array $item, int $index) {
            $projectLabel = null;
            if (! empty($item['project_code']) && ! empty($item['project_name'])) {
                $projectLabel = $item['project_code'] . ' — ' . $item['project_name'];
            } else {
                $projectLabel = $item['project_code'] ?? $item['project_name'] ?? null;
            }

            return (object) array_merge($item, [
                'row_key' => ($item['inventory_no'] ?? 'row') . '-' . $index,
                'project_label' => $projectLabel,
            ]);
        });

        return DataTables::of($rows)
            ->addIndexColumn()
            ->editColumn('inventory_no', fn($row) => e($row->inventory_no ?: '—'))
            ->editColumn('asset_name', fn($row) => e($row->asset_name ?: '—'))
            ->editColumn('serial_no', fn($row) => e($row->serial_no ?: '—'))
            ->editColumn('quantity', fn($row) => e($row->quantity === null || $row->quantity === '' ? '—' : $row->quantity))
            ->addColumn('inventory_status_badge', fn($row) => $this->inventoryStatusBadge($row->inventory_status ?? null))
            ->addColumn('project_label_display', fn($row) => e($row->project_label ?: '—'))
            ->addColumn('date_formatted', function ($row) {
                if (empty($row->date)) {
                    return '—';
                }
                try {
                    return e(Carbon::parse($row->date)->format('d M Y'));
                } catch (\Throwable $e) {
                    return '—';
                }
            })
            ->addColumn('detail_btn', function ($row) {
                return '<button type="button" class="btn btn-sm btn-link p-0 text-secondary inventory-detail-toggle" title="Detail & history">'
                    . '<i class="fas fa-info-circle"></i></button>';
            })
            ->addColumn('detail_html', fn($row) => $this->inventoryDetailHtml((array) $row))
            ->rawColumns([
                'inventory_no',
                'asset_name',
                'serial_no',
                'quantity',
                'inventory_status_badge',
                'project_label_display',
                'date_formatted',
                'detail_btn',
                'detail_html',
            ])
            ->with([
                'araim_status' => $result['status'],
            ])
            ->make(true);
    }

    private function inventoryStatusBadge(?string $status): string
    {
        if ($status === null || $status === '') {
            return '—';
        }

        $class = match (strtolower($status)) {
            'good' => 'badge badge-success',
            'broken' => 'badge badge-danger',
            'lost' => 'badge badge-dark',
            'available' => 'badge badge-primary',
            'mutated' => 'badge badge-secondary',
            default => 'badge badge-light',
        };

        return '<span class="' . $class . '">' . e($status) . '</span>';
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function inventoryDetailHtml(array $item): string
    {
        $dash = function ($value) {
            if ($value === null || $value === '') {
                return '—';
            }

            return e((string) $value);
        };

        $history = is_array($item['history'] ?? null) ? $item['history'] : [];
        $historyRows = '';
        if ($history === []) {
            $historyRows = '<tr><td colspan="6" class="text-muted">No holder history.</td></tr>';
        } else {
            foreach ($history as $row) {
                $date = '—';
                if (! empty($row['date'])) {
                    try {
                        $date = e(Carbon::parse($row['date'])->format('d M Y'));
                    } catch (\Throwable $e) {
                        $date = '—';
                    }
                }
                $historyRows .= '<tr>'
                    . '<td>' . $dash($row['holder_name'] ?? null) . '</td>'
                    . '<td>' . $dash($row['nik'] ?? null) . '</td>'
                    . '<td>' . $this->inventoryStatusBadge($row['inventory_status'] ?? null) . '</td>'
                    . '<td>' . $this->inventoryStatusBadge($row['transfer_status'] ?? null) . '</td>'
                    . '<td>' . $dash($row['quantity'] ?? null) . '</td>'
                    . '<td>' . $date . '</td>'
                    . '</tr>';
            }
        }

        return '<div class="inventory-detail-panel">'
            . '<div class="inventory-detail-fields">'
            . '<div><small class="text-muted d-block">Brand</small><strong>' . $dash($item['brand_name'] ?? null) . '</strong></div>'
            . '<div><small class="text-muted d-block">Model</small><strong>' . $dash($item['model_asset'] ?? null) . '</strong></div>'
            . '<div><small class="text-muted d-block">Part No</small><strong>' . $dash($item['part_no'] ?? null) . '</strong></div>'
            . '<div><small class="text-muted d-block">Department</small><strong>' . $dash($item['department_name'] ?? null) . '</strong></div>'
            . '<div><small class="text-muted d-block">Location</small><strong>' . $dash($item['location_name'] ?? null) . '</strong></div>'
            . '<div><small class="text-muted d-block">Transfer Status</small><strong>' . $this->inventoryStatusBadge($item['transfer_status'] ?? null) . '</strong></div>'
            . '</div>'
            . '<div class="inventory-detail-block mb-3"><small class="text-muted d-block">Remarks</small><strong>' . $dash($item['remarks'] ?? null) . '</strong></div>'
            . '<div class="inventory-detail-block mb-2"><strong>Holder history</strong></div>'
            . '<div class="inventory-detail-block">'
            . '<table class="table table-sm table-bordered mb-0 bg-white">'
            . '<thead><tr><th>Holder</th><th>ARAIM NIK</th><th>Item status</th><th>Transfer</th><th>Qty</th><th>Date</th></tr></thead>'
            . '<tbody>' . $historyRows . '</tbody></table></div>'
            . '</div>';
    }

    public function edit($id)
    {
        $title = 'Employees';
        $subtitle = 'Detail Employee';
        $employees = Employee::where('id', $id)->firstOrFail();
        if (! UserProject::canViewEmployee($employees)) {
            return UserProject::redirectAccessDenied();
        }
        $religions = Religion::orderBy('religion_name', 'asc')->get();
        $emergencies = Emrgcall::where('employee_id', $id)->get();
        $additional = Additionaldata::where('employee_id', $id)->first();
        $administrations = Administration::leftJoin('projects', 'administrations.project_id', '=', 'projects.id')
            ->leftJoin('positions', 'administrations.position_id', '=', 'positions.id')
            ->leftJoin('departments', 'positions.department_id', '=', 'departments.id')
            ->leftJoin('grades', 'administrations.grade_id', '=', 'grades.id')
            ->leftJoin('levels', 'administrations.level_id', '=', 'levels.id')
            ->select('administrations.*', 'projects.project_code', 'positions.position_name', 'departments.department_name', 'grades.name as grade_name', 'levels.name as level_name')
            ->where('employee_id', $id)
            ->orderBy('administrations.nik', 'desc')
            ->get();
        $activeAdministration = Administration::with('position.department', 'project', 'grade', 'level')->where('employee_id', $id)->where('is_active', '1')->first();
        $images = Image::where('employee_id', $id)->get();
        $profile = Image::where('employee_id', $id)->where('is_profile', '=', '1')->first();
        // for select option
        $religions = Religion::orderBy('id', 'asc')->get();
        $getBanks = Bank::orderBy('bank_name', 'asc')->get();
        $positions = Position::with('department')->orderBy('position_name', 'asc')->get();
        $projects = UserProject::projectsForSelect();

        return view('employee.edit', compact('religions', 'employees', 'title', 'subtitle', 'emergencies', 'additional', 'administrations', 'activeAdministration', 'images', 'religions', 'getBanks', 'positions', 'projects', 'profile'));
    }

    public function update(Request $request, $id)
    {
        $this->validate($request, [
            'fullname' => 'required',
            'identity_card' => 'required|unique:employees,identity_card,' . $id,
            'emp_pob' => 'required',
            'emp_dob' => 'required',
            'ktp_document' => EmployeeSupportingDocumentStorage::MIME_RULE,
            'kk_document' => EmployeeSupportingDocumentStorage::MIME_RULE,
        ], [
            'fullname.required' => 'Full Name is required',
            'identity_card.required' => 'Identity Card No is required',
            'identity_card.unique' => 'Identity Card No already exists',
            'emp_pob.required' => 'Place of Birth is required',
            'emp_dob.required' => 'Date of Birth is required',
        ]);

        $employee = Employee::findOrFail($id);
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }

        $employee->fullname = $request->fullname;
        $employee->emp_pob = $request->emp_pob;
        $employee->emp_dob = $request->emp_dob;
        $employee->blood_type = $request->blood_type;
        $employee->religion_id = $request->religion_id;
        $employee->nationality = $request->nationality;
        $employee->gender = $request->gender;
        $employee->marital = $request->marital;
        $employee->address = $request->address;
        $employee->village = $request->village;
        $employee->ward = $request->ward;
        $employee->district = $request->district;
        $employee->city = $request->city;
        $employee->phone = $request->phone;
        $employee->email = $request->email;
        $employee->identity_card = $request->identity_card;
        $employee->user_id = auth()->user()->id;

        if ($request->hasFile('ktp_document')) {
            EmployeeSupportingDocumentStorage::deleteIfExists($employee->ktp_document_path);
            $employee->ktp_document_path = EmployeeSupportingDocumentStorage::storeForEmployee(
                $request->file('ktp_document'),
                $employee->id,
                'ktp'
            );
        }
        if ($request->hasFile('kk_document')) {
            EmployeeSupportingDocumentStorage::deleteIfExists($employee->kk_document_path);
            $employee->kk_document_path = EmployeeSupportingDocumentStorage::storeForEmployee(
                $request->file('kk_document'),
                $employee->id,
                'kk'
            );
        }

        $employee->save();

        return redirect('employees/' . $id)->with('toast_success', 'Employee edited successfully');
    }

    public function downloadKtpDocument(Employee $employee)
    {
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }
        $response = EmployeeSupportingDocumentStorage::downloadResponse($employee->ktp_document_path);

        return $response ?? redirect()->back()->with('toast_error', 'Dokumen KTP tidak ditemukan.');
    }

    public function downloadKkDocument(Employee $employee)
    {
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }
        $response = EmployeeSupportingDocumentStorage::downloadResponse($employee->kk_document_path);

        return $response ?? redirect()->back()->with('toast_error', 'Dokumen KK tidak ditemukan.');
    }

    public function deleteKtpDocument(Employee $employee)
    {
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }

        EmployeeSupportingDocumentStorage::deleteIfExists($employee->ktp_document_path);
        $employee->forceFill(['ktp_document_path' => null])->save();

        return redirect('employees/' . $employee->id . '#personal')->with('toast_success', 'Dokumen KTP berhasil dihapus.');
    }

    public function deleteKkDocument(Employee $employee)
    {
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }

        EmployeeSupportingDocumentStorage::deleteIfExists($employee->kk_document_path);
        $employee->forceFill(['kk_document_path' => null])->save();

        return redirect('employees/' . $employee->id . '#personal')->with('toast_success', 'Dokumen KK berhasil dihapus.');
    }

    public function destroy($employee_id)
    {
        $employee = Employee::findOrFail($employee_id);
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }

        $documentPaths = array_merge(
            [$employee->ktp_document_path, $employee->kk_document_path],
            Employeebank::where('employee_id', $employee_id)->pluck('passbook_document_path')->all(),
            Taxidentification::where('employee_id', $employee_id)->pluck('npwp_document_path')->all(),
            Insurance::where('employee_id', $employee_id)->pluck('document_path')->all(),
            License::where('employee_id', $employee_id)->pluck('document_path')->all(),
            Education::where('employee_id', $employee_id)->pluck('diploma_document_path')->all(),
        );
        $imageFiles = Image::where('employee_id', $employee_id)->pluck('filename')
            ->map(fn($filename) => public_path('images/' . $employee_id . '/' . $filename));

        try {
            DB::transaction(function () use ($employee_id) {
                Image::where('employee_id', $employee_id)->delete();
                Administration::where('employee_id', $employee_id)->delete();
                Employeebank::where('employee_id', $employee_id)->delete();
                Taxidentification::where('employee_id', $employee_id)->delete();
                Insurance::where('employee_id', $employee_id)->delete();
                License::where('employee_id', $employee_id)->delete();
                Family::where('employee_id', $employee_id)->delete();
                Education::where('employee_id', $employee_id)->delete();
                Course::where('employee_id', $employee_id)->delete();
                Jobexperience::where('employee_id', $employee_id)->delete();
                Operableunit::where('employee_id', $employee_id)->delete();
                Emrgcall::where('employee_id', $employee_id)->delete();
                Additionaldata::where('employee_id', $employee_id)->delete();
                Employee::where('id', $employee_id)->delete();
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) !== 1451) {
                throw $e;
            }

            return redirect()->back()->with('toast_error', 'Employee cannot be deleted because it is still used in other records (leave, official travel, flight request, roster, etc.).');
        }

        foreach ($documentPaths as $path) {
            EmployeeSupportingDocumentStorage::deleteIfExists($path);
        }
        foreach ($imageFiles as $img) {
            if (file_exists($img)) {
                unlink($img);
            }
        }

        return redirect('employees')->with('toast_success', 'Employee Delete Successfully');
    }

    public function print($id)
    {
        $title = 'Employees';
        $subtitle = 'Detail Employee';
        $employee = Employee::with(['religion'])->where('id', $id)->firstOrFail();
        if (! UserProject::canViewEmployee($employee)) {
            return UserProject::redirectAccessDenied();
        }
        $banks = Bank::orderBy('bank_name', 'asc')->get();
        $bank = Employeebank::with(['banks'])->where('employee_id', $id)->first();
        $tax = Taxidentification::where('employee_id', $id)->first();
        $insurances = Insurance::where('employee_id', $id)->get();
        $families = Family::where('employee_id', $id)->get();
        $educations = Education::where('employee_id', $id)->get();
        $courses = Course::where('employee_id', $id)->get();
        $jobs = Jobexperience::where('employee_id', $id)->get();
        $units = Operableunit::where('employee_id', $id)->get();
        $licenses = License::where('employee_id', $id)->get();
        $emergencies = Emrgcall::where('employee_id', $id)->get();
        $additional = Additionaldata::where('employee_id', $id)->first();
        $administrations = Administration::leftJoin('projects', 'administrations.project_id', '=', 'projects.id')
            ->leftJoin('positions', 'administrations.position_id', '=', 'positions.id')
            ->leftJoin('departments', 'positions.department_id', '=', 'departments.id')
            ->leftJoin('grades', 'administrations.grade_id', '=', 'grades.id')
            ->leftJoin('levels', 'administrations.level_id', '=', 'levels.id')
            ->select('administrations.*', 'projects.project_code', 'positions.position_name', 'departments.department_name', 'grades.name as grade_name', 'levels.name as level_name')
            ->where('employee_id', $id)
            ->orderBy('administrations.nik', 'desc')
            ->get();
        $activeAdministration = Administration::with('position.department', 'project', 'grade', 'level')->where('employee_id', $id)->where('is_active', '1')->first();
        $images = Image::where('employee_id', $id)->get();
        $profile = Image::where('employee_id', $id)->where('is_profile', '=', '1')->first();
        // for select option
        $religions = Religion::orderBy('id', 'asc')->get();
        $getBanks = Bank::orderBy('bank_name', 'asc')->get();
        $positions = Position::with('department')->orderBy('position_name', 'asc')->get();
        $projects = UserProject::projectsForSelect();

        return view('employee.print', compact('title', 'subtitle', 'employee', 'bank', 'tax', 'insurances', 'families', 'educations', 'courses', 'jobs', 'units', 'licenses', 'emergencies', 'additional', 'administrations', 'images', 'religions', 'getBanks', 'positions', 'projects', 'profile', 'activeAdministration'));
    }

    public function addImages($id, Request $request)
    {
        $employee = Employee::find($id);

        $this->validate($request, [
            'filename' => 'required',
            'filename.*' => 'image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasfile('filename')) {
            $directories = Storage::directories('public/images/' . $employee->id);
            if (count($directories) == 0) {
                $path = public_path() . '/images/' . $employee->id;
                File::makeDirectory($path, $mode = 0777, true, true);
            }
            foreach ($request->file('filename') as $image) {
                $name = $image->getClientOriginalName();
                $image->move(public_path() . '/images/' . $employee->id, $name);

                $image = new Image;
                $image->employee_id = $employee->id;
                $image->filename = $name;
                $image->is_profile = 0;

                $image->save();
            }
        }

        return redirect('employees/' . $id . '#image')->with('toast_success', 'Images uploaded successfully');
    }

    public function deleteImage($employee_id, $id)
    {
        $images = Image::where('employee_id', $employee_id)->get();
        if ($images->count() == 1) { // jika image sisa 1, hapus juga foldernya
            $image = Image::find($id);
            // delete image
            $img = public_path('images/' . $image->employee_id . '/' . $image->filename);
            if (file_exists($img)) {
                unlink($img);
                Image::where('id', $image->id)->delete();
                File::deleteDirectory(public_path('images/' . $image->employee_id));
            }
        } else {
            $image = Image::find($id);
            // delete image
            $img = public_path('images/' . $image->employee_id . '/' . $image->filename);
            if (file_exists($img)) {
                unlink($img);
                Image::where('id', $image->id)->delete();
            }
        }

        return redirect('employees/' . $image->employee_id . '#image')->with('toast_success', 'Image successfully deleted!');
    }

    public function deleteImages($employee_id)
    {
        $images = Image::where('employee_id', $employee_id)->get();
        // delete folder
        $path = public_path('images/' . $employee_id);
        if (file_exists($path)) {
            Image::where('employee_id', $employee_id)->delete();
            File::deleteDirectory($path);
        }

        // delete image
        // foreach ($images as $image) {
        //     $img = public_path('images/' . $image->employee_id . '/' . $image->filename);
        //     if (file_exists($img)) {
        //         unlink($img);
        //         Image::where('id', $image->id)->delete();
        //     }
        // }
        return redirect('employees/' . $employee_id . '#image')->with('toast_success', 'All images successfully deleted!');
    }

    public function setProfile($employee_id, $id)
    {
        $image = Image::find($id);
        $image->is_profile = 1;
        $image->save();
        Image::where('employee_id', $employee_id)->where('id', '!=', $id)->update(['is_profile' => 0]);

        return redirect('employees/' . $employee_id . '#image')->with('toast_success', 'Profile Picture Set Successfully');
    }

    public function getDepartment()
    {
        try {
            $positionId = request()->input('position_id');

            if (! $positionId || $positionId == '0') {
                return response()->json(['error' => 'Position ID is required'], 400);
            }

            $department = Department::whereHas('positions', function ($query) use ($positionId) {
                $query->whereId($positionId);
            })->orderBy('department_name', 'asc')->first();

            if (! $department) {
                return response()->json(['department_name' => null]);
            }

            return response()->json([
                'id' => $department->id,
                'department_name' => $department->department_name,
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getDepartment: ' . $e->getMessage());

            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    public function personal()
    {
        $title = 'Personal Detail';
        $subtitle = 'Personal Detail';
        $religions = Religion::where('religion_status', '1')->orderBy('id', 'asc')->get();

        return view('employee.personal', compact('subtitle', 'title', 'religions'));
    }

    public function getPersonals(Request $request)
    {
        $employee = Employee::leftJoin('religions', 'employees.religion_id', '=', 'religions.id')
            ->select('employees.*', 'employees.created_at as created_date', 'religions.religion_name')
            ->orderBy('fullname', 'asc');

        UserProject::scopeQueryToEmployeesLinkedViaAdministrations($employee, 'employees.id');

        return datatables()->of($employee)
            ->addIndexColumn()
            ->addColumn('fullname', function ($employee) {
                return $employee->fullname;
            })
            ->addColumn('emp_pob', function ($employee) {
                return $employee->emp_pob;
            })
            ->addColumn('emp_dob', function ($employee) {
                if ($employee->emp_dob == null) {
                    return null;
                } else {
                    return date('d-M-Y', strtotime($employee->emp_dob));
                }
            })
            ->addColumn('religion_name', function ($employee) {
                return $employee->religion_name;
            })
            ->addColumn('gender', function ($employee) {
                if ($employee->gender == 'male') {
                    return 'Male';
                } else {
                    return 'Female';
                }
            })
            ->addColumn('marital', function ($employee) {
                return $employee->marital;
            })
            ->addColumn('address', function ($employee) {
                return $employee->address;
            })
            ->addColumn('village', function ($employee) {
                return $employee->village;
            })
            ->addColumn('ward', function ($employee) {
                return $employee->ward;
            })
            ->addColumn('district', function ($employee) {
                return $employee->district;
            })
            ->addColumn('city', function ($employee) {
                return $employee->city;
            })
            ->addColumn('phone', function ($employee) {
                return $employee->phone;
            })
            ->filter(function ($instance) use ($request) {
                if (! empty($request->get('date1') && ! empty($request->get('date2')))) {
                    $instance->where(function ($w) use ($request) {
                        $date1 = $request->get('date1');
                        $date2 = $request->get('date2');
                        $w->whereBetween('emp_dob', [$date1, $date2]);
                    });
                }
                if (! empty($request->get('fullname'))) {
                    $instance->where(function ($w) use ($request) {
                        $fullname = $request->get('fullname');
                        $w->orWhere('fullname', 'LIKE', '%' . $fullname . '%');
                    });
                }
                if (! empty($request->get('emp_pob'))) {
                    $instance->where(function ($w) use ($request) {
                        $emp_pob = $request->get('emp_pob');
                        $w->orWhere('emp_pob', 'LIKE', '%' . $emp_pob . '%');
                    });
                }
                if (! empty($request->get('religion_name'))) {
                    $instance->where(function ($w) use ($request) {
                        $religion_name = $request->get('religion_name');
                        $w->orWhere('religion_name', 'LIKE', '%' . $religion_name . '%');
                    });
                }
                if (! empty($request->get('gender'))) {
                    $instance->where(function ($w) use ($request) {
                        $gender = $request->get('gender');
                        $w->orWhere('gender', 'LIKE', '%' . $gender . '%');
                    });
                }
                if (! empty($request->get('marital'))) {
                    $instance->where(function ($w) use ($request) {
                        $marital = $request->get('marital');
                        $w->orWhere('marital', 'LIKE', '%' . $marital . '%');
                    });
                }
                if (! empty($request->get('address'))) {
                    $instance->where(function ($w) use ($request) {
                        $address = $request->get('address');
                        $w->orWhere('address', 'LIKE', '%' . $address . '%');
                    });
                }
                if (! empty($request->get('village'))) {
                    $instance->where(function ($w) use ($request) {
                        $village = $request->get('village');
                        $w->orWhere('village', 'LIKE', '%' . $village . '%');
                    });
                }
                if (! empty($request->get('ward'))) {
                    $instance->where(function ($w) use ($request) {
                        $ward = $request->get('ward');
                        $w->orWhere('ward', 'LIKE', '%' . $ward . '%');
                    });
                }
                if (! empty($request->get('district'))) {
                    $instance->where(function ($w) use ($request) {
                        $district = $request->get('district');
                        $w->orWhere('district', 'LIKE', '%' . $district . '%');
                    });
                }
                if (! empty($request->get('city'))) {
                    $instance->where(function ($w) use ($request) {
                        $city = $request->get('city');
                        $w->orWhere('city', 'LIKE', '%' . $city . '%');
                    });
                }
                if (! empty($request->get('phone'))) {
                    $instance->where(function ($w) use ($request) {
                        $phone = $request->get('phone');
                        $w->orWhere('phone', 'LIKE', '%' . $phone . '%');
                    });
                }
            })
            ->addColumn('action', 'employee.action-personal')
            ->rawColumns(['action'])
            ->toJson();
    }

    public function export(Request $request)
    {
        if (! CompanyContext::id()) {
            return redirect()->back()->with('toast_error', 'Pilih company dulu sebelum export.');
        }

        // Generous limits for potentially large multi-sheet Excel files.
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        try {
            $ids = $this->filteredEmployeeIdsForExport($request);
            $company = Company::query()->find(CompanyContext::id());
            $code = $company?->code ?: 'company';

            Log::info('Employee export', [
                'company_id' => CompanyContext::id(),
                'filters'      => $request->only(['date1', 'date2', 'nik', 'fullname', 'department_name', 'position_name', 'project_code', 'grade_id', 'level_id', 'class', 'status', 'search']),
                'employee_count' => count($ids),
            ]);

            return (new MultipleSheetExport($ids))
                ->download('employees-' . $code . '-' . date('Y-m-d') . '.xlsx');
        } catch (\Throwable $e) {
            Log::error('Employee export failed', [
                'error'   => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
                'filters' => $request->only(['date1', 'date2', 'nik', 'fullname', 'department_name', 'position_name', 'project_code', 'grade_id', 'level_id', 'class', 'status', 'search']),
            ]);

            return redirect()->back()
                ->with('toast_error', 'Export gagal. Silakan cek log server untuk detail error.');
        }
    }

    public function import(Request $request)
    {
        if (! CompanyContext::id()) {
            return redirect()->back()->with('toast_error', 'Pilih company dulu sebelum import.');
        }

        $this->validate($request, [
            'employee' => 'required|mimes:xls,xlsx',
        ], [
            'employee.required' => 'Please select a file to import',
            'employee.mimes' => 'The file must be a file of type: xls, xlsx',
        ]);

        try {
            $import = new MultipleSheetImport;
            // $import = new PersonalImport(); ok
            // $import = new AdministrationImport(); ok
            // $import = new BankImport(); ok
            // $import = new TaxImport(); ok
            // $import = new InsuranceImport();
            Excel::import($import, $request->file('employee'));

            // Cek apakah ada validation failures manual
            $failures = collect();

            if (method_exists($import, 'sheets')) {
                foreach ($import->sheets() as $sheetName => $sheetImport) {
                    if (method_exists($sheetImport, 'failures')) {
                        foreach ($sheetImport->failures() as $failure) {
                            // Jika failure adalah objek Failure dari Laravel Excel
                            if (method_exists($failure, 'row')) {
                                $failures->push([
                                    'sheet' => method_exists($sheetImport, 'getSheetName') ? $sheetImport->getSheetName() : $sheetName,
                                    'row' => $failure->row(),
                                    'attribute' => $failure->attribute(),
                                    'value' => $failure->values()[$failure->attribute()] ?? null,
                                    'errors' => implode(', ', $failure->errors()),
                                ]);
                            } else {
                                // Jika failure adalah array dari manual failures
                                $failures->push($failure);
                            }
                        }
                    }
                }
            }

            if ($failures->isNotEmpty()) {
                return back()->with('failures', $failures);
            }

            // Check if any sheets were skipped
            $skippedSheets = session('skipped_sheets', []);
            $message = 'Data imported successfully';

            if (! empty($skippedSheets)) {
                $skippedSheetsList = implode(', ', $skippedSheets);
                $message .= ". Skipped sheets: {$skippedSheetsList}";

                // Clear the skipped sheets from session
                session()->forget('skipped_sheets');
            }

            return redirect('/employees')->with('toast_success', $message);
        } catch (ValidationException $e) {
            $failures = collect();
            $sheetName = 'Unknown';
            // Coba dapatkan nama sheet dari import_employee jika tersedia
            if (method_exists($import, 'getSheetName')) {
                $sheetName = $import->getSheetName();
            }

            foreach ($e->failures() as $failure) {
                $failures->push([
                    'sheet' => $sheetName,
                    'row' => $failure->row(),
                    'attribute' => $failure->attribute(),
                    'value' => $failure->values()[$failure->attribute()] ?? null,
                    'errors' => implode(', ', $failure->errors()),
                ]);
            }

            return back()->with('failures', $failures);
        } catch (\Throwable $e) {
            $failures = collect([
                [
                    'sheet' => 'Unknown',
                    'row' => '-',
                    'attribute' => 'System Error',
                    'value' => null,
                    'errors' => 'An error occurred during import: ' . $e->getMessage(),
                ],
            ]);

            return back()->with('failures', $failures);
        }
    }
}
