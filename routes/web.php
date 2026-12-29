<?php

use App\Http\Controllers\AccommodationController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdditionaldataController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\ApprovalPlanController;
use App\Http\Controllers\ApprovalRequestController;
use App\Http\Controllers\ApprovalStageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BondViolationController;
use App\Http\Controllers\BulkLeaveRequestController;
use App\Http\Controllers\BusinessPartnerController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebugController;
use App\Http\Controllers\DebugEmailNotificationController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DisciplinaryCriterionController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\EmployeeDisciplinaryController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\EmployeebankController;
use App\Http\Controllers\EmployeeBondController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeMutationController;
use App\Http\Controllers\EmployeeRegistrationAdminController;
use App\Http\Controllers\EmployeeRegistrationController;
use App\Http\Controllers\EmrgcallController;
use App\Http\Controllers\FamilieController;
use App\Http\Controllers\FlightReportController;
// Removed import for deleted controller
use App\Http\Controllers\FlightRequestController;
use App\Http\Controllers\FlightRequestIssuanceController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\InsuranceController;
use App\Http\Controllers\JobexperienceController;
use App\Http\Controllers\LeaveEntitlementController;
use App\Http\Controllers\LeaveReportController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\LetterCategoryController;
use App\Http\Controllers\LetterNumberController;
use App\Http\Controllers\LetterSubjectController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\NationalHolidayController;
// Removed import for deleted controller
use App\Http\Controllers\OfficialtravelController;
use App\Http\Controllers\OfficialTravelReportController;
use App\Http\Controllers\OperableunitController;
use App\Http\Controllers\OvertimeReportController;
use App\Http\Controllers\OvertimeRequestController;
// Removed import for deleted controller
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PositionController;
// Approval System Controllers
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\MeetingRoomController;
use App\Http\Controllers\RoomConsumptionRequestController;
use App\Http\Controllers\RoomConsumptionReportController;
use App\Http\Controllers\SupplyItemCategoryController;
use App\Http\Controllers\SupplyItemController;
use App\Http\Controllers\SupplyOrderController;
use App\Http\Controllers\SupplyReportController;
use App\Http\Controllers\SupplyStockInController;
use App\Http\Controllers\SupplyStockOutController;
use App\Http\Controllers\RecruitmentCandidateController;
use App\Http\Controllers\RecruitmentReportController;
use App\Http\Controllers\RecruitmentRequestController;
use App\Http\Controllers\RecruitmentSessionController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReligionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\TaxidentificationController;
use App\Http\Controllers\TerminationController;
use App\Http\Controllers\TransportationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleAssignmentController;
use App\Http\Controllers\VehicleReportController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleDocumentController;
use App\Http\Controllers\FuelBotLogController;
use App\Http\Controllers\FuelBotSubscriberController;
use App\Http\Controllers\FuelClaimController;
use App\Http\Controllers\FuelRecordController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('register', [RegisterController::class, 'index'])->name('register')->middleware('guest');
Route::post('register', [RegisterController::class, 'store']);

Route::get('login', [AuthController::class, 'getLogin'])->name('login')->middleware('guest');
Route::post('login', [AuthController::class, 'postLogin'])->name('login.post');

// PUBLIC EMPLOYEE SELF-SERVICE REGISTRATION ROUTES
Route::prefix('employee-registration')->group(function () {
    Route::get('/expired', [EmployeeRegistrationController::class, 'expired'])->name('employee.registration.expired');
    Route::get('/{token}', [EmployeeRegistrationController::class, 'showForm'])->name('employee.registration.form');
    Route::post('/{token}', [EmployeeRegistrationController::class, 'store'])->name('employee.registration.store');
    Route::post('/{token}/upload', [EmployeeRegistrationController::class, 'uploadDocument'])->name('employee.registration.upload');
    Route::get('/{token}/success', [EmployeeRegistrationController::class, 'success'])->name('employee.registration.success');
})->middleware(['throttle:10,1']); // Rate limiting

Route::group(['middleware' => ['auth']], function () {
    Route::post('company/switch', [\App\Http\Controllers\CompanySwitchController::class, 'store'])->name('company.switch');
    Route::get('companies', [\App\Http\Controllers\CompanyController::class, 'index'])->name('companies.index');
    Route::get('companies/create', [\App\Http\Controllers\CompanyController::class, 'create'])->name('companies.create');
    Route::post('companies', [\App\Http\Controllers\CompanyController::class, 'store'])->name('companies.store');
    Route::get('companies/{company}', [\App\Http\Controllers\CompanyController::class, 'show'])->name('companies.show');
    Route::get('companies/{company}/edit', [\App\Http\Controllers\CompanyController::class, 'edit'])->name('companies.edit');
    Route::put('companies/{company}', [\App\Http\Controllers\CompanyController::class, 'update'])->name('companies.update');
    // Route::get('/', [ProfileController::class, 'dashboard'])->name('dashboard');
    Route::get('dashboard/getHobpn', [ProfileController::class, 'getHobpn'])->name('hobpn.list');
    Route::get('dashboard/getBojkt', [ProfileController::class, 'getBojkt'])->name('bojkt.list');
    Route::get('dashboard/getKpuc', [ProfileController::class, 'getKpuc'])->name('kpuc.list');
    Route::get('dashboard/getSbi', [ProfileController::class, 'getSbi'])->name('sbi.list');
    Route::get('dashboard/getGpk', [ProfileController::class, 'getGpk'])->name('gpk.list');
    Route::get('dashboard/getBek', [ProfileController::class, 'getBek'])->name('bek.list');
    Route::get('dashboard/getAps', [ProfileController::class, 'getAps'])->name('aps.list');
    // Route::get('dashboard/getEmployee', [ProfileController::class, 'getEmployee'])->name('employee.list');
    // Route::get('dashboard/getTermination', [ProfileController::class, 'getTermination'])->name('termination.list');
    // Route::get('dashboard/getContract', [ProfileController::class, 'getContract'])->name('contract.list');
    // Route::post('dashboard/sendEmail', [ProfileController::class, 'sendEmail'])->name('sendEmail');

    // New project summary routes
    Route::get('summary/project/{projectId}', [ProfileController::class, 'projectSummary'])->name('projects.summary');
    Route::get('summary/project/{projectId}/employees', [ProfileController::class, 'getEmployeesByProject'])->name('projects.employees');

    // New department summary routes
    Route::get('summary/department/{departmentId}', [ProfileController::class, 'departmentSummary'])->name('departments.summary');
    Route::get('summary/department/{departmentId}/employees', [ProfileController::class, 'getEmployeesByDepartment'])->name('departments.employees');

    // New employee classification routes
    Route::get('summary/staff', [ProfileController::class, 'staffSummary'])->name('employees.staff');
    Route::get('summary/staff/employees', [ProfileController::class, 'getStaffEmployees'])->name('employees.staff.list');
    Route::get('summary/employment', [ProfileController::class, 'employmentSummary'])->name('employees.employment');
    Route::get('summary/employment/employees', [ProfileController::class, 'getEmploymentEmployees'])->name('employees.employment.list');
    Route::get('summary/birthday', [ProfileController::class, 'birthdaySummary'])->name('employees.birthday');
    Route::get('summary/birthday/employees', [ProfileController::class, 'getBirthdayEmployees'])->name('employees.birthday.list');

    // Profile routes
    Route::get('profile/my-profile', [ProfileController::class, 'myProfile'])->name('profile.my-profile');
    Route::get('profile/my-profile/inventories/data', [ProfileController::class, 'inventoriesData'])
        ->name('profile.inventories.data');
    Route::get('profile/change-password', [ProfileController::class, 'showChangePasswordForm'])->name('profile.change-password');
    Route::put('profile/change-password', [ProfileController::class, 'updatePassword'])->name('profile.change-password.update');

    Route::get('/', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/pending-recommendations', [DashboardController::class, 'pendingRecommendations'])->name('dashboard.pendingRecommendations');
    Route::get('/dashboard/pending-approvals', [DashboardController::class, 'pendingApprovals'])->name('dashboard.pendingApprovals');
    Route::get('/dashboard/pending-arrivals', [DashboardController::class, 'pendingArrivals'])->name('dashboard.pendingArrivals');
    Route::get('/dashboard/pending-departures', [DashboardController::class, 'pendingDepartures'])->name('dashboard.pendingDepartures');

    // Split dashboard routes
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/employees', [DashboardController::class, 'employee'])->name('employees');
        Route::get('/official-travel', [DashboardController::class, 'officialTravel'])->name('officialtravel');
        Route::get('/recruitment', [DashboardController::class, 'recruitment'])->name('recruitment');
        Route::get('/letter-administration', [DashboardController::class, 'letterAdministration'])->name('letter-administration');
        Route::get('/leave-management', [DashboardController::class, 'leaveManagement'])->name('leave-management');
        Route::get('/flight-management', [DashboardController::class, 'flightManagement'])->name('flight-management');
        Route::get('/overtime-management', [DashboardController::class, 'overtimeManagement'])
            ->name('overtime-management')
            ->middleware('permission:overtime-requests.show');
        Route::get('/room-consumption', [DashboardController::class, 'roomConsumptionManagement'])
            ->name('room-consumption')
            ->middleware('permission:room-consumption-requests.show');
        Route::get('/room-consumption/calendar-events', [DashboardController::class, 'roomConsumptionCalendarEvents'])
            ->name('room-consumption.calendar-events')
            ->middleware('permission:room-consumption-requests.show');
        Route::get('/supplies-management', [DashboardController::class, 'suppliesManagement'])
            ->name('supplies-management')
            ->middleware('permission:supplies.dashboard.show');
        Route::get('/vehicles', [DashboardController::class, 'vehicles'])
            ->name('vehicles')
            ->middleware('permission:vehicles.show');
        Route::get('/personal', [DashboardController::class, 'personal'])->name('personal');
    });

    // Dashboard Employee routes
    Route::get('/dashboard/employees-by-department', [DashboardController::class, 'employeesByDepartment'])->name('dashboard.employeesByDepartment');
    Route::get('/dashboard/employees-by-project', [DashboardController::class, 'employeesByProject'])->name('dashboard.employeesByProject');
    Route::get('/dashboard/recent-employees', [DashboardController::class, 'recentEmployees'])->name('dashboard.recentEmployees');

    // Dashboard Letter Administration routes
    Route::get('/dashboard/letters-by-category', [DashboardController::class, 'lettersByCategory'])->name('dashboard.lettersByCategory');
    Route::get('/dashboard/recent-letters', [DashboardController::class, 'recentLetters'])->name('dashboard.recentLetters');
    Route::get('/dashboard/letter-administration-stats', [DashboardController::class, 'letterAdministrationStats'])->name('dashboard.letterAdministrationStats');

    // Dashboard Leave Management routes
    Route::get('/dashboard/leave-management/open-requests', [DashboardController::class, 'openLeaveRequests'])->name('dashboard.leave-management.open-requests');
    Route::get('/dashboard/leave-management/pending-cancellations', [DashboardController::class, 'pendingCancellations'])->name('dashboard.leave-management.pending-cancellations');
    Route::get('/dashboard/leave-management/paid-leave-without-docs', [DashboardController::class, 'paidLeaveWithoutDocs'])->name('dashboard.leave-management.paid-leave-without-docs');
    Route::get('/dashboard/leave-management/search-employees', [DashboardController::class, 'searchEmployeeEntitlements'])->name('dashboard.leave-management.search-employees');
    Route::get('/dashboard/leave-management/employees-without-entitlements', [DashboardController::class, 'employeesWithoutEntitlements'])->name('dashboard.leave-management.employees-without-entitlements');
    Route::get('/dashboard/leave-management/employees-with-expiring-entitlements', [DashboardController::class, 'employeesWithExpiringEntitlements'])->name('dashboard.leave-management.employees-with-expiring-entitlements');
    Route::get('/dashboard/leave-management/stats', [DashboardController::class, 'leaveManagementStats'])->name('dashboard.leave-management.stats');

    Route::post('logout', [AuthController::class, 'logout']);

    // ADMINISTRATOR ROUTES

    Route::get('users/data', [UserController::class, 'getUsers'])->name('users.data');
    Route::resource('users', UserController::class);

    Route::get('roles/data', [RoleController::class, 'getRoles'])->name('roles.data');
    Route::resource('roles', RoleController::class);

    Route::get('permissions/data', [PermissionController::class, 'getPermissions'])->name('permissions.data');
    Route::resource('permissions', PermissionController::class);

    Route::get('activity-logs/data', [ActivityLogController::class, 'data'])->name('activity-logs.data');
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    Route::get('activity-logs/{id}', [ActivityLogController::class, 'show'])->name('activity-logs.show');

    // DEBUG ROUTES
    Route::prefix('debug')->name('debug.')->group(function () {
        Route::get('/', [DebugController::class, 'index'])->name('index');
        Route::get('/email-notifications', [DebugEmailNotificationController::class, 'index'])->name('email-notifications.index');
        Route::post('/email-notifications/preview', [DebugEmailNotificationController::class, 'preview'])->name('email-notifications.preview');
        Route::post('/email-notifications/send', [DebugEmailNotificationController::class, 'send'])->name('email-notifications.send');
        Route::post('/email-notifications/litmus', [DebugEmailNotificationController::class, 'litmus'])->name('email-notifications.litmus');
        Route::post('/truncate/employees', [DebugController::class, 'truncateEmployees'])->name('truncate.employees');
        Route::post('/truncate/administrations', [DebugController::class, 'truncateAdministrations'])->name('truncate.administrations');
        Route::post('/truncate/employeebanks', [DebugController::class, 'truncateEmployeebanks'])->name('truncate.employeebanks');
        Route::post('/truncate/taxidentifications', [DebugController::class, 'truncateTaxidentifications'])->name('truncate.taxidentifications');
        Route::post('/truncate/insurances', [DebugController::class, 'truncateInsurances'])->name('truncate.insurances');
        Route::post('/truncate/licenses', [DebugController::class, 'truncateLicenses'])->name('truncate.licenses');
        Route::post('/truncate/families', [DebugController::class, 'truncateFamilies'])->name('truncate.families');
        Route::post('/truncate/educations', [DebugController::class, 'truncateEducations'])->name('truncate.educations');
        Route::post('/truncate/courses', [DebugController::class, 'truncateCourses'])->name('truncate.courses');
        Route::post('/truncate/jobexperiences', [DebugController::class, 'truncateJobexperiences'])->name('truncate.jobexperiences');
        Route::post('/truncate/operableunits', [DebugController::class, 'truncateOperableunits'])->name('truncate.operableunits');
        Route::post('/truncate/emrgcalls', [DebugController::class, 'truncateEmrgcalls'])->name('truncate.emrgcalls');
        Route::post('/truncate/additionaldatas', [DebugController::class, 'truncateAdditionaldatas'])->name('truncate.additionaldatas');

        // Recruitment tables truncate routes
        Route::post('/truncate/recruitment-requests', [DebugController::class, 'truncateRecruitmentRequests'])->name('truncate.recruitment_requests');
        Route::post('/truncate/recruitment-candidates', [DebugController::class, 'truncateRecruitmentCandidates'])->name('truncate.recruitment_candidates');
        Route::post('/truncate/recruitment-sessions', [DebugController::class, 'truncateRecruitmentSessions'])->name('truncate.recruitment_sessions');
        Route::post('/truncate/recruitment-stages', [DebugController::class, 'truncateRecruitmentStages'])->name('truncate.recruitment_stages');
        Route::post('/truncate/recruitment-all', [DebugController::class, 'truncateRecruitmentAll'])->name('truncate.recruitment_all');

        // Letter tables truncate routes
        Route::post('/truncate/letter-numbers', [DebugController::class, 'truncateLetterNumbers'])->name('truncate.letter_numbers');
        Route::post('/truncate/letter-categories', [DebugController::class, 'truncateLetterCategories'])->name('truncate.letter_categories');
        Route::post('/truncate/letter-subjects', [DebugController::class, 'truncateLetterSubjects'])->name('truncate.letter_subjects');
        Route::post('/truncate/letter-all', [DebugController::class, 'truncateLetterAll'])->name('truncate.letter_all');

        Route::post('/truncate/all', [DebugController::class, 'truncateAll'])->name('truncate.all');
    });

    // MASTER DATA ROUTES

    Route::get('banks/data', [BankController::class, 'getBanks'])->name('banks.data');
    Route::resource('banks', BankController::class)->except(['show', 'create', 'edit']);

    Route::get('religions/data', [ReligionController::class, 'getReligions'])->name('religions.data');
    Route::resource('religions', ReligionController::class)->except(['show', 'create', 'edit']);

    Route::get('projects/data', [ProjectController::class, 'getProjects'])->name('projects.data');
    Route::resource('projects', ProjectController::class)->except(['show', 'create', 'edit']);

    Route::get('departments/data', [DepartmentController::class, 'getDepartments'])->name('departments.data');
    Route::post('departments/import', [DepartmentController::class, 'import'])->name('departments.import');
    Route::resource('departments', DepartmentController::class)->except(['show', 'create', 'edit']);

    Route::get('positions/data', [PositionController::class, 'getPositions'])->name('positions.data');
    Route::post('positions/import', [PositionController::class, 'import'])->name('positions.import');
    Route::get('positions/export', [PositionController::class, 'export'])->name('positions.export');
    Route::resource('positions', PositionController::class)->except(['show', 'create', 'edit']);

    Route::get('grades/data', [GradeController::class, 'getGrades'])->name('grades.data');
    Route::get('levels/data', [LevelController::class, 'getLevels'])->name('levels.data');

    Route::get('transportations/data', [TransportationController::class, 'getTransportations'])->name('transportations.data');
    Route::resource('transportations', TransportationController::class)->except(['show', 'create', 'edit']);

    Route::get('accommodations/data', [AccommodationController::class, 'getAccommodations'])->name('accommodations.data');
    Route::resource('accommodations', AccommodationController::class);

    // Meeting Rooms (RCR master)
    Route::get('meeting-rooms/data', [MeetingRoomController::class, 'data'])->name('meeting-rooms.data');
    Route::get('meeting-rooms/by-project', [MeetingRoomController::class, 'byProject'])->name('meeting-rooms.by-project');
    Route::resource('meeting-rooms', MeetingRoomController::class)->except(['show', 'create', 'edit']);

    Route::prefix('vehicle-reports')->name('vehicle-reports.')->group(function () {
        Route::get('/', [VehicleReportController::class, 'index'])->name('index');
        Route::get('foa', [VehicleReportController::class, 'foa'])->name('foa');
        Route::get('foa/data', [VehicleReportController::class, 'foaData'])->name('foa.data');
        Route::get('foa/export', [VehicleReportController::class, 'exportFoa'])->name('foa.export');
    });

    // GAMMA SECTION - Form of Assignment (FOA)
    Route::prefix('vehicle-assignments')->name('vehicle-assignments.')->group(function () {
        Route::get('data', [VehicleAssignmentController::class, 'data'])->name('data');
        Route::get('my-trips', [VehicleAssignmentController::class, 'myTrips'])->name('my-trips');
        Route::get('my-trips/data', [VehicleAssignmentController::class, 'myTripsData'])->name('my-trips.data');
        Route::get('my-trips/{vehicleAssignment}', [VehicleAssignmentController::class, 'myTripsShow'])->name('my-trips.show');
        Route::post('my-trips/{vehicleAssignment}/start', [VehicleAssignmentController::class, 'myTripsStart'])->name('my-trips.start');
        Route::put('my-trips/{vehicleAssignment}/stops', [VehicleAssignmentController::class, 'myTripsUpdateStops'])->name('my-trips.update-stops');
        Route::post('my-trips/{vehicleAssignment}/stops', [VehicleAssignmentController::class, 'myTripsAddStop'])->name('my-trips.add-stop');
        Route::patch('my-trips/{vehicleAssignment}/destinations', [VehicleAssignmentController::class, 'myTripsAdjustDestinations'])
            ->name('my-trips.adjustDestinations');
        Route::post('my-trips/{vehicleAssignment}/close', [VehicleAssignmentController::class, 'myTripsClose'])->name('my-trips.close');

        Route::get('/', [VehicleAssignmentController::class, 'index'])->name('index');
        Route::get('create', [VehicleAssignmentController::class, 'create'])->name('create');
        Route::post('/', [VehicleAssignmentController::class, 'store'])->name('store');

        Route::post('{vehicleAssignment}/issue', [VehicleAssignmentController::class, 'issue'])->name('issue');
        Route::post('{vehicleAssignment}/cancel', [VehicleAssignmentController::class, 'cancel'])->name('cancel');
        Route::post('{vehicleAssignment}/close', [VehicleAssignmentController::class, 'close'])->name('close');
        Route::patch('{vehicleAssignment}/destinations', [VehicleAssignmentController::class, 'adjustDestinations'])
            ->name('adjustDestinations');
        Route::put('{vehicleAssignment}/stops', [VehicleAssignmentController::class, 'updateStops'])
            ->name('updateStops');
        Route::get('{vehicleAssignment}/print', [VehicleAssignmentController::class, 'print'])->name('print');
        Route::get('{vehicleAssignment}/edit', [VehicleAssignmentController::class, 'edit'])->name('edit');
        Route::put('{vehicleAssignment}', [VehicleAssignmentController::class, 'update'])->name('update');
        Route::delete('{vehicleAssignment}', [VehicleAssignmentController::class, 'destroy'])->name('destroy');
        Route::get('{vehicleAssignment}', [VehicleAssignmentController::class, 'show'])->name('show');
    });

    // GAMMA SECTION - Vehicles (Light Vehicle monitoring + fuel)
    Route::prefix('vehicles')->name('vehicles.')->group(function () {
        Route::get('data', [VehicleController::class, 'data'])->name('data');
        Route::get('export', [VehicleController::class, 'export'])->name('export');
        Route::get('template', [VehicleController::class, 'template'])->name('template');
        Route::post('import', [VehicleController::class, 'import'])->name('import');
        Route::get('arkfleet/equipments', [VehicleController::class, 'arkfleetEquipments'])->name('arkfleet.equipments');

        Route::post('{vehicle}/documents', [VehicleDocumentController::class, 'store'])->name('documents.store');
        Route::put('{vehicle}/documents/{document}', [VehicleDocumentController::class, 'update'])->name('documents.update');
        Route::delete('{vehicle}/documents/{document}', [VehicleDocumentController::class, 'destroy'])->name('documents.destroy');
        Route::get('{vehicle}/documents/{document}/download', [VehicleDocumentController::class, 'download'])
            ->name('documents.download');

        Route::get('/', [VehicleController::class, 'index'])->name('index');
        Route::get('create', [VehicleController::class, 'create'])->name('create');
        Route::post('/', [VehicleController::class, 'store'])->name('store');
        Route::get('{vehicle}', [VehicleController::class, 'show'])->name('show');
        Route::get('{vehicle}/edit', [VehicleController::class, 'edit'])->name('edit');
        Route::put('{vehicle}', [VehicleController::class, 'update'])->name('update');
        Route::delete('{vehicle}', [VehicleController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('fuel-records')->name('fuel-records.')->group(function () {
        // Driver My Features (before {fuelRecord} bindings)
        Route::get('my-requests', [FuelRecordController::class, 'myRequests'])->name('my-requests');
        Route::get('my-requests/create', [FuelRecordController::class, 'myRequestsCreate'])->name('my-requests.create');
        Route::post('my-requests/parse-receipt', [FuelRecordController::class, 'myRequestsParseReceipt'])->name('my-requests.parse-receipt');
        Route::get('my-requests/receipt-temp', [FuelRecordController::class, 'myReceiptTemp'])->name('my-requests.receipt-temp');
        Route::post('my-requests', [FuelRecordController::class, 'myRequestsStore'])->name('my-requests.store');
        Route::get('my-requests/{fuelRecord}', [FuelRecordController::class, 'myRequestsShow'])->name('my-requests.show');
        Route::get('my-requests/{fuelRecord}/edit', [FuelRecordController::class, 'myRequestsEdit'])->name('my-requests.edit');
        Route::put('my-requests/{fuelRecord}', [FuelRecordController::class, 'myRequestsUpdate'])->name('my-requests.update');

        // Office verification queue
        Route::get('pending', [FuelRecordController::class, 'pendingVerification'])->name('pending');
        Route::get('pending/data', [FuelRecordController::class, 'pendingVerificationData'])->name('pending.data');
        Route::post('{fuelRecord}/verify', [FuelRecordController::class, 'verify'])->name('verify');
        Route::post('{fuelRecord}/reject', [FuelRecordController::class, 'reject'])->name('reject');

        Route::get('{fuelRecord}/receipt', [FuelRecordController::class, 'myReceipt'])->name('receipt');

        Route::get('data', [FuelRecordController::class, 'data'])->name('data');
        Route::get('/', [FuelRecordController::class, 'index'])->name('index');
        Route::get('create', [FuelRecordController::class, 'create'])->name('create');
        Route::post('/', [FuelRecordController::class, 'store'])->name('store');
        Route::get('{fuelRecord}', [FuelRecordController::class, 'show'])->name('show');
        Route::get('{fuelRecord}/edit', [FuelRecordController::class, 'edit'])->name('edit');
        Route::put('{fuelRecord}', [FuelRecordController::class, 'update'])->name('update');
        Route::delete('{fuelRecord}', [FuelRecordController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('fuel-claims')->name('fuel-claims.')->group(function () {
        Route::get('data', [FuelClaimController::class, 'data'])->name('data');
        Route::get('/', [FuelClaimController::class, 'index'])->name('index');
        Route::get('create', [FuelClaimController::class, 'create'])->name('create');
        Route::post('/', [FuelClaimController::class, 'store'])->name('store');
        Route::get('{fuelClaim}', [FuelClaimController::class, 'show'])->name('show');
        Route::get('{fuelClaim}/print', [FuelClaimController::class, 'print'])->name('print');
        Route::post('{fuelClaim}/receipts', [FuelClaimController::class, 'addReceipts'])->name('receipts.store');
        Route::put('{fuelClaim}/receipts/{fuelRecord}', [FuelClaimController::class, 'updateReceipt'])->name('receipts.update');
        Route::delete('{fuelClaim}/receipts/{fuelRecord}', [FuelClaimController::class, 'removeReceipt'])->name('receipts.destroy');
        Route::post('{fuelClaim}/ready', [FuelClaimController::class, 'markReady'])->name('ready');
        Route::post('{fuelClaim}/cancel', [FuelClaimController::class, 'cancel'])->name('cancel');
        Route::delete('{fuelClaim}', [FuelClaimController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('fuel-bot-subscribers')->name('fuel-bot-subscribers.')->group(function () {
        Route::get('data', [FuelBotSubscriberController::class, 'data'])->name('data');
        Route::get('/', [FuelBotSubscriberController::class, 'index'])->name('index');
        Route::post('/', [FuelBotSubscriberController::class, 'store'])->name('store');
        Route::put('{fuelBotSubscriber}', [FuelBotSubscriberController::class, 'update'])->name('update');
        Route::delete('{fuelBotSubscriber}', [FuelBotSubscriberController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('fuel-bot-logs')->name('fuel-bot-logs.')->group(function () {
        Route::get('data', [FuelBotLogController::class, 'data'])->name('data');
        Route::get('/', [FuelBotLogController::class, 'index'])->name('index');
        Route::get('{fuelBotLog}', [FuelBotLogController::class, 'show'])->name('show');
        Route::get('{fuelBotLog}/receipt', [FuelBotLogController::class, 'receipt'])->name('receipt');
    });

    // Room & Consumption Requests
    Route::prefix('room-consumption-requests')->name('room-consumption-requests.')->group(function () {
        Route::get('my-requests/data', [RoomConsumptionRequestController::class, 'myRequestsData'])->name('my-requests.data');
        Route::get('my-requests/create', [RoomConsumptionRequestController::class, 'myRequestsCreate'])->name('my-requests.create');
        Route::post('my-requests', [RoomConsumptionRequestController::class, 'myRequestsStore'])->name('my-requests.store');
        Route::get('my-requests/{roomConsumptionRequest}/edit', [RoomConsumptionRequestController::class, 'myRequestsEdit'])->name('my-requests.edit');
        Route::put('my-requests/{roomConsumptionRequest}', [RoomConsumptionRequestController::class, 'myRequestsUpdate'])->name('my-requests.update');
        Route::delete('my-requests/{roomConsumptionRequest}', [RoomConsumptionRequestController::class, 'myRequestsDestroy'])->name('my-requests.destroy');
        Route::post('my-requests/{roomConsumptionRequest}/submit', [RoomConsumptionRequestController::class, 'myRequestsSubmitForApproval'])->name('my-requests.submit');
        Route::post('my-requests/{roomConsumptionRequest}/cancel', [RoomConsumptionRequestController::class, 'myRequestsCancel'])->name('my-requests.cancel');
        Route::post('my-requests/{roomConsumptionRequest}/request-zoom', [RoomConsumptionRequestController::class, 'myRequestsRequestZoomMeeting'])->name('my-requests.request-zoom');
        Route::post('my-requests/{roomConsumptionRequest}/sync-zoom', [RoomConsumptionRequestController::class, 'myRequestsSyncZoomMeeting'])->name('my-requests.sync-zoom');
        Route::post('my-requests/{roomConsumptionRequest}/reset-zoom-it-wo', [RoomConsumptionRequestController::class, 'myRequestsResetZoomItWoDebug'])->name('my-requests.reset-zoom-it-wo');
        Route::get('my-requests/{roomConsumptionRequest}', [RoomConsumptionRequestController::class, 'myRequestShow'])->name('my-requests.show');
        Route::get('my-requests', [RoomConsumptionRequestController::class, 'myRequests'])->name('my-requests');

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [RoomConsumptionReportController::class, 'index'])->name('index');
            Route::get('/request-monitoring', [RoomConsumptionReportController::class, 'requestMonitoring'])->name('request-monitoring');
            Route::get('/request-monitoring/data', [RoomConsumptionReportController::class, 'requestMonitoringData'])->name('request-monitoring.data');
            Route::get('/request-monitoring/export', [RoomConsumptionReportController::class, 'exportRequestMonitoring'])->name('request-monitoring.export');
        });

        Route::get('zoom-availability', [RoomConsumptionRequestController::class, 'zoomAvailability'])->name('zoom-availability');
        Route::get('data', [RoomConsumptionRequestController::class, 'data'])->name('data');
        Route::get('create', [RoomConsumptionRequestController::class, 'create'])->name('create');
        Route::post('/', [RoomConsumptionRequestController::class, 'store'])->name('store');
        Route::get('{roomConsumptionRequest}/edit', [RoomConsumptionRequestController::class, 'edit'])->name('edit');
        Route::put('{roomConsumptionRequest}', [RoomConsumptionRequestController::class, 'update'])->name('update');
        Route::delete('{roomConsumptionRequest}', [RoomConsumptionRequestController::class, 'destroy'])->name('destroy');
        Route::post('{roomConsumptionRequest}/submit', [RoomConsumptionRequestController::class, 'submitForApproval'])->name('submit');
        Route::post('{roomConsumptionRequest}/cancel', [RoomConsumptionRequestController::class, 'cancel'])->name('cancel');
        Route::post('{roomConsumptionRequest}/request-zoom', [RoomConsumptionRequestController::class, 'requestZoomMeeting'])->name('request-zoom');
        Route::post('{roomConsumptionRequest}/sync-zoom', [RoomConsumptionRequestController::class, 'syncZoomMeeting'])->name('sync-zoom');
        Route::post('{roomConsumptionRequest}/reset-zoom-it-wo', [RoomConsumptionRequestController::class, 'resetZoomItWoDebug'])->name('reset-zoom-it-wo');
        Route::get('{roomConsumptionRequest}/print', [RoomConsumptionRequestController::class, 'print'])->name('print');
        Route::get('{roomConsumptionRequest}', [RoomConsumptionRequestController::class, 'show'])->name('show');
        Route::get('/', [RoomConsumptionRequestController::class, 'index'])->name('index');
    });

    // GAMMA — Supplies (item categories / catalog / stock in / stock out / orders)
    Route::prefix('supplies')->name('supplies.')->group(function () {
        Route::get('/', fn () => redirect()->route('supplies.catalog.index'))->name('index');

        Route::get('item-categories/data', [SupplyItemCategoryController::class, 'data'])->name('item-categories.data');
        Route::get('item-categories', [SupplyItemCategoryController::class, 'index'])->name('item-categories.index');
        Route::post('item-categories', [SupplyItemCategoryController::class, 'store'])->name('item-categories.store');
        Route::put('item-categories/{supplyItemCategory}', [SupplyItemCategoryController::class, 'update'])->name('item-categories.update');
        Route::delete('item-categories/{supplyItemCategory}', [SupplyItemCategoryController::class, 'destroy'])->name('item-categories.destroy');

        Route::get('catalog/data', [SupplyItemController::class, 'data'])->name('catalog.data');
        Route::get('catalog/search', [SupplyItemController::class, 'search'])->name('catalog.search');
        Route::get('catalog/export', [SupplyItemController::class, 'export'])->name('catalog.export');
        Route::get('catalog/template', [SupplyItemController::class, 'template'])->name('catalog.template');
        Route::post('catalog/import', [SupplyItemController::class, 'import'])->name('catalog.import');
        Route::get('catalog', [SupplyItemController::class, 'index'])->name('catalog.index');
        Route::post('catalog', [SupplyItemController::class, 'store'])->name('catalog.store');
        Route::put('catalog/{supplyItem}', [SupplyItemController::class, 'update'])->name('catalog.update');
        Route::delete('catalog/{supplyItem}', [SupplyItemController::class, 'destroy'])->name('catalog.destroy');

        Route::get('stock-ins/data', [SupplyStockInController::class, 'data'])->name('stock-ins.data');
        Route::get('stock-ins/export', [SupplyStockInController::class, 'export'])->name('stock-ins.export');
        Route::get('stock-ins/template', [SupplyStockInController::class, 'template'])->name('stock-ins.template');
        Route::post('stock-ins/import', [SupplyStockInController::class, 'import'])->name('stock-ins.import');
        Route::get('stock-ins/create', [SupplyStockInController::class, 'create'])->name('stock-ins.create');
        Route::get('stock-ins', [SupplyStockInController::class, 'index'])->name('stock-ins.index');
        Route::post('stock-ins', [SupplyStockInController::class, 'store'])->name('stock-ins.store');
        Route::get('stock-ins/{supplyStockIn}/edit', [SupplyStockInController::class, 'edit'])->name('stock-ins.edit');
        Route::put('stock-ins/{supplyStockIn}', [SupplyStockInController::class, 'update'])->name('stock-ins.update');
        Route::get('stock-ins/{supplyStockIn}/print', [SupplyStockInController::class, 'print'])->name('stock-ins.print');
        Route::get('stock-ins/{supplyStockIn}', [SupplyStockInController::class, 'show'])->name('stock-ins.show');
        Route::delete('stock-ins/{supplyStockIn}', [SupplyStockInController::class, 'destroy'])->name('stock-ins.destroy');

        Route::get('stock-outs/data', [SupplyStockOutController::class, 'data'])->name('stock-outs.data');
        Route::get('stock-outs/export', [SupplyStockOutController::class, 'export'])->name('stock-outs.export');
        Route::get('stock-outs/template', [SupplyStockOutController::class, 'template'])->name('stock-outs.template');
        Route::post('stock-outs/import', [SupplyStockOutController::class, 'import'])->name('stock-outs.import');
        Route::get('stock-outs/create', [SupplyStockOutController::class, 'create'])->name('stock-outs.create');
        Route::get('stock-outs', [SupplyStockOutController::class, 'index'])->name('stock-outs.index');
        Route::post('stock-outs', [SupplyStockOutController::class, 'store'])->name('stock-outs.store');
        Route::get('stock-outs/{supplyStockOut}/edit', [SupplyStockOutController::class, 'edit'])->name('stock-outs.edit');
        Route::put('stock-outs/{supplyStockOut}', [SupplyStockOutController::class, 'update'])->name('stock-outs.update');
        Route::get('stock-outs/{supplyStockOut}/print', [SupplyStockOutController::class, 'print'])->name('stock-outs.print');
        Route::get('stock-outs/{supplyStockOut}', [SupplyStockOutController::class, 'show'])->name('stock-outs.show');
        Route::delete('stock-outs/{supplyStockOut}', [SupplyStockOutController::class, 'destroy'])->name('stock-outs.destroy');

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [SupplyReportController::class, 'index'])->name('index');
            Route::get('/stock-card', [SupplyReportController::class, 'stockCard'])->name('stock-card');
            Route::get('/stock-card/data', [SupplyReportController::class, 'stockCardData'])->name('stock-card.data');
            Route::get('/stock-card/export', [SupplyReportController::class, 'exportStockCard'])->name('stock-card.export');
            Route::get('/stock-movement', [SupplyReportController::class, 'stockMovement'])->name('stock-movement');
            Route::get('/stock-movement/data', [SupplyReportController::class, 'stockMovementData'])->name('stock-movement.data');
            Route::get('/stock-movement/export', [SupplyReportController::class, 'exportStockMovement'])->name('stock-movement.export');
            Route::get('/order-monitoring', [SupplyReportController::class, 'orderMonitoring'])->name('order-monitoring');
            Route::get('/order-monitoring/data', [SupplyReportController::class, 'orderMonitoringData'])->name('order-monitoring.data');
            Route::get('/order-monitoring/export', [SupplyReportController::class, 'exportOrderMonitoring'])->name('order-monitoring.export');
            Route::get('/order-fulfillment', [SupplyReportController::class, 'orderFulfillment'])->name('order-fulfillment');
            Route::get('/order-fulfillment/data', [SupplyReportController::class, 'orderFulfillmentData'])->name('order-fulfillment.data');
            Route::get('/order-fulfillment/export', [SupplyReportController::class, 'exportOrderFulfillment'])->name('order-fulfillment.export');
        });

        Route::prefix('orders')->name('orders.')->group(function () {
            Route::get('my-orders/data', [SupplyOrderController::class, 'myOrdersData'])->name('my-orders.data');
            Route::get('my-orders/create', [SupplyOrderController::class, 'myOrdersCreate'])->name('my-orders.create');
            Route::post('my-orders', [SupplyOrderController::class, 'myOrdersStore'])->name('my-orders.store');
            Route::get('my-orders/{supplyOrder}/edit', [SupplyOrderController::class, 'myOrdersEdit'])->name('my-orders.edit');
            Route::put('my-orders/{supplyOrder}', [SupplyOrderController::class, 'myOrdersUpdate'])->name('my-orders.update');
            Route::post('my-orders/{supplyOrder}/submit', [SupplyOrderController::class, 'myOrdersSubmitForApproval'])->name('my-orders.submit');
            Route::post('my-orders/{supplyOrder}/cancel', [SupplyOrderController::class, 'myOrdersCancel'])->name('my-orders.cancel');
            Route::get('my-orders/{supplyOrder}/print', [SupplyOrderController::class, 'myOrderPrint'])->name('my-orders.print');
            Route::get('my-orders/{supplyOrder}', [SupplyOrderController::class, 'myOrderShow'])->name('my-orders.show');
            Route::get('my-orders', [SupplyOrderController::class, 'myOrders'])->name('my-orders');

            Route::get('data', [SupplyOrderController::class, 'data'])->name('data');
            Route::get('create', [SupplyOrderController::class, 'create'])->name('create');
            Route::post('/', [SupplyOrderController::class, 'store'])->name('store');
            Route::get('{supplyOrder}/edit', [SupplyOrderController::class, 'edit'])->name('edit');
            Route::put('{supplyOrder}', [SupplyOrderController::class, 'update'])->name('update');
            Route::delete('{supplyOrder}', [SupplyOrderController::class, 'destroy'])->name('destroy');
            Route::post('{supplyOrder}/submit', [SupplyOrderController::class, 'submitForApproval'])->name('submit');
            Route::post('{supplyOrder}/cancel', [SupplyOrderController::class, 'cancel'])->name('cancel');
            Route::post('{supplyOrder}/close', [SupplyOrderController::class, 'close'])->name('close');
            Route::get('{supplyOrder}/print', [SupplyOrderController::class, 'print'])->name('print');
            Route::get('{supplyOrder}', [SupplyOrderController::class, 'show'])->name('show');
            Route::get('/', [SupplyOrderController::class, 'index'])->name('index');
        });
    });

    Route::get('grades/data', [GradeController::class, 'getGrades'])->name('grades.data');
    Route::post('grades/status/{id}', [GradeController::class, 'changeStatus'])->name('grades.status');
    Route::resource('grades', GradeController::class);

    Route::get('levels/data', [LevelController::class, 'getLevels'])->name('levels.data');
    Route::post('levels/status/{id}', [LevelController::class, 'changeStatus'])->name('levels.status');
    Route::resource('levels', LevelController::class);

    // APPS

    // OFFICIAL TRAVEL ROUTES
    // Self-service routes for user role (must be before resource route to avoid conflicts)
    Route::get('officialtravels/my-requests', [OfficialtravelController::class, 'myTravels'])->name('officialtravels.my-travels');
    Route::get('officialtravels/my-requests/create', [OfficialtravelController::class, 'myTravelsCreate'])->name('officialtravels.my-travels.create');
    Route::post('officialtravels/my-requests', [OfficialtravelController::class, 'myTravelsStore'])->name('officialtravels.my-travels.store');
    Route::get('officialtravels/my-requests/data', [OfficialtravelController::class, 'myTravelsData'])->name('officialtravels.my-travels.data');
    Route::get('officialtravels/my-requests/{id}/edit', [OfficialtravelController::class, 'myTravelsEdit'])->name('officialtravels.my-travels.edit');
    Route::put('officialtravels/my-requests/{id}', [OfficialtravelController::class, 'myTravelsUpdate'])->name('officialtravels.my-travels.update');
    Route::get('officialtravels/my-requests/{id}', [OfficialtravelController::class, 'myTravelsShow'])->name('officialtravels.my-travels.show');
    Route::get('officialtravels/data', [OfficialtravelController::class, 'getOfficialtravels'])->name('officialtravels.data');
    Route::prefix('officialtravels/reports')->name('officialtravels.reports.')->group(function () {
        Route::get('/', [OfficialTravelReportController::class, 'index'])->name('index');
        Route::get('/travel-requests', [OfficialTravelReportController::class, 'travelRequests'])->name('travel-requests');
        Route::get('/travel-requests/data', [OfficialTravelReportController::class, 'travelRequestsData'])->name('travel-requests.data');
        Route::get('/travel-requests/export', [OfficialTravelReportController::class, 'exportTravelRequests'])->name('travel-requests.export');
    });
    // Test route for letter number integration (development only)
    Route::get('officialtravels/test-letter-integration', [OfficialtravelController::class, 'testLetterNumberIntegration'])->name('officialtravels.testLetterIntegration');
    Route::resource('officialtravels', OfficialtravelController::class);
    Route::get('officialtravels-approver-selector', [OfficialtravelController::class, 'getApproverSelector'])->name('officialtravels.approverSelector');
    Route::post('officialtravels/{officialtravel}/submit', [OfficialtravelController::class, 'submitForApproval'])->name('officialtravels.submit');
    Route::put('officialtravels/{officialtravel}/update-approvers', [OfficialtravelController::class, 'updateApprovers'])->name('officialtravels.update-approvers');

    Route::get('officialtravels/{officialtravel}/arrival', [OfficialtravelController::class, 'showArrivalForm'])->name('officialtravels.showArrivalForm');
    Route::post('officialtravels/{officialtravel}/arrival', [OfficialtravelController::class, 'arrivalStamp'])->name('officialtravels.arrivalStamp');
    Route::get('officialtravels/{officialtravel}/departure', [OfficialtravelController::class, 'showDepartureForm'])->name('officialtravels.showDepartureForm');
    Route::post('officialtravels/{officialtravel}/departure', [OfficialtravelController::class, 'departureStamp'])->name('officialtravels.departureStamp');

    Route::get('officialtravels/{officialtravel}/print', [OfficialtravelController::class, 'print'])->name('officialtravels.print');
    Route::patch('officialtravels/{officialtravel}/approved-itinerary', [OfficialtravelController::class, 'adjustApprovedItinerary'])->name('officialtravels.adjustApprovedItinerary');
    Route::patch('officialtravels/{officialtravel}/close', [OfficialtravelController::class, 'close'])->name('officialtravels.close');
    Route::post('officialtravels/export', [OfficialtravelController::class, 'exportExcel'])->name('officialtravels.export');

    // LETTER NUMBERING SYSTEM ROUTES
    Route::prefix('letter-numbers')->name('letter-numbers.')->group(function () {
        Route::get('/', [LetterNumberController::class, 'index'])->name('index');
        Route::get('/data', [LetterNumberController::class, 'getLetterNumbers'])->name('data');
        Route::get('/create/{categoryId?}', [LetterNumberController::class, 'create'])->name('create');
        Route::get('/preview-next', [LetterNumberController::class, 'previewNext'])->name('preview-next');
        Route::post('/', [LetterNumberController::class, 'store'])->name('store');
        Route::get('/export', [LetterNumberController::class, 'export'])->name('export');
        Route::post('/import', [LetterNumberController::class, 'import'])->name('import');
        Route::get('/available-for-select/{categoryCode}', [LetterNumberController::class, 'getAvailableNumbersForSelect'])
            ->name('available-for-select');
        Route::get('/{id}', [LetterNumberController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [LetterNumberController::class, 'edit'])->name('edit');
        Route::put('/{id}', [LetterNumberController::class, 'update'])->name('update');
        Route::delete('/{id}', [LetterNumberController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/cancel', [LetterNumberController::class, 'cancel'])->name('cancel');
        Route::post('/{id}/mark-as-used-manually', [LetterNumberController::class, 'markAsUsedManually'])->name('mark-as-used-manually');
    });

    // LETTER CATEGORY MANAGEMENT ROUTES
    Route::prefix('letter-categories')->name('letter-categories.')->group(function () {
        Route::get('/', [LetterCategoryController::class, 'index'])->name('index');
        Route::get('/data', [LetterCategoryController::class, 'getLetterCategories'])->name('data');
        Route::post('/', [LetterCategoryController::class, 'store'])->name('store');
        Route::patch('/{id}', [LetterCategoryController::class, 'update'])->name('update');
        Route::delete('/{id}', [LetterCategoryController::class, 'destroy'])->name('destroy');
    });

    // LETTER SUBJECT MANAGEMENT ROUTES (Category specific)
    Route::prefix('letter-subjects')->name('letter-subjects.')->group(function () {
        Route::get('/{categoryCode}', [LetterSubjectController::class, 'indexByCategory'])->name('index-by-category');
        Route::get('/{categoryCode}/data', [LetterSubjectController::class, 'getSubjectsByCategory'])->name('data-by-category');
        Route::post('/{categoryCode}', [LetterSubjectController::class, 'storeByCategory'])->name('store-by-category');
        Route::patch('/{categoryCode}/{id}', [LetterSubjectController::class, 'updateByCategory'])->name('update-by-category');
        Route::delete('/{id}', [LetterSubjectController::class, 'destroy'])->name('destroy');
    });

    // EMPLOYEE REGISTRATION ADMIN ROUTES
    Route::prefix('employee-registrations')->name('employee.registration.admin.')->group(function () {
        Route::get('/', [EmployeeRegistrationAdminController::class, 'index'])->name('index');
        Route::get('/pending', [EmployeeRegistrationAdminController::class, 'getPendingRegistrations'])->name('pending');
        Route::get('/tokens', [EmployeeRegistrationAdminController::class, 'getTokens'])->name('tokens');
        Route::get('/invite', [EmployeeRegistrationAdminController::class, 'showInviteForm'])->name('invite');
        Route::post('/invite', [EmployeeRegistrationAdminController::class, 'invite'])->name('invite');
        Route::post('/bulk-invite', [EmployeeRegistrationAdminController::class, 'bulkInvite'])->name('bulk-invite');
        Route::post('/tokens/{tokenId}/resend', [EmployeeRegistrationAdminController::class, 'resendInvitation'])->name('resend');
        Route::delete('/tokens/{tokenId}', [EmployeeRegistrationAdminController::class, 'deleteToken'])->name('delete-token');
        Route::get('/stats', [EmployeeRegistrationAdminController::class, 'getStats'])->name('stats');
        Route::post('/cleanup', [EmployeeRegistrationAdminController::class, 'cleanupExpiredTokens'])->name('cleanup');
        Route::get('/{id}', [EmployeeRegistrationAdminController::class, 'show'])->name('show');
        Route::post('/{id}/approve', [EmployeeRegistrationAdminController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [EmployeeRegistrationAdminController::class, 'reject'])->name('reject');
        Route::post('/{id}/approve-form', [EmployeeRegistrationAdminController::class, 'approveForm'])->name('approve.form');
        Route::post('/{id}/reject-form', [EmployeeRegistrationAdminController::class, 'rejectForm'])->name('reject.form');
        Route::get('/{registrationId}/documents/{documentId}', [EmployeeRegistrationAdminController::class, 'downloadDocument'])->name('download.document');
    });

    // EMPLOYEE ROUTES

    Route::get('employees/data', [EmployeeController::class, 'getEmployees'])->name('employees.data');
    Route::get('employees/print/{id}', [EmployeeController::class, 'print'])->name('employees.print');
    Route::get('employees/getDepartment', [EmployeeController::class, 'getDepartment'])->name('employees.getDepartment');
    Route::get('employees/getPersonals', [EmployeeController::class, 'getPersonals'])->name('employees.getPersonals');
    Route::get('employees/export', [EmployeeController::class, 'export'])->name('employees.export');
    Route::get('employees/{employee}/documents/ktp', [EmployeeController::class, 'downloadKtpDocument'])->name('employees.documents.ktp');
    Route::get('employees/{employee}/documents/kk', [EmployeeController::class, 'downloadKkDocument'])->name('employees.documents.kk');
    Route::delete('employees/{employee}/documents/ktp', [EmployeeController::class, 'deleteKtpDocument'])->name('employees.documents.ktp.delete');
    Route::delete('employees/{employee}/documents/kk', [EmployeeController::class, 'deleteKkDocument'])->name('employees.documents.kk.delete');
    Route::resource('employees', EmployeeController::class);
    Route::post('employees/addImages/{id}', [EmployeeController::class, 'addImages'])->name('employees.addImages');
    Route::get('employees/setProfile/{employee_id}/{id}', [EmployeeController::class, 'setProfile'])->name('employees.setProfile');
    Route::get('employees/deleteImage/{employee_id}/{id}', [EmployeeController::class, 'deleteImage'])->name('employees.deleteImage');
    Route::get('employees/deleteImages/{employee_id}', [EmployeeController::class, 'deleteImages'])->name('employees.deleteImages');
    Route::post('employees/import', [EmployeeController::class, 'import'])->name('employees.import');
    Route::post('employees/import-complete', [EmployeeController::class, 'importComplete'])->name('employees.import-complete');

    // Employee Bond Management
    Route::get('employee-bonds/data', [EmployeeBondController::class, 'getBonds'])->name('employee-bonds.data');
    Route::get('employee-bonds/expiring', [EmployeeBondController::class, 'checkExpiringBonds'])->name('employee-bonds.expiring');
    Route::get('employees/{employee}/inventories/data', [EmployeeController::class, 'inventoriesData'])
        ->name('employees.inventories.data');
    Route::get('employees/{employee}/bonds', [EmployeeBondController::class, 'getEmployeeBonds'])->name('employees.bonds');
    Route::get('employee-bonds/{employeeBond}/download', [EmployeeBondController::class, 'downloadDocument'])->name('employee-bonds.download');
    Route::patch('employee-bonds/{employeeBond}/complete', [EmployeeBondController::class, 'markAsCompleted'])->name('employee-bonds.complete');
    Route::delete('employee-bonds/{employeeBond}/delete-document', [EmployeeBondController::class, 'deleteDocument'])->name('employee-bonds.delete-document');
    Route::resource('employee-bonds', EmployeeBondController::class);

    // Bond Violation Management
    Route::get('bond-violations/data', [BondViolationController::class, 'getViolations'])->name('bond-violations.data');
    Route::resource('bond-violations', BondViolationController::class);
    Route::post('bond-violations/calculate-penalty', [BondViolationController::class, 'calculatePenalty'])->name('bond-violations.calculate-penalty');

    // Pembinaan & Surat Peringatan (SP)
    Route::get('employee-disciplinaries/my-records', [EmployeeDisciplinaryController::class, 'myRecords'])->name('employee-disciplinaries.my-records');
    Route::get('employee-disciplinaries/my-records/data', [EmployeeDisciplinaryController::class, 'myRecordsData'])->name('employee-disciplinaries.my-records.data');
    Route::get('employee-disciplinaries/my-records/{employeeDisciplinary}', [EmployeeDisciplinaryController::class, 'myRecordsShow'])->name('employee-disciplinaries.my-records.show');
    Route::get('employee-disciplinaries/data', [EmployeeDisciplinaryController::class, 'getData'])->name('employee-disciplinaries.data');
    Route::get('employee-disciplinaries/export', [EmployeeDisciplinaryController::class, 'export'])->name('employee-disciplinaries.export');
    Route::get('employee-disciplinaries/template', [EmployeeDisciplinaryController::class, 'template'])->name('employee-disciplinaries.template');
    Route::post('employee-disciplinaries/import', [EmployeeDisciplinaryController::class, 'import'])->name('employee-disciplinaries.import');
    Route::get('employee-disciplinaries/employees/{employee}/status', [EmployeeDisciplinaryController::class, 'employeeStatus'])->name('employee-disciplinaries.employee-status');
    Route::get('employee-disciplinaries/employees/{employee}/terminate', [EmployeeDisciplinaryController::class, 'terminateForm'])->name('employee-disciplinaries.terminate-form');
    Route::post('employee-disciplinaries/employees/{employee}/terminate', [EmployeeDisciplinaryController::class, 'terminateAfterSp3'])->name('employee-disciplinaries.terminate');
    Route::get('employee-disciplinaries/{employeeDisciplinary}/download', [EmployeeDisciplinaryController::class, 'download'])->name('employee-disciplinaries.download');
    Route::post('employee-disciplinaries/{employeeDisciplinary}/upload-document', [EmployeeDisciplinaryController::class, 'uploadDocument'])->name('employee-disciplinaries.upload-document');
    Route::resource('employee-disciplinaries', EmployeeDisciplinaryController::class);

    // Master Kriteria PP
    Route::get('disciplinary-criteria/data', [DisciplinaryCriterionController::class, 'getData'])->name('disciplinary-criteria.data');
    Route::get('disciplinary-criteria/options', [DisciplinaryCriterionController::class, 'options'])->name('disciplinary-criteria.options');
    Route::post('disciplinary-criteria/{disciplinary_criterion}/status', [DisciplinaryCriterionController::class, 'changeStatus'])->name('disciplinary-criteria.status');
    Route::resource('disciplinary-criteria', DisciplinaryCriterionController::class)->except(['create', 'edit', 'show']);

    Route::get('personals', [EmployeeController::class, 'personal'])->name('employees.personal');

    Route::get('licenses/getLicenses', [LicenseController::class, 'getLicenses'])->name('licenses.list');
    Route::get('licenses/{license}/download-document', [LicenseController::class, 'downloadDocument'])->name('licenses.download-document');
    Route::delete('licenses/{license}/documents/supporting', [LicenseController::class, 'deleteSupportingDocument'])->name('licenses.documents.supporting.delete');
    Route::resource('licenses', LicenseController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('licenses/{employee_id}', [LicenseController::class, 'store'])->name('licenses.store');
    Route::delete('licenses/{employee_id}/{id}', [LicenseController::class, 'delete'])->name('licenses.delete');
    Route::delete('licenses/{employee_id}', [LicenseController::class, 'deleteAll'])->name('licenses.deleteAll');

    Route::get('insurances/getInsurances', [InsuranceController::class, 'getInsurances'])->name('insurances.list');
    Route::get('insurances/{insurance}/download-document', [InsuranceController::class, 'downloadDocument'])->name('insurances.download-document');
    Route::delete('insurances/{insurance}/documents/supporting', [InsuranceController::class, 'deleteSupportingDocument'])->name('insurances.documents.supporting.delete');
    Route::resource('insurances', InsuranceController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('insurances/{employee_id}', [InsuranceController::class, 'store'])->name('insurances.store');
    Route::delete('insurances/{employee_id}/{id}', [InsuranceController::class, 'delete'])->name('insurances.delete');
    Route::delete('insurances/{employee_id}', [InsuranceController::class, 'deleteAll'])->name('insurances.deleteAll');

    Route::get('families/getFamilies', [FamilieController::class, 'getFamilies'])->name('families.list');
    Route::resource('families', FamilieController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('families/{employee_id}', [FamilieController::class, 'store'])->name('families.store');
    Route::delete('families/{employee_id}/{id}', [FamilieController::class, 'delete'])->name('families.delete');
    Route::delete('families/{employee_id}', [FamilieController::class, 'deleteAll'])->name('families.deleteAll');

    Route::resource('courses', CourseController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::get('courses/getCourse', [CourseController::class, 'getCourse'])->name('courses.list');
    Route::post('courses/{employee_id}', [CourseController::class, 'store'])->name('courses.store');
    Route::delete('courses/{employee_id}/{id}', [CourseController::class, 'delete'])->name('courses.delete');
    Route::delete('courses/{employee_id}', [CourseController::class, 'deleteAll'])->name('courses.deleteAll');

    Route::get('emrgcalls/getEmrgcall', [EmrgcallController::class, 'getEmrgcall'])->name('emrgcalls.list');
    Route::resource('emrgcalls', EmrgcallController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('emrgcalls/{employee_id}', [EmrgcallController::class, 'store'])->name('emrgcalls.store');
    Route::delete('emrgcalls/{employee_id}/{id}', [EmrgcallController::class, 'delete'])->name('emrgcalls.delete');
    Route::delete('emrgcalls/{employee_id}', [EmrgcallController::class, 'deleteAll'])->name('emrgcalls.deleteAll');

    Route::get('additionaldatas/getAdditionaldata', [AdditionaldataController::class, 'getAdditionaldata'])->name('additionaldatas.list');
    Route::resource('additionaldatas', AdditionaldataController::class)->except(['show', 'create', 'edit', 'destroy']);
    Route::delete('additionaldatas/{employee_id}/{id}', [AdditionaldataController::class, 'delete'])->name('additionaldatas.delete');

    Route::get('employeebanks/{employeebank}/download-passbook', [EmployeebankController::class, 'downloadPassbook'])->name('employeebanks.download-passbook');
    Route::delete('employeebanks/{employeebank}/documents/passbook', [EmployeebankController::class, 'deletePassbookDocument'])->name('employeebanks.documents.passbook.delete');
    Route::resource('employeebanks', EmployeebankController::class)->except(['show', 'create', 'edit', 'destroy']);
    Route::get('employeebanks/getEmployeebank', [EmployeebankController::class, 'getEmployeebank'])->name('employeebanks.list');
    Route::delete('employeebanks/{employee_id}/{id}', [EmployeebankController::class, 'delete'])->name('employeebanks.delete');

    Route::post('employee-mutations/{employee_id}', [EmployeeMutationController::class, 'store'])->name('employee-mutations.store');
    Route::patch('employee-mutations/{id}', [EmployeeMutationController::class, 'update'])->name('employee-mutations.update');
    Route::delete('employee-mutations/{employee_id}/{id}', [EmployeeMutationController::class, 'delete'])->name('employee-mutations.delete');
    Route::delete('employee-mutations/{employee_id}', [EmployeeMutationController::class, 'deleteAll'])->name('employee-mutations.deleteAll');

    Route::get('administrations/getAdministration', [AdministrationController::class, 'getAdministration'])->name('administrations.list');
    Route::resource('administrations', AdministrationController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('administrations/{employee_id}', [AdministrationController::class, 'store'])->name('administrations.store');
    Route::patch('administrations/{id}/terminate', [AdministrationController::class, 'terminate'])->name('administrations.terminate');
    Route::delete('administrations/{employee_id}/{id}', [AdministrationController::class, 'delete'])->name('administrations.delete');
    Route::delete('administrations/{employee_id}', [AdministrationController::class, 'deleteAll'])->name('administrations.deleteAll');
    Route::patch('administrations/changeStatus/{employee_id}/{id}', [AdministrationController::class, 'changeStatus'])->name('administrations.changeStatus');

    Route::get('educations/getEducation', [EducationController::class, 'getEducation'])->name('educations.list');
    Route::get('educations/{education}/download-diploma', [EducationController::class, 'downloadDiploma'])->name('educations.download-diploma');
    Route::delete('educations/{education}/documents/diploma', [EducationController::class, 'deleteDiplomaDocument'])->name('educations.documents.diploma.delete');
    Route::resource('educations', EducationController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('educations/{employee_id}', [EducationController::class, 'store'])->name('educations.store');
    Route::delete('educations/{employee_id}/{id}', [EducationController::class, 'delete'])->name('educations.delete');
    Route::delete('educations/{employee_id}', [EducationController::class, 'deleteAll'])->name('educations.deleteAll');

    Route::get('jobexperiences/getJobexperiences', [JobexperienceController::class, 'getJobexperiences'])->name('jobexperiences.list');
    Route::resource('jobexperiences', JobexperienceController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('jobexperiences/{employee_id}', [JobexperienceController::class, 'store'])->name('jobexperiences.store');
    Route::delete('jobexperiences/{employee_id}/{id}', [JobexperienceController::class, 'delete'])->name('jobexperiences.delete');
    Route::delete('jobexperiences/{employee_id}', [JobexperienceController::class, 'deleteAll'])->name('jobexperiences.deleteAll');

    Route::get('operableunits/getOperableunits', [OperableunitController::class, 'getOperableunits'])->name('operableunits.list');
    Route::resource('operableunits', OperableunitController::class)->except(['store', 'show', 'create', 'edit', 'destroy']);
    Route::post('operableunits/{employee_id}', [OperableunitController::class, 'store'])->name('operableunits.store');
    Route::delete('operableunits/{employee_id}/{id}', [OperableunitController::class, 'delete'])->name('operableunits.delete');
    Route::delete('operableunits/{employee_id}', [OperableunitController::class, 'deleteAll'])->name('operableunits.deleteAll');

    Route::get('taxidentifications/getTaxidentifications', [TaxidentificationController::class, 'getTaxidentifications'])->name('taxidentifications.list');
    Route::get('taxidentifications/{taxidentification}/download-npwp', [TaxidentificationController::class, 'downloadNpwp'])->name('taxidentifications.download-npwp');
    Route::delete('taxidentifications/{taxidentification}/documents/npwp', [TaxidentificationController::class, 'deleteNpwpDocument'])->name('taxidentifications.documents.npwp.delete');
    Route::resource('taxidentifications', TaxidentificationController::class)->except(['show', 'create', 'edit', 'destroy']);
    Route::delete('taxidentifications/{employee_id}/{id}', [TaxidentificationController::class, 'delete'])->name('taxidentifications.delete');

    Route::resource('terminations', TerminationController::class)->except(['show', 'edit', 'destroy']);
    Route::get('terminations/getEmployees', [TerminationController::class, 'getEmployees'])->name('terminations.getActiveEmployees');
    Route::get('terminations/getTerminations', [TerminationController::class, 'getTerminations'])->name('terminations.list');
    Route::post('terminations/massTermination', [TerminationController::class, 'massTermination'])->name('terminations.massTermination');
    Route::patch('terminations/delete/{id}', [TerminationController::class, 'delete'])->name('terminations.delete');

    Route::resource('emails', EmailController::class)->except(['create', 'show', 'edit']);
    Route::post('emails', [EmailController::class, 'sendMail'])->name('sendMail');

    // Recruitment Routes
    Route::prefix('recruitment')->name('recruitment.')->group(function () {
        // Self-service routes for user role
        Route::get('/my-requests', [RecruitmentRequestController::class, 'myRequests'])->name('my-requests');
        Route::get('/my-requests/data', [RecruitmentRequestController::class, 'myRequestsData'])->name('my-requests.data');
        Route::get('/my-requests/create', [RecruitmentRequestController::class, 'myRequestsCreate'])->name('my-requests.create');
        Route::post('/my-requests', [RecruitmentRequestController::class, 'myRequestsStore'])->name('my-requests.store');
        Route::get('/my-requests/{id}', [RecruitmentRequestController::class, 'myRequestsShow'])->name('my-requests.show');
        Route::get('/my-requests/{id}/candidate/{candidateId}', [RecruitmentRequestController::class, 'myRequestsCandidate'])->name('my-requests.candidate');
        Route::get('/my-requests/{id}/candidate/{candidateId}/cv', [RecruitmentRequestController::class, 'myRequestsCandidateCv'])->name('my-requests.candidate-cv');
        Route::get('/my-requests/{id}/sessions/{sessionId}', [RecruitmentRequestController::class, 'myRequestsSession'])->name('my-requests.session');
        Route::post('/my-requests/{id}/sessions/{sessionId}/cv-review', [RecruitmentRequestController::class, 'myRequestsUpdateCvReview'])->name('my-requests.session-cv-review');
        Route::get('/my-requests/{id}/edit', [RecruitmentRequestController::class, 'myRequestsEdit'])->name('my-requests.edit');
        Route::put('/my-requests/{id}', [RecruitmentRequestController::class, 'myRequestsUpdate'])->name('my-requests.update');
        Route::post('/my-requests/{id}/submit', [RecruitmentRequestController::class, 'submitForApproval'])->name('my-requests.submit');

        // FPTK (Recruitment Request) Routes
        Route::prefix('requests')->name('requests.')->group(function () {

            Route::get('/', [RecruitmentRequestController::class, 'index'])->name('index');
            Route::get('/data', [RecruitmentRequestController::class, 'getRecruitmentRequests'])->name('data');
            Route::get('/{id}/data', [RecruitmentRequestController::class, 'getFPTKData'])->name('single-data');
            Route::get('/create', [RecruitmentRequestController::class, 'create'])->name('create');
            Route::post('/', [RecruitmentRequestController::class, 'store'])->name('store');
            Route::get('/{id}', [RecruitmentRequestController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [RecruitmentRequestController::class, 'edit'])->name('edit');
            Route::put('/{id}', [RecruitmentRequestController::class, 'update'])->name('update');
            Route::delete('/{id}', [RecruitmentRequestController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/print', [RecruitmentRequestController::class, 'print'])->name('print');

            // FPTK Actions
            Route::post('/{id}/submit', [RecruitmentRequestController::class, 'submitForApproval'])->name('submit');
            Route::put('/{id}/update-approvers', [RecruitmentRequestController::class, 'updateApprovers'])->name('update-approvers');

            // Approval Routes - New 3-level approval system
            Route::get('/{id}/acknowledge', [RecruitmentRequestController::class, 'showAcknowledgmentForm'])->name('acknowledge-form');
            Route::post('/{id}/acknowledge', [RecruitmentRequestController::class, 'acknowledge'])->name('acknowledge');
            Route::get('/{id}/approve-pm', [RecruitmentRequestController::class, 'showPMApprovalForm'])->name('approve-pm-form');
            Route::post('/{id}/approve-pm', [RecruitmentRequestController::class, 'approveByPM'])->name('approve-pm');
            Route::get('/{id}/approve-director', [RecruitmentRequestController::class, 'showDirectorApprovalForm'])->name('approve-director-form');
            Route::post('/{id}/approve-director', [RecruitmentRequestController::class, 'approveByDirector'])->name('approve-director');

            // Legacy approval routes (kept for backward compatibility)
            Route::post('/{id}/approve', [RecruitmentRequestController::class, 'approve'])->name('approve');
            Route::post('/{id}/reject', [RecruitmentRequestController::class, 'reject'])->name('reject');
            Route::post('/{id}/assign-letter-number', [RecruitmentRequestController::class, 'assignLetterNumber'])->name('assign-letter-number');
            Route::post('/{id}/hold', [RecruitmentRequestController::class, 'hold'])->name('hold');
            Route::post('/{id}/unhold', [RecruitmentRequestController::class, 'unhold'])->name('unhold');
            Route::post('/{id}/close', [RecruitmentRequestController::class, 'close'])->name('close');
            Route::post('/{id}/reopen', [RecruitmentRequestController::class, 'reopen'])->name('reopen');

            // AJAX Routes
        });

        // Man Power Plan (MPP) Routes
        Route::prefix('mpp')->name('mpp.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ManPowerPlanController::class, 'index'])->name('index');
            Route::get('/data', [\App\Http\Controllers\ManPowerPlanController::class, 'getData'])->name('data');
            Route::get('/create', [\App\Http\Controllers\ManPowerPlanController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\ManPowerPlanController::class, 'store'])->name('store');
            Route::get('/{id}', [\App\Http\Controllers\ManPowerPlanController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [\App\Http\Controllers\ManPowerPlanController::class, 'edit'])->name('edit');
            Route::put('/{id}', [\App\Http\Controllers\ManPowerPlanController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\ManPowerPlanController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/close', [\App\Http\Controllers\ManPowerPlanController::class, 'close'])->name('close');
            Route::post('/{id}/hold', [\App\Http\Controllers\ManPowerPlanController::class, 'hold'])->name('hold');
            Route::post('/{id}/unhold', [\App\Http\Controllers\ManPowerPlanController::class, 'unhold'])->name('unhold');
        });

        // Candidate Routes
        Route::prefix('candidates')->name('candidates.')->group(function () {
            Route::get('/', [RecruitmentCandidateController::class, 'index'])->name('index');
            Route::get('/data', [RecruitmentCandidateController::class, 'getRecruitmentCandidates'])->name('data');
            Route::get('/search', [RecruitmentCandidateController::class, 'search'])->name('search');
            Route::get('/{id}/data', [RecruitmentCandidateController::class, 'getCandidateData'])->name('single-data');
            Route::get('/{id}/available-fptks', [RecruitmentCandidateController::class, 'getAvailableFPTKs'])->name('available-fptks');
            Route::get('/create', [RecruitmentCandidateController::class, 'create'])->name('create');
            Route::post('/', [RecruitmentCandidateController::class, 'store'])->name('store');
            Route::get('/{id}', [RecruitmentCandidateController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [RecruitmentCandidateController::class, 'edit'])->name('edit');
            Route::put('/{id}', [RecruitmentCandidateController::class, 'update'])->name('update');
            Route::delete('/{id}', [RecruitmentCandidateController::class, 'destroy'])->name('destroy');

            // Candidate Actions
            Route::post('/{id}/apply-to-fptk', [RecruitmentCandidateController::class, 'applyToFPTK'])->name('apply-to-fptk');
            Route::post('/{id}/reuse-on-fptk', [RecruitmentCandidateController::class, 'reuseOnFptk'])->name('reuse-on-fptk');
            Route::post('/{id}/blacklist', [RecruitmentCandidateController::class, 'blacklist'])->name('blacklist');
            Route::post('/{id}/remove-from-blacklist', [RecruitmentCandidateController::class, 'removeFromBlacklist'])->name('remove-from-blacklist');
            Route::get('/{id}/download-cv', [RecruitmentCandidateController::class, 'downloadCV'])->name('download-cv');
            Route::delete('/{id}/delete-cv', [RecruitmentCandidateController::class, 'deleteCV'])->name('delete-cv');
            Route::get('/{id}/print', [RecruitmentCandidateController::class, 'print'])->name('print');
        });

        // Session Routes
        Route::prefix('sessions')->name('sessions.')->group(function () {
            Route::get('/', [RecruitmentSessionController::class, 'index'])->name('index');
            Route::get('/data', [RecruitmentSessionController::class, 'getSessions'])->name('data');
            Route::get('/dashboard', [RecruitmentSessionController::class, 'dashboard'])->name('dashboard');
            Route::get('/search-employees', [RecruitmentSessionController::class, 'searchEmployeesForHire'])->name('search-employees');
            Route::get('/employees/{employeeId}/hire-prefill', [RecruitmentSessionController::class, 'getEmployeeHirePrefill'])->name('employee-hire-prefill');
            Route::get('/{id}', [RecruitmentSessionController::class, 'show'])->name('show');
            Route::get('/candidate/{id}', [RecruitmentSessionController::class, 'showSession'])->name('candidate');
            Route::post('/', [RecruitmentSessionController::class, 'store'])->name('store');

            // Session Actions
            Route::post('/{sessionId}/update-cv-review', [RecruitmentSessionController::class, 'updateCvReview'])->name('update-cv-review');
            Route::post('/{sessionId}/update-psikotes', [RecruitmentSessionController::class, 'updatePsikotes'])->name('update-psikotes');
            Route::post('/{sessionId}/update-tes-teori', [RecruitmentSessionController::class, 'updateTesTeori'])->name('update-tes-teori');
            Route::post('/{sessionId}/update-interview', [RecruitmentSessionController::class, 'updateInterview'])->name('update-interview');
            Route::post('/{sessionId}/update-offering', [RecruitmentSessionController::class, 'updateOffering'])->name('update-offering');
            Route::post('/{sessionId}/update-mcu', [RecruitmentSessionController::class, 'updateMcu'])->name('update-mcu');
            Route::post('/{sessionId}/update-hiring', [RecruitmentSessionController::class, 'updateHiring'])->name('update-hiring');
            Route::post('/{sessionId}/register-employee', [RecruitmentSessionController::class, 'registerEmployeeFromHire'])->name('register-employee');

            Route::post('/{sessionId}/transition-stage', [RecruitmentSessionController::class, 'transitionStage'])->name('transition-stage');
            Route::delete('/{id}', [RecruitmentSessionController::class, 'destroy'])->name('destroy');

            // AJAX Routes
            Route::get('/{id}/data', [RecruitmentSessionController::class, 'getSessionData'])->name('single-data');
            Route::get('/fptk/{fptkId}/sessions', [RecruitmentSessionController::class, 'getSessionsByFPTK'])->name('by-fptk');
            Route::get('/candidate/{candidateId}/sessions', [RecruitmentSessionController::class, 'getSessionsByCandidate'])->name('by-candidate');
        });
    });

    // Recruitment Reports
    Route::prefix('recruitment/reports')->name('recruitment.reports.')->group(function () {
        Route::get('/', [RecruitmentReportController::class, 'index'])->name('index');
        Route::get('/funnel', [RecruitmentReportController::class, 'funnel'])->name('funnel');
        Route::get('/funnel/export', [RecruitmentReportController::class, 'exportFunnel'])->name('funnel.export');
        Route::get('/funnel/stage/{stage}', [RecruitmentReportController::class, 'stageDetail'])->name('funnel.stage');
        Route::get('/funnel/stage/{stage}/data', [RecruitmentReportController::class, 'stageDetailData'])->name('stage-detail.data');

        // Special routes for magang/harian stages
        Route::get('/funnel/stage/mcu_magang_harian', [RecruitmentReportController::class, 'stageDetail'])->name('funnel.stage.mcu_magang_harian');
        Route::get('/funnel/stage/mcu_magang_harian/data', [RecruitmentReportController::class, 'stageDetailData'])->name('stage-detail.data.mcu_magang_harian');
        Route::get('/funnel/stage/hiring_magang_harian', [RecruitmentReportController::class, 'stageDetail'])->name('funnel.stage.hiring_magang_harian');
        Route::get('/funnel/stage/hiring_magang_harian/data', [RecruitmentReportController::class, 'stageDetailData'])->name('stage-detail.data.hiring_magang_harian');
        Route::get('/aging', [RecruitmentReportController::class, 'aging'])->name('aging');
        Route::get('/aging/export', [RecruitmentReportController::class, 'exportAging'])->name('aging.export');
        Route::get('/aging/data', [RecruitmentReportController::class, 'agingData'])->name('aging.data');
        Route::get('/time-to-hire', [RecruitmentReportController::class, 'timeToHire'])->name('time-to-hire');
        Route::get('/time-to-hire/export', [RecruitmentReportController::class, 'exportTimeToHire'])->name('time-to-hire.export');
        Route::get('/time-to-hire/data', [RecruitmentReportController::class, 'timeToHireData'])->name('time-to-hire.data');
        Route::get('/offer-acceptance-rate', [RecruitmentReportController::class, 'offerAcceptanceRate'])->name('offer-acceptance-rate');
        Route::get('/offer-acceptance-rate/export', [RecruitmentReportController::class, 'exportOfferAcceptanceRate'])->name('offer-acceptance-rate.export');
        Route::get('/offer-acceptance-rate/data', [RecruitmentReportController::class, 'offerAcceptanceRateData'])->name('offer-acceptance-rate.data');
        Route::get('/interview-assessment-analytics', [RecruitmentReportController::class, 'interviewAssessmentAnalytics'])->name('interview-assessment-analytics');
        Route::get('/interview-assessment-analytics/export', [RecruitmentReportController::class, 'exportInterviewAssessmentAnalytics'])->name('interview-assessment-analytics.export');
        Route::get('/interview-assessment-analytics/data', [RecruitmentReportController::class, 'interviewAssessmentAnalyticsData'])->name('interview-assessment-analytics.data');
        Route::get('/stale-candidates', [RecruitmentReportController::class, 'staleCandidates'])->name('stale-candidates');
        Route::get('/stale-candidates/export', [RecruitmentReportController::class, 'exportStaleCandidates'])->name('stale-candidates.export');
        Route::get('/stale-candidates/data', [RecruitmentReportController::class, 'staleCandidatesData'])->name('stale-candidates.data');
    });

    // Approval System Routes
    Route::prefix('approval')->name('approval.')->group(function () {
        // Approval Stages Management
        Route::prefix('stages')->name('stages.')->group(function () {
            Route::get('/', [ApprovalStageController::class, 'index'])->name('index');
            Route::get('/create', [ApprovalStageController::class, 'create'])->name('create');
            Route::post('/', [ApprovalStageController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [ApprovalStageController::class, 'edit'])->name('edit');
            Route::put('/{id}', [ApprovalStageController::class, 'update'])->name('update');
            Route::delete('/{id}', [ApprovalStageController::class, 'destroy'])->name('destroy');
            Route::get('/data', [ApprovalStageController::class, 'data'])->name('data');
            Route::get('/preview', [ApprovalStageController::class, 'preview'])->name('preview');
        });

        // Approval Plans
        Route::prefix('plans')->name('plans.')->group(function () {
            Route::put('/{id}', [ApprovalPlanController::class, 'update'])->name('update');
            Route::post('/bulk-approve', [ApprovalPlanController::class, 'bulkApprove'])->name('bulk-approve');
        });

        // Approval Requests
        Route::prefix('requests')->name('requests.')->group(function () {
            Route::get('/', [ApprovalRequestController::class, 'index'])->name('index');
            Route::get('/data', [ApprovalRequestController::class, 'getApprovalRequests'])->name('data');
            Route::get('/{id}', [ApprovalRequestController::class, 'show'])->name('show');
            Route::post('/{id}/process', [ApprovalRequestController::class, 'processApproval'])->name('process');
            Route::post('/bulk-approve', [ApprovalRequestController::class, 'bulkApprove'])->name('bulk-approve');
            Route::post('/filter-by-type', [ApprovalRequestController::class, 'filterByType'])->name('filter-by-type');
        });
    });

    // Overtime requests (self-service + HR)
    Route::prefix('overtime')->name('overtime.')->group(function () {
        Route::get('/ajax/administrations-by-project/{project}', [OvertimeRequestController::class, 'administrationsByProject'])
            ->name('ajax.administrations-by-project');

        Route::get('/my-requests/data', [OvertimeRequestController::class, 'myRequestsData'])->name('my-requests.data');
        Route::get('/my-requests/create', [OvertimeRequestController::class, 'myRequestsCreate'])->name('my-requests.create');
        Route::post('/my-requests', [OvertimeRequestController::class, 'myRequestsStore'])->name('my-requests.store');
        Route::get('/my-requests/{overtimeRequest}/edit', [OvertimeRequestController::class, 'myRequestsEdit'])->name('my-requests.edit');
        Route::put('/my-requests/{overtimeRequest}', [OvertimeRequestController::class, 'myRequestsUpdate'])->name('my-requests.update');
        Route::post('/my-requests/{overtimeRequest}/submit-for-approval', [OvertimeRequestController::class, 'myRequestsSubmitForApproval'])->name('my-requests.submit-for-approval');
        Route::get('/my-requests/{overtimeRequest}/print', [OvertimeRequestController::class, 'print'])->name('my-requests.print');
        Route::get('/my-requests/{overtimeRequest}', [OvertimeRequestController::class, 'myRequestShow'])->name('my-requests.show');
        Route::get('/my-requests', [OvertimeRequestController::class, 'myRequests'])->name('my-requests');

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [OvertimeReportController::class, 'index'])->name('index');
            Route::get('/request-monitoring', [OvertimeReportController::class, 'requestMonitoring'])->name('request-monitoring');
            Route::get('/request-monitoring/data', [OvertimeReportController::class, 'requestMonitoringData'])->name('request-monitoring.data');
            Route::get('/request-monitoring/export', [OvertimeReportController::class, 'exportRequestMonitoring'])->name('request-monitoring.export');
        });

        Route::prefix('requests')->name('requests.')->group(function () {
            Route::get('/data', [OvertimeRequestController::class, 'data'])->name('data');
            Route::get('/create', [OvertimeRequestController::class, 'create'])->name('create');
            Route::post('/', [OvertimeRequestController::class, 'store'])->name('store');
            Route::get('/{overtimeRequest}/edit', [OvertimeRequestController::class, 'edit'])->name('edit');
            Route::put('/{overtimeRequest}', [OvertimeRequestController::class, 'update'])->name('update');
            Route::delete('/{overtimeRequest}', [OvertimeRequestController::class, 'destroy'])->name('destroy');
            Route::post('/{overtimeRequest}/cancel', [OvertimeRequestController::class, 'cancel'])->name('cancel');
            Route::post('/{overtimeRequest}/submit-for-approval', [OvertimeRequestController::class, 'submitForApproval'])->name('submit-for-approval');
            Route::get('/{overtimeRequest}/print', [OvertimeRequestController::class, 'print'])->name('print');
            Route::get('/', [OvertimeRequestController::class, 'index'])->name('index');
            Route::get('/{overtimeRequest}', [OvertimeRequestController::class, 'show'])->name('show');
            Route::post('/{overtimeRequest}/finish', [OvertimeRequestController::class, 'markFinished'])->name('finish');
        });
    });

    // Leave Management Routes
    Route::prefix('leave')->name('leave.')->group(function () {
        // Leave Requests
        Route::prefix('requests')->name('requests.')->group(function () {
            Route::get('/', [LeaveRequestController::class, 'index'])->name('index');
            // POST preferred for DataTables (avoids WAF/ModSecurity 403 on columns[n][...] query strings)
            Route::match(['get', 'post'], '/data', [LeaveRequestController::class, 'data'])->name('data');
            Route::get('/index-filter-options', [LeaveRequestController::class, 'indexFilterOptions'])->name('index.filter-options');
            Route::get('/create', [LeaveRequestController::class, 'create'])->name('create');
            Route::get('/hcl-acknowledge-info', [LeaveRequestController::class, 'hclAcknowledgeInfo'])->name('hcl-acknowledge-info');
            Route::post('/', [LeaveRequestController::class, 'store'])->name('store');
            Route::get('/{leaveRequest}', [LeaveRequestController::class, 'show'])->name('show');
            Route::get('/{leaveRequest}/edit', [LeaveRequestController::class, 'edit'])->name('edit');
            Route::put('/{leaveRequest}', [LeaveRequestController::class, 'update'])->name('update');
            Route::put('/{leaveRequest}/update-approvers', [LeaveRequestController::class, 'updateApprovers'])->name('update-approvers');
            Route::delete('/{leaveRequest}', [LeaveRequestController::class, 'destroy'])->name('destroy');
            Route::get('/{leaveRequest}/print', [LeaveRequestController::class, 'print'])->name('print');
            Route::get('/{leaveRequest}/download', [LeaveRequestController::class, 'download'])->name('download');
            Route::post('/{leaveRequest}/upload', [LeaveRequestController::class, 'upload'])->name('upload');
            Route::delete('/{leaveRequest}/delete-document', [LeaveRequestController::class, 'deleteDocument'])->name('delete-document');
            Route::post('/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('approve');
            Route::post('/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('reject');

            // Close and cancellation routes
            Route::post('/{leaveRequest}/close', [LeaveRequestController::class, 'close'])->name('close');
            Route::get('/{leaveRequest}/cancellation-form', [LeaveRequestController::class, 'showCancellationForm'])->name('cancellation-form');
            Route::post('/{leaveRequest}/cancellation', [LeaveRequestController::class, 'storeCancellation'])->name('cancellation');
            Route::post('/cancellations/{cancellation}/approve', [LeaveRequestController::class, 'approveCancellation'])->name('cancellation.approve');
            Route::post('/cancellations/{cancellation}/reject', [LeaveRequestController::class, 'rejectCancellation'])->name('cancellation.reject');

            // AJAX Routes untuk dynamic loading
            Route::get('/project-info/{projectId}', [LeaveRequestController::class, 'getProjectInfo'])->name('project-info');
            Route::get('/leave-period/{employeeId}/{leaveTypeId}', [LeaveRequestController::class, 'getLeavePeriod'])->name('leave-period');

            // AJAX routes for internal calls
            Route::get('/employees/{employeeId}/leave-balance', [LeaveRequestController::class, 'getEmployeeLeaveBalance'])->name('employee.leave-balance');
            Route::get('/leave-types/{leaveTypeId}', [LeaveRequestController::class, 'getLeaveTypeInfo'])->name('leave-type.info');
            Route::get('/employees-by-project/{projectId}', [LeaveRequestController::class, 'getEmployeesByProject'])->name('employees-by-project');
            Route::get('/leave-types-by-employee/{employeeId}', [LeaveRequestController::class, 'getLeaveTypesByEmployee'])->name('leave-types-by-employee');
        });

        // Self-service routes for user role (moved outside requests prefix)
        Route::get('/my-requests', [LeaveRequestController::class, 'myRequests'])->name('my-requests');
        Route::match(['get', 'post'], '/my-requests/data', [LeaveRequestController::class, 'myRequestsData'])->name('my-requests.data');
        Route::get('/my-requests/filter-options', [LeaveRequestController::class, 'myRequestsFilterOptions'])->name('my-requests.filter-options');
        Route::get('/my-requests/create', [LeaveRequestController::class, 'myRequestsCreate'])->name('my-requests.create');
        Route::post('/my-requests', [LeaveRequestController::class, 'myRequestsStore'])->name('my-requests.store');
        Route::get('/my-requests/{leaveRequest}', [LeaveRequestController::class, 'myRequestsShow'])->name('my-requests.show');
        Route::get('/my-requests/{leaveRequest}/print', [LeaveRequestController::class, 'print'])->name('my-requests.print');
        Route::get('/my-requests/{leaveRequest}/edit', [LeaveRequestController::class, 'myRequestsEdit'])->name('my-requests.edit');
        Route::put('/my-requests/{leaveRequest}', [LeaveRequestController::class, 'myRequestsUpdate'])->name('my-requests.update');
        Route::delete('/my-requests/{leaveRequest}', [LeaveRequestController::class, 'destroy'])->name('my-requests.destroy');
        Route::get('/my-requests/{leaveRequest}/cancellation-form', [LeaveRequestController::class, 'showCancellationForm'])->name('my-requests.cancellation-form');
        Route::post('/my-requests/{leaveRequest}/cancellation', [LeaveRequestController::class, 'storeCancellation'])->name('my-requests.cancellation');
        Route::get('/my-entitlements', [LeaveRequestController::class, 'myEntitlements'])->name('my-entitlements');
        Route::get('/my-entitlements/calculation-details', [LeaveRequestController::class, 'myEntitlementsCalculationDetails'])->name('my-entitlements.calculation-details');

        // Periodic Leave Requests
        Route::prefix('periodic-requests')->name('periodic-requests.')->group(function () {
            Route::get('/', [BulkLeaveRequestController::class, 'index'])->name('index');
            Route::get('/create', [BulkLeaveRequestController::class, 'create'])->name('create');
            Route::post('/', [BulkLeaveRequestController::class, 'store'])->name('store');
            Route::get('/{batch_id}', [BulkLeaveRequestController::class, 'show'])->name('show');
            Route::post('/{batch_id}/cancel', [BulkLeaveRequestController::class, 'cancelBatch'])->name('cancel');

            // AJAX endpoints
            Route::get('/ajax/employees-due', [BulkLeaveRequestController::class, 'getEmployeesDue'])->name('ajax.employees-due');
            Route::get('/ajax/departments', [BulkLeaveRequestController::class, 'getDepartmentsByProject'])->name('ajax.departments');
            Route::get('/ajax/approval-preview', [BulkLeaveRequestController::class, 'getBulkApprovalPreview'])->name('ajax.approval-preview');
            Route::get('/ajax/approver-selector', [BulkLeaveRequestController::class, 'getApproverSelector'])->name('ajax.approver-selector');
        });

        // Leave Entitlements
        Route::prefix('entitlements')->name('entitlements.')->group(function () {
            Route::get('/', [LeaveEntitlementController::class, 'index'])->name('index');
            Route::get('/data', [LeaveEntitlementController::class, 'data'])->name('data');
            // Export/Import
            Route::get('/export-template', [LeaveEntitlementController::class, 'exportTemplate'])->name('export-template');
            Route::post('/import-template', [LeaveEntitlementController::class, 'importTemplate'])->name('import-template');

            Route::get('/create', [LeaveEntitlementController::class, 'create'])->name('create');
            Route::post('/', [LeaveEntitlementController::class, 'store'])->name('store');
            Route::get('/{leaveEntitlement}', [LeaveEntitlementController::class, 'show'])->name('show');
            Route::get('/{leaveEntitlement}/edit', [LeaveEntitlementController::class, 'edit'])->name('edit');
            Route::put('/{leaveEntitlement}', [LeaveEntitlementController::class, 'update'])->name('update');
            Route::delete('/{leaveEntitlement}', [LeaveEntitlementController::class, 'destroy'])->name('destroy');
            Route::get('/available-leave-types', [LeaveEntitlementController::class, 'getAvailableLeaveTypes'])->name('available-leave-types');

            // Management routes
            Route::post('/generate-project', [LeaveEntitlementController::class, 'generateProjectEntitlements'])->name('generate-project');
            Route::post('/generate-selected-project', [LeaveEntitlementController::class, 'generateSelectedProjectEntitlements'])->name('generate-selected-project');
            Route::post('/clear-entitlements', [LeaveEntitlementController::class, 'clearAllEntitlements'])->name('clear-entitlements');

            // Individual employee entitlement management
            Route::get('/employee/{employee}', [LeaveEntitlementController::class, 'showEmployee'])->name('employee.show');
            Route::get('/employee/{employee}/edit', [LeaveEntitlementController::class, 'editEmployee'])->name('employee.edit');
            Route::put('/employee/{employee}', [LeaveEntitlementController::class, 'updateEmployee'])->name('employee.update');
            Route::delete('/employee/{employee}/period', [LeaveEntitlementController::class, 'deletePeriodEntitlements'])->name('employee.delete-period');

            // Leave calculation details
            Route::get('/employee/{employee}/calculation-details', [LeaveEntitlementController::class, 'showLeaveCalculationDetails'])->name('employee.calculation-details');
            Route::post('/calculation-details-ajax', [LeaveEntitlementController::class, 'getLeaveCalculationDetailsAjax'])->name('calculation-details-ajax');
        });

        // Leave Types (Master Data)
        Route::prefix('types')->name('types.')->group(function () {
            Route::get('/', [LeaveTypeController::class, 'index'])->name('index');
            Route::get('/data', [LeaveTypeController::class, 'data'])->name('data');
            Route::get('/create', [LeaveTypeController::class, 'create'])->name('create');
            Route::post('/', [LeaveTypeController::class, 'store'])->name('store');
            Route::get('/{leaveType}', [LeaveTypeController::class, 'show'])->name('show');
            Route::get('/{leaveType}/edit', [LeaveTypeController::class, 'edit'])->name('edit');
            Route::put('/{leaveType}', [LeaveTypeController::class, 'update'])->name('update');
            Route::delete('/{leaveType}', [LeaveTypeController::class, 'destroy'])->name('destroy');
            Route::post('/{leaveType}/toggle-status', [LeaveTypeController::class, 'toggleStatus'])->name('toggle-status');
        });

        // National holidays (manual master data)
        Route::prefix('national-holidays')->name('national-holidays.')->group(function () {
            Route::get('/', [NationalHolidayController::class, 'index'])->name('index');
            Route::get('/data', [NationalHolidayController::class, 'data'])->name('data');
            Route::post('/', [NationalHolidayController::class, 'store'])->name('store');
            Route::put('/{nationalHoliday}', [NationalHolidayController::class, 'update'])->name('update');
            Route::delete('/{nationalHoliday}', [NationalHolidayController::class, 'destroy'])->name('destroy');
        });

        // Leave Reports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [LeaveReportController::class, 'index'])->name('index');

            // New comprehensive reports
            Route::get('/monitoring', [LeaveReportController::class, 'monitoring'])->name('monitoring');
            Route::get('/monitoring/export', [LeaveReportController::class, 'exportMonitoring'])->name('monitoring.export');

            Route::get('/cancellation', [LeaveReportController::class, 'cancellation'])->name('cancellation');
            Route::get('/cancellation/export', [LeaveReportController::class, 'exportCancellation'])->name('cancellation.export');

            Route::get('/entitlement-detailed', [LeaveReportController::class, 'entitlementDetailed'])->name('entitlement-detailed');

            Route::get('/auto-conversion', [LeaveReportController::class, 'autoConversion'])->name('auto-conversion');

            // Legacy reports
            Route::get('/by-project', [LeaveReportController::class, 'byProject'])->name('by-project');
            Route::get('/export', [LeaveReportController::class, 'export'])->name('export');
            Route::get('/statistics', [LeaveReportController::class, 'statistics'])->name('statistics');
        });
    });

    // Roster Management Routes (New Clean Structure)
    Route::prefix('rosters')->name('rosters.')->group(function () {
        // Dashboard (must be before {roster} route to avoid conflict)
        Route::get('/dashboard', [RosterController::class, 'dashboard'])->name('dashboard');

        // Export/Import (must be before {roster} route to avoid conflict)
        Route::get('/export', [RosterController::class, 'export'])->name('export');
        Route::post('/import', [RosterController::class, 'import'])->name('import');
        Route::get('/calendar', [RosterController::class, 'calendar'])->name('calendar');

        // Main routes
        Route::get('/', [RosterController::class, 'index'])->name('index');
        Route::get('/{roster}', [RosterController::class, 'show'])->name('show');
        Route::post('/', [RosterController::class, 'store'])->name('store');
        Route::delete('/{roster}', [RosterController::class, 'destroy'])->name('destroy');

        // Cycle management
        Route::get('/cycles/{cycle}', [RosterController::class, 'getCycle'])->name('cycles.show');
        Route::post('/{roster}/cycles', [RosterController::class, 'addCycle'])->name('cycles.add');
        Route::put('/cycles/{cycle}', [RosterController::class, 'updateCycle'])->name('cycles.update');
        Route::delete('/cycles/{cycle}', [RosterController::class, 'deleteCycle'])->name('cycles.delete');

        // Helper endpoints
        Route::get('/{roster}/statistics', [RosterController::class, 'getStatistics'])->name('statistics');
    });

    // ========================================
    // GAMMA SECTION - Flight Management (referensi: leave prefix)
    // ========================================
    Route::prefix('flight')->group(function () {
        // Flight Requests -> flight/requests (nama: flight-requests.*)
        Route::prefix('requests')->name('flight-requests.')->group(function () {
            Route::get('/', [FlightRequestController::class, 'index'])->name('index');
            Route::get('/data', [FlightRequestController::class, 'data'])->name('data');
            Route::get('/api/leave-requests', [FlightRequestController::class, 'getLeaveRequests'])->name('api.leave-requests');
            Route::get('/api/official-travels', [FlightRequestController::class, 'getOfficialTravels'])->name('api.official-travels');
            Route::get('/api/employees', [FlightRequestController::class, 'getEmployees'])->name('api.employees');
            Route::get('/create', [FlightRequestController::class, 'create'])->name('create');
            Route::post('/', [FlightRequestController::class, 'store'])->name('store');
            Route::get('/{flightRequest}', [FlightRequestController::class, 'show'])->name('show');
            Route::get('/{flightRequest}/edit', [FlightRequestController::class, 'edit'])->name('edit');
            Route::put('/{flightRequest}', [FlightRequestController::class, 'update'])->name('update');
            Route::delete('/{flightRequest}', [FlightRequestController::class, 'destroy'])->name('destroy');
            Route::post('/{flightRequest}/submit', [FlightRequestController::class, 'submit'])->name('submit');
            Route::put('/{flightRequest}/update-approvers', [FlightRequestController::class, 'updateApprovers'])->name('update-approvers');
            Route::post('/{flightRequest}/cancel', [FlightRequestController::class, 'cancel'])->name('cancel');
            Route::post('/{flightRequest}/complete', [FlightRequestController::class, 'complete'])->name('complete');
            Route::get('/{flightRequest}/print', [FlightRequestController::class, 'print'])->name('print');
        });

        // Personal/My Requests -> flight/my-requests (nama: flight-requests.my-requests, flight-requests.my-requests.*)
        Route::prefix('my-requests')->name('flight-requests.')->group(function () {
            Route::get('/', [FlightRequestController::class, 'myRequests'])->name('my-requests');
            Route::get('/data', [FlightRequestController::class, 'myRequestsData'])->name('my-requests.data');
            Route::get('/api/leave-requests', [FlightRequestController::class, 'getMyLeaveRequests'])->name('my-requests.api.leave-requests');
            Route::get('/api/official-travels', [FlightRequestController::class, 'getMyOfficialTravels'])->name('my-requests.api.official-travels');
            Route::get('/create', [FlightRequestController::class, 'myRequestsCreate'])->name('my-requests.create');
            Route::post('/', [FlightRequestController::class, 'myRequestsStore'])->name('my-requests.store');
            Route::get('/{flightRequest}', [FlightRequestController::class, 'myRequestsShow'])->name('my-requests.show');
            Route::get('/{flightRequest}/edit', [FlightRequestController::class, 'myRequestsEdit'])->name('my-requests.edit');
            Route::put('/{flightRequest}', [FlightRequestController::class, 'myRequestsUpdate'])->name('my-requests.update');
        });

        // Flight Reports -> flight/reports (nama: flight.reports.*, referensi: leave.reports)
        Route::prefix('reports')->name('flight.reports.')->group(function () {
            Route::get('/', [FlightReportController::class, 'index'])->name('index');
            Route::get('/flight-management', [FlightReportController::class, 'flightManagement'])->name('flight-management');
            Route::get('/flight-management/data', [FlightReportController::class, 'flightManagementData'])->name('flight-management.data');
            Route::get('/flight-management/export', [FlightReportController::class, 'exportFlightManagement'])->name('flight-management.export');
            Route::get('/fr-status', [FlightReportController::class, 'frStatus'])->name('fr-status');
            Route::get('/fr-status/data', [FlightReportController::class, 'frStatusData'])->name('fr-status.data');
            Route::get('/fr-status/export', [FlightReportController::class, 'exportFrStatus'])->name('fr-status.export');
            Route::get('/vendor-summary', [FlightReportController::class, 'vendorSummary'])->name('vendor-summary');
            Route::get('/vendor-summary/data', [FlightReportController::class, 'vendorSummaryData'])->name('vendor-summary.data');
            Route::get('/vendor-summary/export', [FlightReportController::class, 'exportVendorSummary'])->name('vendor-summary.export');
            Route::get('/site-usage', [FlightReportController::class, 'siteUsage'])->name('site-usage');
            Route::get('/site-usage/data', [FlightReportController::class, 'siteUsageData'])->name('site-usage.data');
            Route::get('/site-usage/export', [FlightReportController::class, 'exportSiteUsage'])->name('site-usage.export');
        });

        // Flight Request Issuances (LG) -> flight/issuances (nama: flight-issuances.*)
        Route::prefix('issuances')->name('flight-issuances.')->group(function () {
            Route::get('/', [FlightRequestIssuanceController::class, 'index'])->name('index');
            Route::get('/data', [FlightRequestIssuanceController::class, 'data'])->name('data');
            Route::get('/select-flight-requests', [FlightRequestIssuanceController::class, 'selectFlightRequests'])->name('select-flight-requests');
            Route::post('/store-selected-frs', [FlightRequestIssuanceController::class, 'storeSelectedFrs'])->name('store-selected-frs');
            Route::get('/create', [FlightRequestIssuanceController::class, 'create'])->name('create');
            Route::post('/', [FlightRequestIssuanceController::class, 'store'])->name('store');
            Route::get('/{issuance}', [FlightRequestIssuanceController::class, 'show'])->name('show');
            Route::get('/{issuance}/edit', [FlightRequestIssuanceController::class, 'edit'])->name('edit');
            Route::put('/{issuance}', [FlightRequestIssuanceController::class, 'update'])->name('update');
            Route::get('/{issuance}/print', [FlightRequestIssuanceController::class, 'print'])->name('print');
            Route::delete('/{issuance}', [FlightRequestIssuanceController::class, 'destroy'])->name('destroy');
            Route::get('/letter-numbers', [FlightRequestIssuanceController::class, 'getLetterNumbers'])->name('letter-numbers');
        });
    });

    // Business Partners (Master Data)
    Route::prefix('business-partners')->name('business-partners.')->group(function () {
        Route::get('/', [BusinessPartnerController::class, 'index'])->name('index');
        Route::get('/data', [BusinessPartnerController::class, 'data'])->name('data');
        Route::get('/create', [BusinessPartnerController::class, 'create'])->name('create');
        Route::post('/', [BusinessPartnerController::class, 'store'])->name('store');
        Route::get('/{businessPartner}/edit', [BusinessPartnerController::class, 'edit'])->name('edit');
        Route::put('/{businessPartner}', [BusinessPartnerController::class, 'update'])->name('update');
        Route::delete('/{businessPartner}', [BusinessPartnerController::class, 'destroy'])->name('destroy');
    });
});
