**Purpose**: Record technical decisions and rationale for future reference
**Last Updated**: 2026-12-29

# Technical Decision Records - ARKA HERO HRMS

## Decision Template

Decision: [Title] - [YYYY-MM-DD]

**Context**: [What situation led to this decision?]

**Options Considered**:

1. **Option A**: [Description]
    - ✅ Pros: [Benefits]
    - ❌ Cons: [Drawbacks]
2. **Option B**: [Description]
    - ✅ Pros: [Benefits]
    - ❌ Cons: [Drawbacks]

**Decision**: [What we chose]

**Rationale**: [Why we chose this option]

**Implementation**: [How this affects the codebase]

**Review Date**: [When to revisit this decision]

---

## Recent Decisions

### Decision: Ticket report FR Approved Date follows each FRF - 2026-12-29

**Context**: One LG can cover several FRFs. The ticket report joined that pivot and kept one FRF per ticket, so a later FRF could show an earlier FRF's date. FRF approval cards show each approver's `decisionAt()`.

**Decision**: Resolve each ticket to its own FRF, then use that FRF's last approved `decisionAt()` as FR Approved Date. Fall back to `approved_at` only when approval plans are missing. Do not use `requested_at`.

**Review Date**: If tickets always store `flight_request_detail_id`.

### Decision: Flight site report groups by passenger project - 2026-12-29

**Context**: The site/project report needs one site per ticket. FR stores a project name snapshot, while the ticket report already reads site from the passenger's active administration.

**Decision**: Group by the passenger active administration project label (`project_code - project_name`). If the passenger has no project, use the FR project name and map it back to the same label when the project exists.

**Review Date**: If tickets later store a site snapshot at issuance time.

### Decision: LG invoice is stored on the issuance - 2026-12-29

**Context**: Clients need to know whether an LG already has a vendor invoice. Hero has no invoice table linked to LG, and payment-request invoices are not tied to LG numbers.

**Decision**: Store `invoice_number` and `invoice_date` on `flight_request_issuances`. `has_invoice` is derived from a filled invoice number. External apps update invoice through a dedicated endpoint so they do not resubmit tickets.

**Review Date**: If invoices later come from a finance system with a stable LG reference.

### Decision: FRF and LG API uses API key and web status rules - 2026-12-28

**Context**: External clients need complete FRF and LG access. Web uses session + permissions. Current `/api/*` uses `X-API-Key`, not Sanctum.

**Options Considered**:

1. **Sanctum user tokens** — matches old architecture notes, but current API middleware is API key.
2. **API key + required `requested_by` / `issued_by`** — matches live API auth; actor ids satisfy NOT NULL user FKs.

**Decision**: Option 2. API is HR-scoped (company via `X-Company-Id`). Approval decisions stay on Approval Request. Contract in `docs/FLIGHT_API.md`.

**Implementation**: `FlightRequestApiController`, `FlightIssuanceApiController`, `routes/api.php`.

**Review Date**: When API auth moves to per-user tokens.

### Decision: Inventories — ikat UUID Hero, Hero read-only - 2026-11-16

**Context**: ARAIM punya CRUD inventories; Hero perlu menampilkan barang yang sedang dipegang orang di detail karyawan. NIK karyawan kontrak bisa berganti; menyimpan NIK sebagai ikatan akan putus. Istilah kode/UI: **inventories** (bukan perbekalan/holdings).

**Options Considered**:

1. **Salin inventories ke DB Hero** — sync berat, risiko stale.
2. **Ikat lewat NIK** — putus saat NIK administrasi berubah.
3. **Ikat `employees.hero_employee_id` (UUID Hero); Hero baca API ARAIM live** — tidak ada salinan; NIK berubah tidak memutus ikatan.

**Decision**: Opsi 3. CRUD tetap di ARAIM. Hero hanya lookup orang (id + nama + NIK aktif) untuk form ikatan ARAIM, dan tampilan inventories di detail karyawan via `GET {ARAIM_API_URL}/hero/employees/{heroEmployeeId}/inventories` dengan `X-API-Key` (`ARAIM_API_KEY` = ARAIM `API_KEY`). Bukan Sanctum/Bearer. Tidak ada form verifikasi/opname di kedua sisi untuk scope ini.

**Implementation**: Rencana langkah Hero di `docs/analisa-pengecekan-aset-karyawan.md` (§ Langkah kerja di Arka Hero).

**Review Date**: Setelah inventories UI live di production.

### Decision: Cancelled FOA does not hold the letter - 2026-10-21

**Context**: Cancel returns the letter to reserved, but unique `letter_number_id` and the duplicate check still blocked a new FOA (FOA4971).

**Decision**: Duplicate check skips `cancelled`. Uniqueness is a generated `active_letter_number_id` that is NULL when status is cancelled, so the letter can be saved on a new FOA. The cancelled row keeps `letter_number_id` for history.

### Decision: FPTK close is a history table, reopen allowed - 2026-10-07

**Context**: HR needs to close an approved FPTK because the position is filled by an internal promotion/transfer, or because the FPTK is voided for reasons that are not a hold. HR closes promotion cases only once they are final, but asked for a rare reopen option.

**Options Considered**:

1. **Columns on `recruitment_requests`** (close_reason, close_notes): the notes are overwritten on reopen
2. **`recruitment_request_closures` table** (one row per close, reopen fields on the same row), like `recruitment_request_holds`

**Decision**: Option 2. Promotion is a note only (no employee link). In-process sessions are auto-cancelled. The hold permission is reused.

**Implementation**: See MEMORY [079]. Fulfilled and expired closes also record a row and cannot be reopened. Review: 2027-04 (decide whether promotion should link the employee).

### Decision: FOA No = FOA-{project_code}-{sequence} - 2026-09-21

**Context**: Same letter string (FOA4965) exists per project; users confuse FOA No with letter number. Want distinct FOA No without changing letter master format.

**Decision**: Keep letter as `FOA4965`. Derive `vehicle_assignments.form_number` as `FOA-{project_code}-{sequence}` from the letter's project.

**Implementation**: `VehicleAssignment::formatFormNumber($letter, $projectCode)`; UI preview via `data-project-code`.

### Decision: FOA form_number not globally unique - 2026-09-11

**Context**: Letter numbers are per-project; the same FOA string (e.g. FOA4964) can be reserved for HO while already used for APS. Global unique on `vehicle_assignments.form_number` blocked the second assignment after app validation was correctly scoped to `letter_number_id`.

**Options Considered**:

1. **Force global FOA sequence** — change letter generation so FOA numbers never repeat across projects
2. **Unique on `letter_number_id`; index (non-unique) on `form_number`** — align DB with letter_numbers uniqueness model

**Decision**: Option 2.

**Rationale**: Matches existing letter_numbers design and incomplete fix [055]. List UI already shows project/date to disambiguate identical FOA strings.

**Implementation**: Migration `2026_09_11_150000_relax_vehicle_assignments_form_number_unique.php`.

### Decision: Overlapping leave windows follow the submitted period - 2026-09-25

**Context**: An employee can have two open entitlements of the same leave type whose dates overlap (old DOH anniversary plus a later mutation anniversary). Unordered `first()` charged the older row, so the form showed one balance and submit validated another.

**Decision**: When the request sends `leave_period`, that row is the accounting window. For annual and LSL the leave dates must fall inside it. When no label matches, the window with the latest `period_start` that contains the dates is used. Same rule for the leave-period lookup and the approval fallback.

**Implementation**: `LeaveEntitlement::pickCovering()`, `LeaveRequestController::findLeaveEntitlementForRequest()`, `getLeavePeriod()`, `LeaveRequest::matchingEntitlement()`.

---

### Decision: Employee mutation anchors annual leave - 2026-09-08

**Context**: Project transfer must change the Cuti Tahunan anniversary without treating the move as a new hire or resetting LSL / years of service.

**Decision**: Thin `employee_mutations` table (date + destination project). Latest row is the annual-leave anniversary and the leave-settings project. Service Start DOH still owns LSL and years of service. See `docs/adr/0013-employee-mutation-annual-leave-anchor.md`.

---

### Decision: Leave Period date fence only for annual/LSL - 2026-08-19

**Context**: Leave Request date pickers and entitlement matching treated Leave Period as a date fence for every leave type, which blocked paid/unpaid leave whose dates fall outside the current entitlement year.

**Decision**: Cuti Tahunan and Cuti Panjang keep Leave Period as a date fence. Cuti Dibayar and Izin Tanpa Upah use it only as an accounting window; dates are unbounded by the period; remaining days of the current period still apply. Snapshot the period at create; approval/cancel charge that snapshot. Hide the field on create/edit; keep it on detail/print/email/approval.

**Rationale**: Retrospective paid leave (especially sick leave) must not be clipped by the entitlement calendar. Quota still needs a stable window so approval after year-end does not debit the wrong year.

**Implementation**: `LeaveType::usesLeavePeriodAsDateFence()`, `LeaveRequest::matchingEntitlement()`, `LeaveRequestController` snapshot helpers, date pickers on create/edit (HR and My Request). See `docs/adr/0001-leave-period-date-fence.md` and `CONTEXT.md`.

**Review Date**: 2026-11-19

---

### Decision: Form of Assignment (FOA) requestor → driver trip log - 2026-08-11

**Context**: HCS needs digital Form of Assignment (ARKA/HCS/IV/04.02) using existing Light Vehicle master: requestor prepares the form, driver fills jam/KM and may add destinations including return, then closes at origin.

**Options Considered**:

1. **Letter number + ApprovalPlan (like RCR)** — consistent with other GAMMA docs, but paper FOA uses a simple sequential number and operational stamps, not HR multi-level approval
2. **Requestor issue → driver trip log → close at origin** with dynamic stops (`destination` + `is_manual` like Official Travel) — matches operational handoff of printed FOA to the driver

**Decision**: Option 2 for workflow (no ApprovalPlan). Numbering uses Letter Number category **FOA**; FOA No = `FOA0001` (same as letter number). Reserved on draft, `markAsUsed` on Issue. Destinations reuse LOT project-vs-manual pattern. Closing bumps `vehicles.odometer` when return arrive KM is higher.

**Implementation**: `vehicle_assignments` (+ `letter_number_id`/`letter_number`) + stops + passengers; `VehicleAssignmentController`; `FoaLetterCategorySeeder`; `docs/VEHICLE_ASSIGNMENT_FOA_DESIGN.md`; `VehicleAssignmentPermissionSeeder`.

**Review Date**: 2026-11-11

---

### Decision: Disciplinary import deferred documents - 2026-08-10

**Context**: HCS needs bulk Excel import of historical/pembinaan/SP records, but scanned supporting letters are often attached later.

**Options Considered**:

1. **Weaken create validation globally** — simpler, but breaks audit expectation that new issues always have a letter
2. **`imported_at` flag + deferred upload only for imported rows** — create stays document-required; import skips file; UI upload later

**Decision**: Option 2. Import goes through `DisciplinaryService` (floor/criteria/validity). Reuse `employee-disciplinaries.show|create|edit` (no new permissions). Pattern matches Vehicles export/import UX.

**Implementation**: Migration `imported_at`; `EmployeeDisciplinaryExport`/`EmployeeDisciplinaryImport`; routes `export`/`template`/`import`/`upload-document`.

**Review Date**: 2026-11-10

---

### Decision: Personal My Disciplinary Record view-only - 2026-08-10

**Context**: Employees need to see their own coaching/counseling/SP history without HR write actions.

**Decision**: Add `personal.disciplinary.view-own` with routes under `/employee-disciplinaries/my-records*` (list + detail + download own docs only). Surface stats/recent on My Dashboard. No create/edit/delete for personal users.

**Implementation**: `EmployeeDisciplinaryController::myRecords*`, `dashboard.personal` widgets, sidebar My Features.

**Review Date**: 2026-11-10

---

### Decision: Pembinaan & SP single table + independent Coaching/Counseling - 2026-08-07

**Context**: HCS needs Coaching, Counseling, and SP1–SP3 with validity windows, floor rules, multi PP criteria, and auto-termination after SP3. Coaching and Counseling must not require order.

**Options Considered**:

1. **Separate tables** for pembinaan vs SP — clearer domains, harder shared floor/history UX
2. **Single `employee_disciplinaries` + criteria master/pivot** — one floor engine, scope-filtered menus

**Decision**: Option 2. Coaching/Counseling are equal band (no mutual floor); SP floor is `sp1|sp2|sp3` only. **While an SP is still valid, another violation must escalate** (`allowedTypes` uses rank **strictly greater** than floor — same level blocked; jump-up allowed with matching PP criteria). Criteria via `disciplinary_criteria` + M2M pivot (1..n). Expire by scheduler + lazy check clears floor. Post-SP3 repeat → terminate active administration (no full COE checklist in phase 1). Create UI pre-selects `suggest_next`; edit may keep current type but cannot downgrade below the active SP.

**Rationale**: Matches Employee Bonds CRUD pattern; keeps escalation rules in `DisciplinaryService`; HCS can seed PP criteria later without schema change.

**Implementation**: Controllers under Employee Management sidebar; permissions `employee-disciplinaries.*` / `disciplinary-criteria.*`; command `disciplinary:expire`. Clarified 2026-08-10: auto-escalate on repeat during validity (not re-issue equal SP).

**Review Date**: 2026-11-07

### Decision: Telegram Fuel Bot in same HERO repo (Level-2 AI) - 2026-08-05

**Context**: Drivers often fuel outside Arka network; PWA alone cannot reach HERO. Need cheap off-network capture that still feeds verify → claim.

**Options Considered**: Google Forms / WA / Telegram / mini-app / VPN-only.

**Decision**: Telegram bot in **arka-hero** (not a separate service). Automation level 2: AI extract → YA/TIDAK → auto ingest. Whitelist from GAMMA HERO UI.

**Rationale**: Same auth/DB/OpenRouter stack; no second deploy; Telegram works on public internet; Level-2 reduces bad OCR pushes.

**Implementation**: `fuel_bot_*` tables, webhook `/api/v1/telegram/fuel-bot/webhook` (secret, no API key), ingest → `fuel_records.submitted`.

**Review Date**: 2026-11-05

### Decision: Remove Unused leave_calculations Table - 2026-01-15

**Context**: The `leave_calculations` table and `LeaveCalculation` model were introduced as future infrastructure for an audit trail of leave entitlement calculations, but no code ever populated or queried this table. All current leave logic relies on `leave_entitlements` + `leave_requests` with runtime calculations in `LeaveEntitlement::getLeaveCalculationDetails()`.

**Options Considered**:

1. **Implement Full Audit Trail Using leave_calculations**
    - ✅ Pros: Strong historical audit trail, point-in-time balance snapshots, better for compliance
    - ❌ Cons: Additional complexity, data duplication, requires service layer and backfill, not currently needed by business
2. **Remove Table and Model as Unused Infrastructure**
    - ✅ Pros: Simpler schema, no dead code, clearer architecture, no maintenance cost for unused components
    - ❌ Cons: Losing prepared path for future audit-trail implementation (would need new migration later)
3. **Keep Table and Model but Still Unused**
    - ✅ Pros: Future option remains open without immediate work
    - ❌ Cons: Technical debt (dead schema + model), confusing for future developers, misleading documentation

**Decision**: Remove unused `leave_calculations` table and `LeaveCalculation` model.

**Rationale**:

- No production code path ever writes to or reads from `leave_calculations` (confirmed via code search and DB count = 0)
- Current leave features (entitlements, requests, reports) work entirely via `leave_entitlements` and `leave_requests`
- Keeping unused schema and model adds cognitive load and can mislead future maintenance
- If a formal audit trail is required in the future, it can be reintroduced with a fresh design aligned to real requirements

**Implementation**:

- Added migration `2026_01_15_120000_drop_leave_calculations_table.php` to drop `leave_calculations` (with down() recreating the latest known structure)
- Deleted `app/Models/LeaveCalculation.php`
- Removed `leaveCalculations()` relationship from `LeaveRequest` model
- Updated `docs/architecture.md` to remove `LeaveCalculation` and `leave_calculations` from the current model/table list

**Review Date**: 2026-12-01 (revisit if audit/compliance requirements around leave balances appear)

### Decision: Leave Entitlement Dual-System Architecture - 2025-09-XX

**Context**: ARKA has two types of projects with different leave management needs:

-   Standard projects: Traditional office-based work with DOH-based leave entitlements
-   Operational projects: Shift-based work requiring roster management and periodic leave

**Options Considered**:

1. **Single System with Complex Rules**
    - ✅ Pros: Unified codebase, single table structure, easier maintenance
    - ❌ Cons: Complex conditional logic, difficult to understand, prone to bugs
2. **Separate Systems for Each Project Type**
    - ✅ Pros: Clear separation, easier to understand, independent evolution
    - ❌ Cons: Code duplication, separate UIs, harder to maintain consistency
3. **Hybrid System with Project Classification**
    - ✅ Pros: Single codebase with clear business rules, flexible, maintainable
    - ❌ Cons: Requires project classification configuration, some conditional logic

**Decision**: Hybrid System with Project Classification

**Rationale**:

-   Projects table includes `leave_type` field ('standard' vs 'periodic')
-   Single entitlement generation system that adapts based on project classification
-   Group 1 (standard): DOH-based calculations only
-   Group 2 (periodic): Hybrid calculation (roster-based periodic + DOH-based standard types)
-   Maintains single database schema while supporting different business rules
-   Clear documentation in technical flow document

**Implementation**:

-   `projects.leave_type` column determines calculation method
-   `LeaveEntitlementController::generateProjectEntitlements()` contains business logic
-   `docs/LEAVE_ENTITLEMENT_TECHNICAL_FLOW.md` documents the rules
-   LSL special rules implemented for Group 2 (requires 10 days periodic leave taken)
-   Roster system integrated with `levels` table for pattern configuration

**Review Date**: 2026-06-01 (after 6 months of production use)

---

### Decision: Recruitment Multi-Stage Table Architecture - 2025-08-XX

**Context**: Initial recruitment system used single `recruitment_assessments` and `recruitment_offers` tables. As requirements grew, it became difficult to manage different data structures for each recruitment stage (CV review, psychometric test, theory test, interviews, offering, MCU, hiring).

**Options Considered**:

1. **Single Table with JSON Columns**
    - ✅ Pros: Simple schema, easy to add fields, flexible structure
    - ❌ Cons: No query optimization, difficult validation, poor data integrity, hard to report
2. **Single Table with Many Nullable Columns**
    - ✅ Pros: Relational structure, query optimization possible
    - ❌ Cons: Very wide table, many unused columns per record, confusing schema
3. **Separate Table Per Stage**
    - ✅ Pros: Clear data structure, optimal queries, strong validation, easy to extend
    - ❌ Cons: More migrations, more models, more complexity in code

**Decision**: Separate Table Per Stage

**Rationale**:

-   Each recruitment stage has distinct data requirements
-   CV Review: result, notes
-   Psikotes: provider, result, score, notes
-   Theory Test: result, score, notes
-   Interview: 3 separate interview records (user, HR, director) with different assessors
-   Offering: salary offer, negotiation, acceptance decision
-   MCU: provider, result, notes
-   Hiring: agreement type, start date, employee creation

**Implementation**:

-   Created 7 stage-specific tables: `recruitment_cv_reviews`, `recruitment_psikotes`, `recruitment_tes_teori`, `recruitment_interviews`, `recruitment_offerings`, `recruitment_mcu`, `recruitment_hiring`
-   `recruitment_sessions` table tracks current stage and overall status
-   `RecruitmentSessionController` manages stage transitions
-   Migration 2025_08_07_150012 drops old tables
-   Each stage has dedicated update methods in controller

**Review Date**: 2026-03-01

---

### Decision: Centralized Letter Numbering System - 2025-06-XX

**Context**: Multiple document types (Official Travel, Recruitment FPTK, future documents) require sequential letter numbers. Manual assignment was error-prone and caused number conflicts.

**Options Considered**:

1. **Per-Module Letter Numbering**
    - ✅ Pros: Simple per-module implementation, no dependencies
    - ❌ Cons: Duplicate code, inconsistent formats, no centralized tracking
2. **Centralized Service with Database**
    - ✅ Pros: Single source of truth, consistent format, lifecycle tracking, integration ready
    - ❌ Cons: Additional complexity, requires API integration
3. **Manual Assignment Only**
    - ✅ Pros: Simple, no automation needed
    - ❌ Cons: Error-prone, slow, no tracking

**Decision**: Centralized Service with Database

**Rationale**:

-   Letter numbers are critical business documents requiring auditability
-   Sequential number generation needs to be thread-safe and conflict-free
-   Multiple document types will need letter numbers in the future
-   Letter number lifecycle (available → reserved → used → cancelled) needed for proper tracking
-   API integration allows documents to auto-request numbers upon approval

**Implementation**:

-   `letter_categories` table: category configuration (code, format, numbering behavior)
-   `letter_subjects` table: subject templates per category
-   `letter_numbers` table: letter number records with status tracking
-   `LetterNumberApiController`: API endpoints for document integration
-   Format: `{sequential}/{category_code}/{subject_code}/{project_code}/{month_roman}/{year}`
-   Integration points: `OfficialtravelController`, `RecruitmentRequestController`
-   Auto-assignment on approval via API call

**Review Date**: 2026-06-01

---

### Decision: Laravel Sanctum for API Authentication - 2025-03-XX

**Context**: Need to provide RESTful API access for potential mobile app, third-party integrations, and JavaScript SPA features while maintaining session-based authentication for web interface.

**Options Considered**:

1. **Laravel Passport (OAuth2)**
    - ✅ Pros: Full OAuth2 implementation, supports client credentials, industry standard
    - ❌ Cons: Overkill for internal API, complex setup, more overhead
2. **Laravel Sanctum (Token-based)**
    - ✅ Pros: Lightweight, simple token management, works with SPA and mobile, built for Laravel
    - ❌ Cons: No OAuth2 flows, simpler than Passport
3. **JWT (tymon/jwt-auth)**
    - ✅ Pros: Stateless, standard JWT implementation
    - ❌ Cons: Third-party package, more complex to integrate with Laravel ecosystem

**Decision**: Laravel Sanctum

**Rationale**:

-   Lightweight solution perfect for first-party API authentication
-   Supports both SPA authentication and mobile app tokens
-   Easy integration with existing session-based authentication
-   Built and maintained by Laravel team
-   Sufficient for current and foreseeable future needs
-   Simple token management (issue, revoke, expiry)

**Implementation**:

-   Installed `laravel/sanctum` package
-   API routes protected with `auth:sanctum` middleware
-   Authentication endpoints: `/api/v1/auth/login`, `/api/v1/auth/logout`, `/api/v1/auth/user`
-   Token stored in `personal_access_tokens` table
-   Legacy `/api/*` routes remain unprotected for backward compatibility
-   Versioned `/api/v1/*` routes require authentication

**Review Date**: 2027-01-01 (after 2 years of use)

---

### Decision: AdminLTE 3 for UI Framework - 2025-XX-XX

**Context**: Need professional admin dashboard interface with comprehensive UI components, responsive design, and active community support.

**Options Considered**:

1. **Custom Bootstrap 4 Implementation**
    - ✅ Pros: Full control, no third-party dependencies, lightweight
    - ❌ Cons: Time-consuming, need to build all components from scratch, harder to maintain
2. **AdminLTE 3 (Bootstrap 4 based)**
    - ✅ Pros: Comprehensive components, professional design, active community, Laravel integration, pre-built widgets
    - ❌ Cons: Some unused features, specific design constraints
3. **CoreUI**
    - ✅ Pros: Modern design, good documentation
    - ❌ Cons: Less Laravel-focused, smaller community

**Decision**: AdminLTE 3

**Rationale**:

-   Most popular admin template for Laravel (large community)
-   Comprehensive widget library (cards, tables, forms, charts)
-   Bootstrap 4 based (familiar to developers)
-   Excellent documentation and examples
-   Professional appearance suitable for enterprise HR system
-   Active maintenance and regular updates
-   Includes Chart.js integration for dashboards
-   Pre-built authentication pages

**Implementation**:

-   AdminLTE 3 assets in `public/assets/`
-   Main layout: `resources/views/layouts/app.blade.php`
-   Blade components for common widgets
-   Custom CSS in `resources/css/app.css` for ARKA-specific branding
-   JavaScript initialization in view files
-   Badge color system for recruitment results: success (green), danger (red), warning (yellow), secondary (gray)

**Review Date**: 2026-12-01

---

### Decision: Spatie Laravel Permission for RBAC - 2025-03-XX

**Context**: Need robust role-based access control system to manage permissions for different user types (Administrator, HR Supervisor, HR Manager, Division Manager, Employee).

**Options Considered**:

1. **Custom RBAC Implementation**
    - ✅ Pros: Full control, no dependencies, tailored to needs
    - ❌ Cons: Time-consuming, need to handle all edge cases, maintenance burden
2. **Spatie Laravel Permission**
    - ✅ Pros: Battle-tested, flexible, comprehensive features, active maintenance, Laravel-first
    - ❌ Cons: Learning curve, some features may not be needed
3. **Laravel Built-in Gates & Policies Only**
    - ✅ Pros: Native Laravel, simple for basic needs
    - ❌ Cons: No role management UI, manual permission assignment, lacks advanced features

**Decision**: Spatie Laravel Permission

**Rationale**:

-   Industry-standard package for Laravel RBAC
-   Supports roles and direct permissions
-   Flexible: assign permissions to roles or directly to users
-   Middleware support for route protection
-   Blade directives for UI permission checks (@role, @can)
-   Database-backed (easy to manage via UI)
-   Caching support for performance
-   Widely used and well-documented

**Implementation**:

-   Package: `spatie/laravel-permission: ^6.16`
-   Tables: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`
-   Predefined roles: administrator, hr-supervisor, hr-manager, div-manager, user
-   Seeders: `RoleAndPermissionSeeder`, `RecruitmentRolePermissionSeeder`
-   Controllers: `RoleController`, `PermissionController` for management UI
-   Middleware: `role`, `permission` for route protection
-   Models: `User` model uses `HasRoles` trait

**Review Date**: 2027-01-01

---

### Decision: Project-Based Leave Type Classification - 2025-09-XX

**Context**: Different projects have different leave management requirements. Need a way to distinguish between standard office work and shift-based operational work.

**Options Considered**:

1. **Hardcoded Project Lists in Code**
    - ✅ Pros: Simple, no database changes needed
    - ❌ Cons: Requires code deployment for changes, not flexible, hard to maintain
2. **Boolean Flag: is_operational**
    - ✅ Pros: Simple database change, clear distinction
    - ❌ Cons: Limited to two types, not extensible if more types needed
3. **Enum Field: leave_type**
    - ✅ Pros: Flexible for future types, clear semantics, database-driven
    - ❌ Cons: Requires migration, need to update existing records

**Decision**: Enum Field: leave_type

**Rationale**:

-   Future-proof: can add more leave types if needed (e.g., 'hybrid', 'remote')
-   Database-driven: no code deployment needed to classify new projects
-   Clear business meaning: 'standard' vs 'periodic'
-   Single source of truth in database
-   Easy to query and report on

**Implementation**:

-   Migration 2025_09_29_093451: added `leave_type` enum to `projects` table
-   Values: 'standard' (default), 'periodic'
-   Group 1 Projects (standard): 000H, 001H, APS, 021C, 025C
-   Group 2 Projects (periodic): 017C, 022C
-   Leave entitlement generation logic checks this field
-   Documented in `docs/LEAVE_ENTITLEMENT_TECHNICAL_FLOW.md`

**Review Date**: 2026-09-01

---

### Decision: Toast Helper Functions Over Toastr Library - 2025-XX-XX

**Context**: Need consistent notification system across the application. Initially using toastr JavaScript library directly, causing inconsistent styling and implementation.

**Options Considered**:

1. **Direct Toastr JavaScript Library Usage**
    - ✅ Pros: Full control, client-side only
    - ❌ Cons: Inconsistent usage, no server-side validation messages, different styles across modules
2. **SweetAlert2 Only**
    - ✅ Pros: Beautiful modals, comprehensive features
    - ❌ Cons: Overkill for simple notifications, more intrusive
3. **Custom Toast Helper Functions**
    - ✅ Pros: Consistent usage, server-side integration, simple API, unified styling
    - ❌ Cons: Abstraction layer, need to implement helper functions

**Decision**: Custom Toast Helper Functions

**Rationale**:

-   Consistent API across all controllers: `toast_success()`, `toast_error()`, `toast_warning()`, `toast_info()`
-   Server-side session flash messages automatically displayed
-   Single point of configuration for styling
-   Easy to switch underlying library if needed
-   Forces consistent usage patterns
-   Works with both redirect responses and API responses
-   English messages for consistency

**Implementation**:

-   Helper functions in `app/Helpers/Common.php`
-   Functions: `toast_success($message)`, `toast_error($message)`, `toast_warning($message)`, `toast_info($message)`
-   Auto-loaded via `composer.json` autoload files
-   Controllers return with toast helpers instead of direct toastr
-   JavaScript toast display in main layout
-   Package: `realrashid/sweet-alert` for underlying functionality

**Review Date**: 2026-06-01

---

### Decision: Postman API MCP for API Documentation - 2025-XX-XX

**Context**: Need to maintain API documentation synchronized with codebase. Manual Postman collection updates are time-consuming and error-prone.

**Options Considered**:

1. **Manual Postman Collection Updates**
    - ✅ Pros: Simple, no automation needed, full control
    - ❌ Cons: Time-consuming, error-prone, often outdated, hard to maintain
2. **Swagger/OpenAPI Specification**
    - ✅ Pros: Industry standard, auto-documentation, interactive UI
    - ❌ Cons: Requires extensive annotations, Laravel integration not perfect, learning curve
3. **Postman API MCP Integration**
    - ✅ Pros: Automated sync, maintains Postman format, programmatic access, folder organization
    - ❌ Cons: Requires MCP setup, depends on Postman API

**Decision**: Postman API MCP Integration

**Rationale**:

-   Automated sync of API routes to Postman collection
-   Maintains familiar Postman interface for testing
-   Programmatic collection updates via MCP tools
-   Organized folder structure matching Laravel route groups
-   Environment variables for BASE_URL and TOKEN
-   Can generate collections from OpenAPI specs
-   Supports mock server creation for testing
-   Team already uses Postman, no new tool to learn

**Implementation**:

-   MCP server: `postman-api-mcp`
-   Collection name: "ARKA HERO - API"
-   Workspace-scoped collection management
-   Folder organization:
    -   Authentication
    -   Departments, Employees, Official Travels
    -   Leave Management, Recruitment
    -   Master Data, Dashboard, Letter Numbers
-   Variables: `BASE_URL`, `TOKEN`
-   Rules documented in `.cursor/rules/postman-api.mdc`
-   Standard workflow: get workspace → get collection → update/create requests → sync

**Review Date**: 2026-06-01

---

## Future Decisions to Document

-   Testing strategy (when implemented)
-   CI/CD pipeline (when implemented)
-   Production deployment strategy
-   Backup and disaster recovery plan
-   Performance optimization strategies
-   Mobile app architecture (if developed)
-   Third-party integration patterns

---

**Next Review**: Review all decisions quarterly to ensure they remain valid and update as needed.
