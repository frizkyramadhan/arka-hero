**Purpose**: AI's persistent knowledge base for project context and learnings - ARKA HERO HRMS
**Last Updated**: 2026-12-29

### [108] Ticket report FR Approved Date follows each FRF (2026-12-29)

**Issue**: Report Flight Management menampilkan FR Approved Date yang tidak sama dengan FRF. Satu LG bisa memuat beberapa FRF, dan query report menempelkan FRF yang paling awal ke setiap tiket. Tanggal juga bisa jatuh ke `requested_at` jika `approved_at` kosong.

**Fix**: Setiap tiket memakai FRF-nya sendiri: tautan segmen, lalu penumpang/follower, lalu satu-satunya FRF di LG. FR Approved Date dan Target memakai tanggal full approve FRF itu, yaitu keputusan approver terakhir (`decisionAt()`), sama seperti kartu approval FRF. `requested_at` tidak dipakai lagi.

**Files**: `FlightReportController`, `tests/Feature/FlightReportTargetTest.php`

### [107] FOA list project + Vehicle Management report (2026-12-29)

FOA admin list shows Project (letter project, fallback origin project) and filters by it. Vehicle Management Reports sits at the bottom of the sidebar and opens `/vehicle-reports` (same hub pattern as other modules). FOA report is at `/vehicle-reports/foa` (filters, KM start/end/distance, Excel). Permission reuses `vehicle-assignments.show`.

### [106] Three remaining flight reports are live (2026-12-29)

**Issue**: Flight Reports still showed FR Status Monitoring, LG Summary by Vendor / Period, and Flight by Site / Project as Coming Soon.

**Fix**: `FlightReportController` now serves those three reports with the same filter-then-load and Excel export pattern as the ticket report. Site is the passenger active-administration project, falling back to the FR project name. Top route uses the linked segment, or the FR segment by ticket order when the ticket has no segment link.

**Files**: `FlightReportController`, `routes/web.php`, `resources/views/flight-reports/*`

### [105] Ticket report target starts at full FR approval (2026-12-29)

**Issue**: Report Flight Management menghitung Target dari tanggal FR diajukan. Proses tiket baru mulai setelah FR full approve, jadi Target terlihat terlalu lama.

**Fix**: Kolom laporan memakai `approved_at` (fallback `requested_at` jika kosong). Target = selisih hari dari tanggal full approve ke issued date. Header kolom: `FR Approved Date`.

**Files**: `FlightReportController`, `flight-reports/flight-management.blade.php`

### [104] LG invoice flag and external update (2026-12-29)

**Issue**: LG tidak punya penanda invoice, dan aplikasi lain tidak bisa mencatat invoice tanpa mengubah tiket.

**Fix**: Kolom `invoice_number` dan `invoice_date` di `flight_request_issuances`. `has_invoice` true jika nomor terisi. API list/detail/search menampilkan ketiganya. Aplikasi lain update lewat `PUT /api/v1/flight-issuances/{id}/invoice` atau `PUT /api/v1/flight-issuances/invoice` dengan `issued_number`. Form web LG juga bisa mengisi invoice.

**Files**: migration `2026_12_29_083118`, `FlightRequestIssuance`, `FlightIssuanceApiController`, `FlightRequestIssuanceController`, `routes/api.php`

### [103] Combined FRF+LG search by NIK and booking code (2026-12-28)

**Issue**: List FRF bisa filter NIK pemohon, tetapi booking code tidak bisa dicari, dan hasil FRF/LG tidak dikembalikan sebagai satu keterangan.

**Fix**: `GET /api/v1/flight-search?nik=` / `?booking_code=` / `?q=` mengembalikan ringkasan data penting per baris `{ frf, lg: [] }`. Detail lengkap tetap di endpoint show masing-masing. NIK dicocokkan ke pemohon, follower FRF, follower LOT, dan penumpang tiket. Daftar FRF/LG juga menerima `nik` dan `booking_code`.

**Files**: `FlightSearchApiController`, `FlightRequestApiController`, `FlightIssuanceApiController`, `routes/api.php`

### [102] FRF and LG API mirrors web workflow (2026-12-28)

**Issue**: Flight Request Form and Letter of Guarantee only had web/DataTables JSON. External apps could not list, create, or issue tickets through `/api`.

**Fix**: Versioned endpoints under `/api/v1/flight-requests` and `/api/v1/flight-issuances`. Same status rules as web: draft-only delete, HR edit on draft/approved/issued, submit creates `flight_request` approval plans, LG create sets FRF to `issued`, LG delete rolls FRF back to `approved` when no LG remains. `requested_by` / `issued_by` are required because those columns are NOT NULL. Approve/reject stays on Approval Request. Detail contract: `docs/FLIGHT_API.md`.

**Files**: `app/Http/Controllers/Api/V1/FlightRequestApiController.php`, `FlightIssuanceApiController.php`, `routes/api.php`

### [101] Aging report list is slightly more compact (2026-12-23)

**Issue**: After the Approval Timeline cards were spaced out, Request Aging & SLA rows were taller than needed for scanning.

**Fix**: Reduce table cell padding and approval-card padding/margins. Header and body column widths stay locked together.

**Files**: `resources/views/recruitment/reports/aging.blade.php`

### [100] Aging Excel export keeps Hold Days 0 and wraps approval steps (2026-12-22)

**Issue**: Request Aging & SLA Excel already had Hold Days and Approval Timeline, but integer 0 was written as a blank cell, and multi-step timeline text stayed on one unwrapped line at the default column width.

**Fix**: `exportAging` writes numeric 0 as `0`, wraps the Approval Timeline column, and sets row height from the number of approval steps.

**Files**: `app/Http/Controllers/RecruitmentReportController.php`

### [099] Aging report header and row columns share one width (2026-12-22)

**Issue**: Request Aging & SLA header columns were narrower than the body. Global `datatables-scrollx.js` forces `scrollX`, which clones the header into a second table without the `#agingTable` id or `colgroup`, so page CSS never reached the visible header.

**Fix**: Apply the fixed 2760px column widths to both the scroll head and body tables, and copy the same `colgroup` onto the header clone after each draw.

**Files**: `resources/views/recruitment/reports/aging.blade.php`

### [098] Request Aging & SLA shows per-approver wait and hold-adjusted clocks (2026-12-22)

**Issue**: Aging report only showed the last approver and total days to approve, so a slow step in a 4-person chain was invisible. Days to Approve and SLA still used calendar time after a hold, and approved-then-held FPTKs did not show SLA **On Hold**.

**Fix**: Column **Approval Timeline** lists each approver, decision time, and wait from the previous step (or request time). Current pending approver shows **Menunggu**. **Hold Days** is visible. Days Open, Days to Approve, step wait, and SLA remaining exclude hold overlap via `adjustedSecondsBetween` / `adjustedDaysBetween`.

**Files**: `RecruitmentRequest::approvalAgingSteps`, `RecruitmentReportController::agingReportRow`, `resources/views/recruitment/reports/aging.blade.php`.

### [097] Create letter number preview follows the active company (2026-12-17)

**Issue**: Create Letter Number hid the next-number preview. The form called `POST /api/letter-numbers/preview-next-number`, which has no login session, so the company scope fell back to ARKA. After Adikara existed, that request 404'd for an Adikara project and the preview stayed hidden. The last number was never rendered.

**Fix**: `GET letter-numbers/preview-next` runs in the logged-in session. Choosing project and category (and changing the letter date) shows the next number and the last number for that project, category, and year inside the active company. The sequence is the same `max(sequence_number)+1` used when the letter is saved.

**Files**: `LetterNumberController::previewNext`, `LetterNumber::getEstimatedNextNumber`, `letter-numbers/create.blade.php`, `LetterNumberApiController::previewNextNumber`.

### [096] LOT destinations cross companies (2026-12-14)

**Decision**: Official travel destinations, itinerary edits, and arrival/departure checkpoints can use an active project from any company. The LOT itself stays in the traveler's company. Origin project stays the active company. A user stamps another company's LOT only when the destination matches a project assigned to them.

**Files**: `OfficialtravelController::activeProjectsForDestinationSelect`, `findOfficialtravelForCheckpoint`, `UserProject::assignedProjectsForOfficialTravel`, `DashboardController` pending arrival/departure queries.

### [095] Local /arka-hero redirected to /login (2026-12-14)

**Issue**: `http://localhost/arka-hero` 302'd to `http://localhost/login` (404). LAN root URL used scheme+host only, so the Laragon subfolder was dropped.

**Fix**: `URL::forceRootUrl` for LAN/IP hosts now appends `$request->getBaseUrl()`. Port 8080 at the host root is unchanged. Public Cloudflare still uses `APP_URL`.

**Files**: `app/Providers/AppServiceProvider.php`

### [094] List tables stretch to full card width (2026-12-10)

**Issue**: Official Travels list left an empty strip after Action on wide screens. DataTables `scrollX` sizes the table to content width, so columns stopped short of the card edge.

**Fix**: `min-width: 100%` on `.dataTables_scrollHeadInner` and the header/body `table.dataTable` elements. Narrow screens still pan horizontally because content wider than the card keeps its calculated width.

**Files**: `resources/views/layouts/partials/header.blade.php`

### [093] HCL Leave Acknowledge (2026-12-08)

**Decision**: Role `hcl-director` (satu pemegang) menambah langkah terakhir pada cuti baru user di department **Management** (`user_department`), setelah approval reguler. Bukan lagi level Manager/Director, dan bukan role `hcl-acknowledge-exempt`. Pemohon yang sedang memegang role HCL Director tidak acknowledge cuti sendiri. Cuti lama tidak diubah. `leave:auto-approve` tidak menyelesaikan langkah ini. Pembatalan cuti tetap konfirmasi HR.

**Preview**: Card Approver Selection (create/edit HR dan My Leave Create) menampilkan catatan hanya jika pemohon ada di department Management dan bukan HCL Director. Letaknya di antara daftar approval dan Approval Rules. `GET leave/requests/hcl-acknowledge-info` (`HclLeaveAcknowledge::preview`). Detail cuti menampilkan langkah itu di card Approval Status (`showHclStatus`): Pending, Acknowledged, atau Rejected, rata kanan sejajar nama seperti approval reguler.

**Files**: `HclLeaveAcknowledge`, `LeaveRequestController`, `BulkLeaveRequestController`, `ApprovalPlanController`, `ApprovalRequestController`, `UserController`, `AutoApproveLeaveRequest`, `manual-approver-selector`, migration `2026_12_08_090000_add_hcl_leave_acknowledge`. ADR `docs/adr/0014-hcl-leave-acknowledge.md`.

### [092] Leave entitlement `taken_days` drift root cause & fix (2026-12-01)

**Issue**: `leave_entitlements.taken_days` frequently drifted below approved leave totals (Ridho, Dwi Santoso, Ari Krisna Ariesta). Root causes:
1. Approval UI submits to `ApprovalPlanController@update` and `@bulkApprove`, where `updateLeaveEntitlements` was missing / commented out — so UI approvals never incremented `taken_days`.
2. `leave:auto-approve` updated status to `approved` without charging entitlements; `leave:auto-convert` changed `leave_type_id` paid→unpaid without moving `taken_days`.
3. `DashboardController@personal` and `LeaveRequestController@myEntitlements` silently recalculated and overwrote `taken_days` on GET using a buggy query (`whereIn('status', ['approved', 'auto_approved'])` excluding `closed`, and `whereBetween('start_date', ...)` ignoring `leave_period` and dropping cashout-only LSL or manual launch balances).

**Fix**:
- Added `LeaveRequest::CHARGED_STATUSES = ['approved', 'auto_approved', 'closed']`, `isChargedStatus()`, and idempotent `chargeEntitlement(?string $previousStatus = null)` (skips if already charged or `!tracksEntitlementBalance()`).
- Wired `chargeEntitlement($previousStatus)` into `ApprovalPlanController@update`, `ApprovalPlanController@bulkApprove`, `ApprovalRequestController@processDocumentStatus` (removed duplicate private helper), and `AutoApproveLeaveRequest`.
- Updated `AutoConvertLeaveRequest` to move charged `taken_days` from paid to unpaid entitlement inside `DB::transaction`.
- Removed silent GET-time `taken_days` overwrite in `DashboardController@personal` and `LeaveRequestController@myEntitlements`.
- Fixed `LeaveEntitlement::updateTakenDays()` and `getLeaveCalculationDetails()` to include `CHARGED_STATUSES`, and guarded `LeaveRequestCancellation` with `max(0, ...)`.

**Files**: `LeaveRequest`, `LeaveEntitlement`, `LeaveRequestCancellation`, `ApprovalPlanController`, `ApprovalRequestController`, `AutoApproveLeaveRequest`, `AutoConvertLeaveRequest`, `DashboardController`, `LeaveRequestController`, `tests/Unit/LeaveRequestBalanceChargeTest.php`.

### [091] Overtime request: cancel dan delete (2026-11-27)

**Need**: Permintaan lembur bisa dibatalkan setelah diajukan, dan draft tetap bisa dihapus.

**Behavior**:
- **Delete** dan **Cancel** hanya di halaman HR (`overtime-requests.delete`). Delete = draft. Cancel = pending atau approved; approval yang masih terbuka ditutup. Tidak ada di My Overtime.
- **Edit HR** untuk `draft` dan `approved` (`overtime-requests.edit`). Simpan pada status approved tidak mengubah status dan tidak membuat approval plan baru. My Overtime hanya boleh edit draft milik sendiri.

**Files**: `OvertimeRequest`, `OvertimeRequestController::performCancel`, `ApprovalPlanController::update`, migration `2026_11_27_110000_add_cancelled_columns_to_overtime_requests`.

### [090] Offer Acceptance Rate Excel: hari tampil (2026-11-24)

**Need**: Export Excel Offer Acceptance Rate tidak menampilkan tanggal dan satuan `Day(s)` pada Offering Date, Response Date, dan Response Time.

**Cause**: Laporan membaca `offering_date` / `response_date`, padahal kolom itu tidak ada. Excel juga mengartikan `d/m/Y` dan `Day(s)` tanpa kutip sebagai kode format tanggal, jadi hari dan satuannya hilang.

**Behavior**: Offering Date = Letter Date OL di Letter Administration (`letter_numbers.letter_date`, relasi `recruitment_offering`). Kalau kandidat di-reuse ke FPTK baru, surat tetap tertaut ke sesi sumber (`source_session_id`); laporan mengikuti rantai itu. Response Date = `recruitment_offerings.reviewed_at`. Response Time = selisih hari kalender, ditulis teks `N Day(s)`. Tiga kolom itu dipaksa tipe teks.

**Files**: `RecruitmentOffering::acceptanceTiming`, `OfferAcceptanceRateExport`, `RecruitmentReportController`.

### [089] Generate entitlement harian (2026-11-19)

**Need**: Periode cuti baru tidak terbuat sendiri di ulang tahun masa kerja. HR harus klik Generate Entitlements.

**Behavior**: `leave:auto-generate-entitlements` tiap hari 00:30 Asia/Makassar, `withoutOverlapping`. Memakai `LeaveEntitlementController::generateEntitlementsForEmployee` untuk setiap karyawan dengan administration aktif, tahun berjalan. Periode yang sudah ada dilewati. Satu karyawan yang gagal dicatat di log dan tidak menggagalkan yang lain.

**Files**: `AutoGenerateLeaveEntitlements`, `app/Console/Kernel.php`.

### [088] Inventories karyawan via ARAIM (2026-11-16)

**Need**: Detail karyawan Hero menampilkan inventories yang sedang dipegang; ARAIM mengikat orang lewat UUID Hero.

**Behavior**:
- CRUD inventories tetap di ARAIM. Hero tidak menyimpan salinan.
- `GET /api/employees/lookup?q=` → `{ id, fullname, active_nik }` untuk autocomplete ikatan ARAIM.
- `AraimInventoriesClient` baca `GET {ARAIM_API_URL}/hero/employees/{uuid}/inventories`. `ARAIM_API_URL` sudah include `/api`. Auth: `X-API-Key` = `ARAIM_API_KEY`; bukan Sanctum/Bearer. URL/key kosong = pane unconfigured.
- Tab **Inventories** di `employee/detail`: Yajra DataTable serverside `GET employees/{id}/inventories/data` (fetch ARAIM live → `DataTables::of(collect)`), lazy-init saat pane dibuka; child row detail + riwayat.
- Tab yang sama di **My Profile** (`profile/my-profile`): ajax `GET profile/my-profile/inventories/data` (auth `personal.profile.view-own`, hanya employee milik user) → reuse `EmployeeController::inventoriesDataResponse`.

**Windows Apache gotcha (401)**: mpm_winnt + mod_php = satu proses untuk Hero dan ARAIM. Dotenv Hero `putenv(API_KEY/DB_*)` menimpa env proses; request loopback ke ARAIM lalu membaca `API_KEY` milik Hero → 401. Perbaikan di ARAIM: `services.api.key` prefer `ARAIM_API_KEY`, plus `AppServiceProvider::reclaimOwnEnvironment()` reload `.env` sendiri. Hero juga: `App\Bootstrap\LoadEnvironmentVariables` + `HERO_API_KEY` fallback.

**Files**: `EmployeeApiController::lookup`, `config/araim.php`, `AraimInventoriesClient`, `inventories-pane.blade.php`, `ProfileController::inventoriesData`, `profile/my-profile.blade.php`; ARAIM `config/services.php`, `AppServiceProvider`.

### [087] API status karyawan by NIK (2026-11-16)

**Need**: External consumer cek status karyawan by NIK tanpa payload penuh.

**Behavior**: `POST /api/employees/status` body `{ "nik": "..." }` → `{ "status": true|false|"not found" }` (404 untuk not found).

**Files**: `EmployeeApiController::statusByNik`, `routes/api.php`, `docs/api-reference.md`.

### [086] Satu NIK, beberapa jabatan approver (2026-11-10)

**Need**: Bpk. UM Eddy Nasri Jayapati (NIK 13282, satu administrasi) menyetujui APS sebagai Project Manager dan HO sebagai HCS Manager.

**Behavior**:
- Project dan jabatan utama tetap di `administrations`. `administration_assignments` hanya acting position di project lain. NIK aktif unik lewat kolom generated `active_nik`.
- Saat approval plan menjadi approved/rejected, jabatan dan label project disimpan di `approver_position_name` / `approver_project_label`. Cetakan membaca simpanan itu; kalau kosong, dokumen di project utama memakai jabatan `administrations`, dokumen di project lain memakai acting position.
- Label project memakai kata sebelum ` - ` pada nama project, jadi `000H` tampil sebagai HO.
- Baris induk administrasi Eddy tidak dipindah, supaya cuti dan roster yang sudah menunjuk administrasi itu tetap di project semula.

**Files**: `ApproverPosting`, `AdministrationAssignment`, migration `2026_11_10_105400_add_administration_assignments_and_approver_posting`, print cuti/LOT/lembur/room consumption. UI: modal Add/Edit Administration di tab Employment (`administration-assignments` partial, `AdministrationController::syncAssignments`). Employment History menampilkan badge `Acting:` hanya jika administrasi itu punya acting position. LOT: title, business unit, dan department traveler/follower mengikuti LOT origin lewat `LotOriginPosting` bila karyawan punya acting position. Form create/edit membaca acting itu dari `data-acting` pada option; JSON di-escape sekali lewat `{{ json_encode() }}`.

### [085] Reuse kandidat Hired (magang → karyawan) + Transition Stage (2026-11-05)

**Need**: Kandidat hired/closed (magang→karyawan **atau** reguler→reguler beda site, mis. 017C closing → hire lagi di 022) tanpa input ulang; magang copy MCU+Hiring + Transition Stage untuk gap.

**Behavior**:
- `canBeReusedOnNewFptk` mengizinkan `hired` (tolak `forwarded` / blacklisted). Sumber **hired tidak di-forward** — status tetap hired.
- Copy menyalin tahap valid di target (termasuk MCU + Hiring tanpa `employee_id`); remap land di last completed bila ada gap early stages; hint Transition Stage.
- Apply/Reuse UI tersedia untuk global_status `hired`. Target FPTK harus `approved` + masih ada slot (`canReceiveApplications`).

**Files**: `RecruitmentSession`, `RecruitmentCandidate`, `RecruitmentSessionService`, candidate/session blades, `RecruitmentReuseOnFptkTest`, user-manual §5.

### [084] Reuse kandidat antar FPTK (2026-11-04)

**Need**: Setelah satu kandidat hired dan FPTK terpenuhi, sisa kandidat terhenti; HR ingin lanjutkan mereka ke FPTK baru tanpa input ulang, dengan opsi salin proses atau mulai dari awal.

**Behavior**:
- `RecruitmentRequest::closeWith` (termasuk `fulfilled` / `expired`) membatalkan semua `activeSessions` lalu update `global_status` kandidat.
- `RecruitmentSessionService::reuseOnFptk($candidate, $targetFptk, $sourceSession, copy|fresh)` membuat session baru dengan `source_session_id`; mode copy meng-clone tahap valid di target + recalc `overall_progress` via `calculateActualProgress()`; mode fresh mulai dari awal. Source non-hired di-`forward` (bukan cancel).
- UI: tombol **Reuse on FPTK** di detail kandidat; Session Information menampilkan Continued From / Continued on next FPTK.

**Files**: migration `source_session_id`, `RecruitmentSessionService`, `RecruitmentCandidateController::reuseOnFptk`, `candidates/show.blade.php`, `sessions/show-session.blade.php`, `tests/Feature/RecruitmentReuseOnFptkTest.php`.

### [083] Reuse FOA letter after cancel (2026-10-21)

**Symptom**: Letter FOA4971 returned to `reserved` after the FOA was cancelled, but a new FOA failed with "FOA No dari surat ini sudah digunakan".

**Cause**: Duplicate check and unique `letter_number_id` still counted the cancelled FOA.

**Fix**: `resolveLetterAndFormNumber` ignores `status = cancelled`. Unique moves to generated `active_letter_number_id` (NULL when cancelled). Migration `2026_10_21_100000_allow_reusing_cancelled_foa_letter`.

### [082] Mutation entered after entitlements leaves stale periods (2026-10-13)

**Issue**: Estu Sasongko (NIK 11391, 025C, DOH 29 Apr 2011) had annual rows on 29 Apr boundaries. HR entered a mutation (`mutated_at` 2022-01-01) on 13 Oct 2026, after the rows existed. The annual anchor moved to 1 Jan, but saved rows never re-anchor themselves.

**Fix (server data only)**: Shifted all non-LSL rows to 1 Jan–31 Dec 2025 and 2026 (15 + 15 rows, nothing taken, entitled 5 kept). Then ran `generateEmployeeEntitlements` for him, which created the new LSL cycle 29 Apr 2026–28 Apr 2031 with carry-over (100 days). LSL stays on the DOH; mutations only move the annual anchor.

**Lesson**: Entering or editing a mutation does not update existing entitlements. Re-check that employee's periods afterwards.

### [081] Employee delete blocked by history shows a toast, not a 500 (2026-10-08)

**Issue**: Deleting a duplicate employee (Muhammad Mastur Reza) gave a 500. The employee's administration was still the `traveler_id` of official travels (FK 1451). `destroy` also deleted document and image files before the DB deletes ran, outside any transaction, so a failed delete could leave rows pointing to removed files.

**Fix**: `EmployeeController@destroy` collects file paths first, runs all DB deletes in `DB::transaction`, and catches FK error 1451 with a `toast_error`. Files are removed only after the commit. For duplicates, keep the record that has transactions and delete the empty one. Prod data fix: kept `a786df5b…` (KTP corrected to `6471050811750001`) and removed `7ca07276…`.

**Related**: `administrations.nik` is duplicated for 20 NIKs on prod (e.g. `10244` Hanggoro/Muhammad). `AdministrationController@update` uses `unique:administrations,nik,{id}`, so editing any of those rows fails with "nik has already been taken" until the data is fixed.

**Files**: `app/Http/Controllers/EmployeeController.php`.

### [080] Approval card falls back to approval plans (2026-10-07)

**Issue**: The FPTK detail page hid the Approval Status card when `manual_approvers` was empty. Older FPTKs only have `approval_plans`, so approved ones showed no approval history. The component also dropped any approver who had since lost the `approver` role.

**Fix**: In view mode, `manual-approver-selector` lists the approvers from the plans when no manual ones are set, and it takes the user from the plan when the role lookup misses. The FPTK page shows the card whenever plans exist, and the Submitted edit form is prefilled from the plans in order. Every page that uses the component in view mode benefits.

**Files**: `components/manual-approver-selector.blade.php`, `recruitment/requests/show.blade.php`.

### [079] FPTK close reasons + reopen with history (2026-10-07)

**Change**: An approved FPTK can be closed by HR as **Promosi / Mutasi Internal** or **Void**, with required notes. In-process sessions are cancelled with the note as the reason. A manually closed FPTK can be reopened to Approved (reason required); cancelled sessions stay cancelled. Fulfilled and expired auto-closes also write a closure row and cannot be reopened. Closed FPTKs from before this change have no row and can be reopened.

**Gotchas**: Close and reopen reuse the `recruitment-requests.hold` permission and project scope. The 6-month expiry cron counts from the latest reopen, otherwise a reopened FPTK would expire again that same night. Hold overlap after that start extends the deadline via `RecruitmentRequest::autoCloseAt()` (hold days do not count toward the 6-month active window); on-hold FPTKs stay out of the approved query until unhold. The old session route `recruitment.sessions.close-request` was removed; the session page now opens the same close modal.

**Files**: `recruitment_request_closures` migration, `RecruitmentRequestClosure`, `RecruitmentRequest::closeWith/canBeReopened/reopen/autoCloseAt`, `RecruitmentRequestController::close/reopen`, `CloseExpiredRecruitmentRequests`, `requests/partials/close-modals.blade.php`, `requests/show.blade.php`, `sessions/show.blade.php`.

### [078] Rehired NIK periods follow the first DOH (2026-10-05)

**Issue**: Muhammad Fahmi Triaji (NIK 14812, earlier NIK 14414 with DOH 19 Nov 2021) had entitlements on 1 Jun boundaries from the rehire DOH. Current code already anchors to the service-start DOH, so the rows were old data.

**Fix (server data only)**: Shifted both entitlement sets to 19 Nov boundaries and relabeled 26LV-00388/00435/00477 to "19 Nov 2025 - 18 Nov 2026". Kept annual entitled 4 / taken 3: HR set 4 on purpose as the balance left at launch.

### [077] Approved paid and unpaid edits keep document and reason (2026-10-02)

**Change**: Approved paid leave can upload a supporting document. Approved unpaid leave can edit the reason. Project, employee, and leave type stay locked.

**Files**: `LeaveRequestController::update`, `leave-requests/edit.blade.php`.

### [076] Approved LSL edit keeps usage mode and day split (2026-10-02)

**Change**: An approved long service leave can still change usage mode, leave days, cash out, and the resulting total. Project, employee, leave type, reason, document, flight, and approvers stay locked. The balance check adds back the days this request already holds.

**Files**: `LeaveRequestController::update`, `leave-requests/edit.blade.php`, `partials/lsl-flexible-scripts.blade.php`.

### [075] Leave edit uses the request administration (2026-10-02)

**Change**: Edit, my-edit, and the detail header take the project from the leave's administration. An older inactive assignment is no longer the one shown. The employee list still includes that administration when it is inactive.

**Files**: `LeaveRequest::administrationForForm`, `leave-requests/edit.blade.php`, `my-edit.blade.php`, `show.blade.php`.

### [074] Leave list action column is detail only (2026-10-02)

**Change**: HR and My Requests lists show only the eye button for every status. Edit, delete, and close stay on the detail page. Rejected and cancelled now have Edit Request on the HR detail page, which is where that list button used to live.

**Files**: `LeaveRequestController::data`, `LeaveRequestController::myRequestsData`, `leave-requests/show.blade.php`.

### [073] Closed leave list rows are detail only (2026-10-02)

**Change**: The HR leave list action column for status `closed` is the eye/detail button only. Edit stays available for draft, pending, rejected, and cancelled. Approved and auto-approved were already detail-only.

**Files**: `LeaveRequestController::data`.

### [072] Close Request on any approved leave, HR detail only (2026-10-02)

**Change**: HR leave detail shows Close Request next to Edit Request for approved and auto-approved, including future end dates. My Requests does not. `canBeClosed()` follows the approved lock, no longer waiting until the day after end date.

**Files**: `LeaveRequest::canBeClosed`, `leave-requests/show.blade.php`.

### [071] Approved leave edit button is HR detail only (2026-10-02)

**Change**: HR leave detail shows Edit Request for approved and auto-approved. My Requests detail does not. The HR list action column for those statuses is the detail button only.

**Files**: `leave-requests/show.blade.php`, `LeaveRequestController::data`.

### [070] Approved leave date edit updates entitlement taken days (2026-10-02)

**Change**: Editing an approved leave date recalculates total days and moves `leave_entitlements.taken_days` by the difference. The balance check adds back the days this request already holds, so a shorter date range is allowed when remaining is 0.

**Files**: `LeaveRequest::alreadyChargedDays`, `LeaveRequest::takenDaysAfterChargeEdit`, `LeaveRequestController::update`, `leave-requests/edit.blade.php`.

### [069] Approved leave edit locks identity fields (2026-10-02)

**Change**: HR edit of `approved` / `auto_approved` leave keeps Project, Employee, and Leave Type. Only leave date, back to work, and total days stay editable. Reason, document, LSL split, flight, and approvers are ignored on save. Pending and draft edits are unchanged.

**Files**: `LeaveRequest::locksApprovedEditFields`, `LeaveRequestController::update`, `leave-requests/edit.blade.php`.

### [068] Edit leave skips balance check when the charge is unchanged (2026-10-02)

**Symptom**: Edit `26LV-00012` (10 days, remaining 0 because those days are already taken) showed `Total days (10) exceeds remaining leave balance (0 days)`.

**Fix**: Update skips that check when employee, leave type, leave period, total days, and LSL taken/cash-out match the saved request. Changing any of those still validates against remaining days. Create is unchanged.

**Files**: `LeaveRequest::keepsExistingBalanceCharge`, `LeaveRequestController::update`, `leave-requests/edit.blade.php`, `leave-requests/my-edit.blade.php`, `partials/lsl-flexible-scripts.blade.php`.

### [067] Edit leave keeps a zero-balance leave type (2026-10-02)

**Symptom**: Edit `26LV-00012` (`111e2100-40e4-4cba-9b9a-9e054a738a22`, Cuti Tahunan, entitled 12 / taken 12) dropped the leave type because `getLeaveTypesByEmployee` only returned remaining > 0.

**Fix**: HR and My Request edit pass `include_leave_type_id` for the request's type. That entitlement stays in the dropdown as `0 days remaining`. Create still hides exhausted types.

**Files**: `LeaveRequestController::getLeaveTypesByEmployee`, `leave-requests/edit.blade.php`, `leave-requests/my-edit.blade.php`.

### [066] Recruitment candidates belong to a project (2026-10-01)

**Change**: `recruitment_candidates.project_id` (nullable FK). Create/edit dropdown is `UserProject::projectsForSelect()`. Store/update reject a project outside the user's `user_project` rows. List filter and detail/print show the project.

**Access**: A candidate with `project_id` is visible only when that id is in the user's assignment. Rows that still have `project_id` null keep the old rule (global pool with no session, or a session whose FPTK/MPP is in the assignment) until someone sets a project on edit.

**Files**: migration `2026_10_01_140000_add_project_id_to_recruitment_candidates_table`, `RecruitmentCandidate`, `UserProject::scopeRecruitmentCandidatesToAssignedProjects` / `canViewRecruitmentCandidate`, `RecruitmentCandidateController`, `resources/views/recruitment/candidates`.

### [065] Recruitment session list action click lost after filter (2026-09-30) ✅ FIXED

**Symptom**: On Recruitment Sessions, after a filter the Action buttons (view / add candidate) did not respond. Tooltip sat on top of the button.

**Cause**: `$(document).tooltip({ selector: '[title]' })` tooltipped every titled element, including Select2 and row actions. Default trigger is hover+focus, container is the cell inside `scrollX`, so the tip overlapped the button and took the click. A redraw left the tip in place.

**Fix**: Project filter (`project_id`) on FPTK and MPP queries, dropdown from `UserProject::projectsForSelect()`. Tooltips only on `#example1 [data-toggle="tooltip"]`, `trigger: 'hover'`, `container: 'body'`, `pointer-events: none`, and `.tooltip` removed on `preXhr.dt`.

Same `[title]` tooltip init removed from FPTK list, MPP list, and employee-registration row actions. Layout CSS sets `.tooltip { pointer-events: none }` and `preXhr.dt` clears leftover tips on every DataTable.

**Files**: `RecruitmentSessionController`, `ManPowerPlanController` action column, `resources/views/recruitment/sessions|requests|mpp`, `layouts/partials/header.blade.php`, `layouts/partials/scripts.blade.php`.

### [064] Overlapping leave entitlements pick the wrong balance (2026-09-25) ✅ FIXED

**Symptom**: Create leave for Mario Lover Seko (NIK 13063) showed Cuti Tahunan 5 days remaining on period 23 Mar 2026 – 22 Mar 2027, then rejected `Total days (1) exceeds remaining leave balance (0 days)`.

**Cause**: Two annual windows both contained 25 Sep 2026. `findLeaveEntitlementForRequest()` and `getLeavePeriod()` used unordered `first()`, so the older row (17 Feb 2026 – 16 Feb 2027, entitled 0) won over the period shown on the form.

**Fix**: Submitted `leave_period` is resolved first. Annual/LSL dates must sit inside that window, otherwise the submit is rejected with the period name. If the label is missing, `LeaveEntitlement::pickCovering()` uses the latest `period_start`. Approval fallback (`matchingEntitlement()`) uses the same pick. Local only; the Feb row was already deleted on the server.

**Files**: `LeaveEntitlement::containsRange/pickCovering`, `LeaveRequest::matchingEntitlement`, `LeaveRequestController::findLeaveEntitlementForRequest/getLeavePeriod`.

### [063] FOA marks letter used on save (2026-09-21)

**Before**: Create/update draft called `releaseFoaLetterNumberIfOwned`, so letter stayed `reserved` until Issue — unlike FPTK/RCR submit.

**After**: `store`/`update` call `markFoaLetterNumberUsed`. Issue still re-asserts used (idempotent). Delete/cancel still release owned letters.

**Ops**: Deleted cancelled FOA `5ed2a697-d420-4648-97f2-56259428c679` (FOA-APS-4965); letter `15661` left `reserved` for reuse.

### [062] FOA No includes project code (2026-09-21)

**Change**: `form_number` is now `FOA-{project_code}-{sequence}` (e.g. `FOA-APS-4965`). Letter number stays `FOA4965`. Preview JS uses `data-project-code` from letter selector. Column widened to varchar(50). Existing rows rewritten by migration `2026_09_21_145000_backfill_vehicle_assignment_form_numbers`.

**Files**: `VehicleAssignment::formatFormNumber`, `VehicleAssignmentController::resolveLetterAndFormNumber`, `foa-form-scripts`, migrations `2026_09_21_143000_*` + `2026_09_21_145000_*`.

### [061] Select FR for LG — checkbox lost across pages (2026-09-17)

**Cause**: Server-side DataTables destroys page-1 DOM; count/submit only read visible `.fr-checkbox:checked`.

**Fix**: Persist `selectedFrIds` in JS; restore on column render + `draw` (`.prop('checked')`); filter reload keeps the set; only Reset clears it. Submit uses the set. Header select-all = current page only, merged into the set.

**File**: `resources/views/flight-issuances/select-flight-requests.blade.php`

### [060] List tables: horizontal scroll, not Responsive hide (2026-09-16)

**Need**: PWA/mobile must see every list column; DataTables `responsive: true` collapsed columns behind a child-row control.

**Fix**: Force `scrollX: true` + `responsive: false` on every DataTable init (`public/assets/dist/js/datatables-scrollx.js`, survives pages that re-include DataTables). Blade list inits updated the same way. CSS nowrap + touch pan; Chart.js `responsive` left alone.

### [059] LG ticket ↔ FRF Flight Segment link (2026-09-15)

**Problem**: Flight Management report used FRF Departure+Return dates for every LG ticket row. LG print matched FRF segments by ticket index only. Not accurate when tickets are Return-only or order ≠ FRF plan.

**Fix (Option B)**:
- Column `flight_request_issuance_details.flight_request_detail_id` (nullable FK).
- LG create/edit: required **Flight Segment** dropdown (Departure/Return from linked FRFs); autofills Detail Reservation.
- Report columns: **Flight Segment** + **Flight Date** (per ticket), not FRF pair.
- LG print/show/approval show: display linked Flight Segment.

**Ops**: `php artisan migrate` (local done; deploy needs `--force` on server).

**Files**: migration `2026_09_15_163000_*`, `FlightRequestDetail`, `FlightRequestIssuanceDetail`, `FlightRequestIssuanceController`, `FlightReportController`, flight-issuances + flight-reports views.

### [055] FOA letter number cross-project duplicate (2026-09-11) ✅ FIXED

**Symptom (1)**: Reserved FOA4964 for project 000H blocked by app validation "FOA No dari surat ini sudah digunakan" while UI showed available.

**Symptom (2)**: After scoping validation to `letter_number_id`, create still failed with MySQL `1062 Duplicate entry 'FOA4964' for key vehicle_assignments_form_number_unique`.

**Root cause**: `letter_numbers` allows the same string per project (`letter_number + year + project_id`), but `vehicle_assignments.form_number` was globally unique. App validation and DB constraint disagreed.

**Fix**:
1. Validate duplicate by `letter_number_id` (not global `form_number`).
2. Migration `2026_09_11_150000_relax_vehicle_assignments_form_number_unique`: drop unique on `form_number` (keep index), unique on `letter_number_id`.
3. Map Integrity constraint errors to a short toast via `foaPersistErrorMessage()`.

**Files**: `VehicleAssignmentController.php`, migration above, `docs/VEHICLE_ASSIGNMENT_FOA_DESIGN.md`.

**Ops**: Deploy + `php artisan migrate --force` on arka-docker so HO can save reserved FOA4964 alongside APS issued FOA4964.

### [058] Receipt AI: openrouter | local | 9router (2026-09-17)

Fuel log AI (UI + Telegram) selects provider via `RECEIPT_AI_DRIVER=openrouter|local|9router`. OpenRouter: `OPENROUTER_*` / `config/openrouter.php`. Local LLM: `LOCAL_LLM_*` / `config/receipt_ai.php` key `local`. 9router: `NINEROUTER_*` / key `9router`. Parser: `OpenRouterReceiptParser::connection()`. All three of base_url/api_key/model must be set or parse is skipped. 9router defaults to SSE; parser always sends `stream: false`.

### [056] PDO MYSQL_ATTR_SSL_CA PHP 8.5 deprecation (2026-09-11)

Local Laragon may run PHP 8.5 while Docker `stack-php82-1` is older. Do **not** gitignore `config/database.php`. Use runtime pick: `Pdo\Mysql::ATTR_SSL_CA` when class exists, else `PDO::MYSQL_ATTR_SSL_CA`.

**File**: `config/database.php` mysql `options`.

### [057] FOA list UI matches vehicle list (2026-09-11)

Form of Assignment index uses the same AdminLTE pattern as Vehicles: accordion card, collapsible Filter panel, reset button, `table-bordered table-striped`, DataTables `searching: false` + `dom: 'rtip'`.

**File**: `resources/views/vehicle-assignments/index.blade.php`

### [054] Vehicle ArkFleet LV + Bus + TS001 (2026-09-09)

Vehicle master ArkFleet dropdown includes **Light Vehicles** (`plant_group_id=3`) and **Bus** (`plant_group_id=5`), plus allowlist `extra_unit_nos` (default `TS001`). Match ignores spaces/case.

**Files**: `config/ark_fleet.php`, `ArkFleetClient.php`, vehicles form labels.

### [053] HR edit approved RCR + FRF (2026-09-09)

HR (admin permissions `room-consumption-requests.edit` / `flight-requests.edit`) can **Edit** RCR with status **approved**, and FRF with **approved** or **issued**. My Request / personal path unchanged. Save keeps status; letter/Zoom preserved on RCR; approver list view-only on post-approval FRF edit.

**Files**: `RoomConsumptionRequest`, `FlightRequest`, `RoomConsumptionRequestController`, `FlightRequestController`, RCR/FR show+form/edit blades.

### [052] Supplies Phase 1 + refactor (2026-08-31)

One **Supplies** module with **Item Category** master (prefix GAA/GAC by default), global catalog, multi-line **Stock In** (`SI-`) / **Stock Out** (`SO-`) documents, and **Supply Order** (`ORD-`) with Date + Department on header and remarks on lines. UI matches other GAMMA modules (accordion filter, card forms). Approval help for Supply Order is Indonesian.

**Routes**: `/supplies/item-categories`, `/supplies/catalog`, `/supplies/stock-ins`, `/supplies/stock-outs`, `/supplies/orders`, `/supplies/orders/my-orders`.

**Migration**: `2026_08_31_140000_create_supplies_tables.php` (rollback + rewrite). Run `migrate` + `SupplyPermissionSeeder`.

**ADRs**: `0002`, `0006` (updated), `0009` (ORD not SO), `0011` (multi-line SI/SO).

### [051] FPTK magang/harian recruitment sessions are MCU → Hiring only (2026-08-28)

FPTK `employment_type` magang (Internship) and harian (Daily Worker) skip CV Review through Offering. Session timeline, FPTK detail session table, transition targets, and reports already treated that as a two-stage flow, but FPTK **detail** still listed every stage, and `RecruitmentSessionService::createSession` / `RecruitmentCandidate::applyToFptk` always started at `cv_review`.

**Fix**: `RecruitmentRequest::usesSimplifiedRecruitmentFlow()`; create paths start at `mcu`; FPTK show table columns are MCU + Hiring & Onboarding only.

**Files**: `RecruitmentRequest.php`, `RecruitmentSessionService.php`, `RecruitmentCandidate.php`, `recruitment/requests/show.blade.php`, session show/timeline views.

### [050] LSL cash-out-only dates on lists and reports (2026-08-27)

Cash-out-only still stores placeholder `start_date`/`end_date` (often today, column is NOT NULL). Do not show those as leave taken.

**Display**: `LeaveRequest` helpers — `isLSLCashoutOnly()`, `cashoutOnlyDateLabel()`, `displayStartDate()` / `displayEndDate()` / `displayLeavePeriod()`, `displayTotalDaysLabel()`, plus `list*Html()` for DataTables. Lists, monitoring/cancellation/auto-conversion reports (web + Excel + API), entitlement calculation history, dashboard widgets, approval show, and notifications all use these.

**Files**: `LeaveRequest.php`, `LeaveRequestController::data/myRequestsData`, `LeaveReportController`, `Api/V1/LeaveReportController`, `leave-reports/*`, `LeaveEntitlement::getLeaveCalculationDetails`

### [049] LSL cash-out-only blocked by leave date validation (2026-08-27) ✅ FIXED

**Cause**: Client submit script read `$('#lsl_usage_mode')` but mode is a radio `name="lsl_usage_mode"`, so cash-out-only never skipped the date check.

**Fix**: Detect checked radio (`getLSLUsageMode()`); cash-out-only skips leave dates and only requires cash-out days.

**Files**: `leave-requests/partials/leave-form-validation-scripts.blade.php`

### [048] Leave submit glitch (backdated annual + inactive administration) (2026-08-19) ✅ FIXED

**Symptom**: Submit Cuti Tahunan for Hari Cahyadi dated yesterday looked like a UI glitch — form bounced with no message, dates flickered empty.

**Cause**: Store rejected inactive `administrations` via hidden `employee_id` (My Request has no visible field). Reload recreated the annual date picker with `minDate = today`, wiping the backdated range.

**Fix**: Fail-fast + toast/`withErrors` for missing active administration; My Request shows a blocking banner and disabled submit. Date fence no longer defaults `minDate` to today; period is applied from the leave-type option before picker init; create/my-create restore the selected range after recreate. Store/update now always `withErrors` + toast (LSL, approvers, exceptions); forms use `novalidate` plus a visible client error banner instead of silent HTML5 / `alert()`.

**Files**: `LeaveRequestController` (`rejectForm`, `leaveRequestValidationMessages`), `leave-period-date-fence-scripts`, `leave-form-validation-scripts`, leave-request create/edit/my-create/my-edit.

### [047] Paid leave store/update silent fail (2026-08-19) ✅ FIXED

**Symptom**: Submit *Karyawan sendiri kawin* (`paid` `2.01`) returned to the create form with no validation message; request was not saved.

**Cause**: `findLeaveEntitlementForRequest()` was typed `int $employeeId`. `employee_id` is a UUID, so `(int)` became `0` and/or a later string pass threw `TypeError` (not caught by `catch (\Exception)` — user hits Back to a blank form). Failures also used `with(['total_days' => ...])` instead of `withErrors()`, and the forms had no `$errors` banner / `@error('total_days')`.

**Fix**: Keep UUID as `string`; reject missing entitlement; `rejectWithTotalDaysError()` uses `withErrors` + toast; show errors on HR/My Request create+edit; catch `\Throwable` with input flashed.

**Files**: `LeaveRequestController` (`findLeaveEntitlementForRequest`, `rejectWithTotalDaysError`, store/update), `leave-requests/{create,edit,my-create,my-edit}.blade.php`.

### [046] Leave Period date fence vs accounting window (2026-08-19) ✅ COMPLETE

**Rule**: Leave Period fences **Leave Date** only for Cuti Tahunan (`annual`) and Cuti Panjang (`lsl`). Cuti Dibayar (`paid`) and Izin Tanpa Upah (`unpaid`) are not date-fenced; remaining days of the **current** period still gate the dropdown and balance check. Server snapshots `leave_requests.leave_period` at create; approval/cancel charge that snapshot (`matchingEntitlement()`), not date containment. Field hidden on create/edit; still shown on detail/print/email/approval. Edit keeps snapshot unless employee or type changes.

**Files**: `LeaveType::usesLeavePeriodAsDateFence()`, `LeaveRequest::matchingEntitlement()`, `LeaveRequestController` (`findLeaveEntitlementForRequest`, `snapshotLeavePeriod`), `ApprovalRequestController`, `LeaveRequestCancellation`, leave-request create/edit (HR + My Request) + `partials/leave-period-date-fence-scripts`. Docs: `CONTEXT.md`, `docs/adr/0001-leave-period-date-fence.md`.

### [045] Pembinaan & Surat Peringatan (SP) (2026-08-07) ✅ COMPLETE

**Flow**: HCS creates Coaching/Counseling (3 mo, independent) or SP1–SP3 (6 mo) on `employee_disciplinaries`. Active SP sets floor — **new violation auto-escalates** (same/lower SP blocked; no return to pembinaan; jump-up allowed). UI pre-selects `suggest_next`. Expired by `disciplinary:expire` (+ lazy) clears floor. Active SP3 + next violation → terminate active `administrations` (create blocked).

**Escalation matrix (create while still valid)**: no SP → all types; SP1 → SP2|SP3; SP2 → SP3; SP3 → termination only. Coaching/Counseling do not set SP floor and are not sequential with each other.

**Permissions**: `php artisan db:seed --class=DisciplinaryPermissionSeeder` — HR write; PM/DM view-only show; `user` role gets `personal.disciplinary.view-own`.

**PP criteria seed**: `php artisan db:seed --class=DisciplinaryCriteriaSeeder` — Pasal 22 ayat (5) Counseling 6.a–p (16), ayat (6) SP1 7.a–r (18), ayat (8) SP Pertama & Terakhir 10.a–k (11). `sanction_type` includes `counseling`.

**UI**: Employee Management → **Disciplinary** (combined Coaching/Counseling + SP CRUD, English UI). Master Data → **PP Criteria**. Employee pick by Name + NIK KTP. Personal → **My Disciplinary Record** (list+detail only) + My Dashboard widget. Index/my-records use custom filters only (`searching: false`, `dom: 'rtip'`) including **PP Criteria** (`criterion_id`); Export passes the same filter query string (status/type/criterion/employee/dates) into `filteredQuery` — no filters = all rows. Index has **Export / Import** (Excel); export column `Imported (doc later)` (Yes/No) reflects `imported_at` (Excel-imported rows may upload supporting document later; normal create requires document at create time). Export also includes `remaining_days` after `end_date` (blank when not active, same idea as list `-`).

**Files**: `DisciplinaryService`, `EmployeeDisciplinaryController`, `DisciplinaryCriterionController`, `EmployeeDisciplinaryExport`/`EmployeeDisciplinaryImport`, migrations `2026_08_07_0818*`, `2026_08_10_145500_add_imported_at_to_employee_disciplinaries_table`, `DisciplinaryCriteriaSeeder`.

### [044] Telegram Fuel Bot (off-network) (2026-08-05) ✅ COMPLETE

**Flow**: Whitelist in HERO (`fuel_bot_subscribers`) → driver sends SPBU photo to Telegram bot → OpenRouter AI extract → YA/TIDAK confirm → `FuelBotIngestService` creates `fuel_records` (`submitted`) → same office verify/claim path.

**Config**: `TELEGRAM_FUEL_BOT_TOKEN`, `TELEGRAM_FUEL_BOT_WEBHOOK_SECRET`, plus existing `OPENROUTER_*`. Webhook: `POST /api/v1/telegram/fuel-bot/webhook` (skips `X-API-Key`; uses Telegram secret). Set: `php artisan telegram:fuel-bot-webhook set {publicHttpsUrl}`. Seed: `FuelBotPermissionSeeder`.

**Files**: `TelegramFuelBotHandler`, `FuelBotIngestService`, `FuelBotSubscriberController`, `Api\V1\FuelBotApiController`, migration `2026_08_05_090000_create_fuel_bot_tables`.

**Activity log UI**: `/fuel-bot-logs` (permission `fuel-bot-logs.show`) lists `fuel_bot_submissions` with status filter/date/search, stats cards, and a detail page showing parsed JSON + raw inbox photo (`fuel_bot_inbox/...` on the `private` disk) + link to the created fuel record. Sidebar SYSTEMS now groups **Fuel Bot → Whitelist / Activity Log**. Status labels/colors live on `FuelBotSubmission::statusLabels()`/`statusColors()` so table, badge, and filter stay in sync.

### [043] Driver Fuel: Photo + OpenRouter → Verify → Claim (2026-08-04) ✅ COMPLETE

**Flow**: My Features Fuel Log → scan SPBU nota (`OpenRouterReceiptParser`) or manual → `submitted` → GAMMA Pending Verification → `verified` → bundle `fuel_claims` (`draft`→`ready`) → external app `GET/PUT /api/v1/fuel-claims*`. While a claim is `draft`, users with `fuel-claims.edit` can add verified/unclaimed receipts, edit receipt fields (modal), or remove receipts; totals are recalculated transactionally and removed receipts return to `verified`. Claim print (`fuel-claims.print`) renders A4 portrait sheets with receipt photos in a balanced 3×3 grid (9/page).

**Config**: `OPENROUTER_API_KEY` (+ optional `OPENROUTER_MODEL`). Empty key disables AI; manual still works. Seed: `php artisan db:seed --class=FuelWorkflowPermissionSeeder`.

**PWA**: `public/manifest.webmanifest` + `public/sw.js` (online-first). Postman: `docs/postman/fuel-claims-api.json` (live MCP sync needs valid Postman API key).

**Files**: `FuelRecordController`, `FuelClaimController`, `Api\V1\FuelClaimApiController`, `config/openrouter.php`

### [042] Leave Requests DataTables 403 (2026-08-03) ✅ FIXED

**Challenge**: Some users saw DataTables Ajax error on Leave Requests; console showed **403** on server-side JSON (`leave/requests/data`) while the HTML page still loaded.

**Cause**: `AppServiceProvider` calls `URL::forceRootUrl(APP_URL)`. Absolute `route()` URLs in DataTables AJAX can point at the other entry (`:8080` vs `:80/arka-hero/`). Different origin → session cookie not sent → Spatie `PermissionMiddleware` throws `UnauthorizedException::notLoggedIn()` (**403**).

**Fix**: Leave DataTables AJAX uses (1) URL derived from `window.location.pathname` + `/data`, (2) **POST** + CSRF so `columns[n][...]` is not in the query string (WAF/ModSecurity often returns HTTP 403 on those GET params). Routes: `match(['get','post'], …/data)`. Handler returns real HTTP 403 JSON for AJAX unauthorized.

**Files**: `leave-requests/index.blade.php`, `my-requests.blade.php`, `routes/web.php`, `app/Exceptions/Handler.php`

---

## Docker Server Inventory (192.168.32.146) — no secrets

**Host**: `saphire-one` · SSH user `skyone` · Local SSH alias **`arka-docker`** (key `~/.ssh/id_ed25519_arka_deploy`)  
**Stack**: `/home/skyone/stack` · Compose: `docker-compose.yml` · Network: `stack_appnet`  
**Bind**: `~/stack/apps` → `/var/www` in nginx + all PHP-FPM containers

| Container            | Role                   | Published ports       |
| -------------------- | ---------------------- | --------------------- |
| `stack-nginx-1`      | nginx 1.27             | `80`, `8080`, `8081`  |
| `stack-php74-1`      | PHP 7.4-FPM            | (internal 9000)       |
| `stack-php81-1`      | PHP 8.1-FPM            | (internal 9000)       |
| `stack-php82-1`      | PHP 8.2-FPM            | (internal 9000)       |
| `stack-mysql-1`      | MySQL 8.0              | `127.0.0.1:3306` only |
| `stack-phpmyadmin-1` | phpMyAdmin via `/pma/` | (via nginx)           |
| `stack-arka-fms`     | Node ARKA FMS          | `3000`                |

**Apps**

| App           | Host path                   | Container workdir                               | URL                                | DB dir name |
| ------------- | --------------------------- | ----------------------------------------------- | ---------------------------------- | ----------- |
| **arka-hero** | `apps/app82/arka-hero`      | `/var/www/app82/arka-hero` on `stack-php82-1`   | `:8080` (+ `/arka-hero/` on `:80`) | `arka_hero` |
| irr-support   | `apps/app81/irr-support`    | `/var/www/app81/irr-support` on `stack-php81-1` | `:8081`                            | `irr5`      |
| arka-fms      | `apps/app81/arka-fms`       | Node image `stack-arka-fms`                     | `:3000`                            | `arka_fms`  |
| stubs         | `apps/app{74,81,82}/public` | path prefixes `/app74/` `/app81/` `/app82/`     | `:80`                              | `appdb`     |

**Deploy HERO**: user says `deploy` → commit/push if needed → `ssh arka-docker 'cd .../arka-hero && git pull --ff-only'` → `docker exec -w /var/www/app82/arka-hero stack-php82-1 php artisan …`  
**Rule**: `.cursor/rules/deploy.mdc` · Never copy compose/DB/JWT passwords into this file.

---

## Memory Maintenance Guidelines

### Structure Standards

- Entry Format: ### [ID] [Title (YYYY-MM-DD)] ✅ STATUS
- Required Fields: Date, Challenge/Decision, Solution, Key Learning
- Length Limit: 3-6 lines per entry (excluding sub-bullets)
- Status Indicators: ✅ COMPLETE, ⚠️ PARTIAL, ❌ BLOCKED

### Content Guidelines

- Focus: Architecture decisions, critical bugs, security fixes, major technical challenges
- Exclude: Routine features, minor bug fixes, documentation updates
- Learning: Each entry must include actionable learning or decision rationale
- Redundancy: Remove duplicate information, consolidate similar issues

### File Management

- Archive Trigger: When file exceeds 500 lines or 6 months old
- Archive Format: `memory-YYYY-MM.md` (e.g., `memory-2025-01.md`)
- New File: Start fresh with current date and carry forward only active decisions

---

## Project Memory Entries - ARKA HERO HRMS

### [037] Director leave: one peer Director (2026-10-26) ✅ COMPLETE

**Rule**: A leave applicant at level Director needs at least one approver. More than one is allowed. Every approver must be another Director. If the approver login has no `users.employee_id`, the level is taken from the employee with the same full name (M. Reza on leave `e8c17e08-8c11-4d35-afd7-cd41900c3b66`). The applicant cannot approve their own leave.

**Files**: `App\Support\LeaveDirectorApproval`, `LeaveRequestController::directorLeaveApproverError`, `ApprovalPlanController::getPeerDirectorApprover`, `ApprovalStageController::preview`, `manual-approver-selector` leave rules.

---

### [036] Form of Assignment (FOA) requestor → driver (2026-08-11) ✅ COMPLETE

**Challenge**: Digitalize Form of Assignment (ARKA/HCS/IV/04.02) using existing `vehicles` master: requestor prepares trip assignment, prints for driver; driver logs jam/KM, adds destinations (project or external), returns and closes at origin.

**Solution**: Tables `vehicle_assignments` / `vehicle_assignment_stops` / `vehicle_assignment_passengers`. Status `draft→issued→in_progress→closed`. Destinations mirror LOT (`destination` + `is_manual`). Driver portal under My Features (`my-trips`). On close, bump `vehicles.odometer` if return arrive KM is greater. FOA No = letter number (`FOA0001`); draft keeps letter reserved, Issue marks used. **Assignment Information** card shared via `partials/assignment-info-card` on admin show + driver my-show. Issued/in-progress **Edit Destinations** (locked jam/KM legs) shared via `partials/issued-destinations-adjust-form` on admin show + driver my-show right column (`PATCH …/destinations`). **Close at Origin** shared via `partials/close-at-origin-form` (admin `POST …/close` + `vehicle-assignments.edit`; driver `close-own`). **My Trips list** UI matches personal DataTables pages (breadcrumb, accordion Filter, `table-striped` + `dom: 'rtip'`), same pattern as overtime/leave my-requests. **Nav**: "My Form of Assignment" gated only with `@can('personal.vehicle-assignments.view-own')` (not `update-trip` alone); list/show middleware already `view-own`; update-trip/close-own stay on action routes. Admin FOA uses `vehicle-assignments.show`.

**Key Learning**: Reuse Official Travel stop UI pattern (Select2 project vs manual checkbox) rather than inventing a third destination model. Keep `vehicles.pic` / `assigned_to` untouched — FOA is trip log, not long-term assignment. Mirror RCR letter flow (`smart-letter-number-selector` + reserved until Issue).

**Files**: `VehicleAssignmentController`, models `VehicleAssignment*`, `VehicleAssignmentPermissionSeeder`, `FoaLetterCategorySeeder`, `docs/VEHICLE_ASSIGNMENT_FOA_DESIGN.md`, sidebar GAMMA + My Features

---

### [035] Vehicle Administration (GAMMA) without maintenance (2026-08-03) ✅ COMPLETE

**Challenge**: Need Light Vehicle monitoring (NoPol, Kode, PIC, STNK/PKB/KIR expiry, lokasi, keterangan) under GAMMA, with Kode from ArkFleet.

**Solution**: Local CRUD `vehicles` + `vehicle_documents` + `fuel_records`; Kode via `ArkFleetClient` `GET /api/equipments` filtered `plant_group_id=3` (`unit_no`→kode, `nomor_polisi`→plate). Nav under GAMMA. No maintenance module.

**Key Learning**: ArkFleet sample uses plant_group **"Light Vehicles"** (plural); map `unit_no` not a separate "kode" field. Seeder: `VehiclePermissionSeeder` (manual). Config: `config/ark_fleet.php`.

**Documents (2026-08-03)**: Single table `vehicle_documents` includes file columns (`file_path`, `file_name`, `file_size`, `file_uploaded_at`). No `vehicle_document_revisions` table. Edit modal updates metadata + optional file replace (deletes previous private-disk file). Download: `vehicles/{vehicle}/documents/{document}/download`. Status badges: active=success, expired=danger, pending_renewal=warning, archived=secondary. Actions: Edit + dropdown (Download/Delete).

**API validity (2026-08-03)**: External read API under `/api/v1/` with standard `X-API-Key` / Bearer (`ValidateApiKey`). Controller: `Api\V1\VehicleApiController`. Endpoints: `GET /api/v1/vehicles` (paginated + STNK/PKB/KIR summary), `GET /api/v1/vehicles/{id}`, `GET /api/v1/vehicle-documents/expiring?days=30`. Envelope: `{ success, data, meta }`.

**List filters / Excel (2026-08-03)**: Index filters = Search (plate/code/PIC/remarks), Status, Location, Validity (expired / expiring / valid / missing) + days. Export/import via Maatwebsite (`VehicleExport` / `VehicleImport`); upsert by `kode` then `license_plate`; syncs STNK/PKB/KIR expiry. Permissions: export/template=`vehicles.show`, import=`vehicles.create|edit`.

**Files**: `VehicleController`, `VehicleDocumentController`, `FuelRecordController`, `ArkFleetClient`, migrations `2026_08_03_090*`, sidebar GAMMA Kendaraan

---

### [034] SPM letter number category-specific fields (2026-07-31) ✅ COMPLETE

**Challenge**: Create/edit letter number for category SPM (Surat Perjanjian Magang) needed internship period, placement department, and educational institution — no SPM dynamic fields existed.

**Solution**: Follow PKWT/PAR pattern — `#spm-template` + `case 'SPM'` validation; reuse `start_date`/`end_date` for periode; new `department_id` FK + `educational_institution`; whitelist in `ManagesLetterNumberForm`; show/export/import updated.

**Key Learning**: Category-specific letter fields are driven by `category_code` string switches + JS templates into `#dynamic-fields`; new columns must be listed in `letterNumberFormAttributeNames()` or payload drops them.

**Files**: migration `add_spm_fields_to_letter_numbers_table`, `LetterNumberController`, create/edit/show blades, `LetterAdministrationExport`/`Import`

---

### [032] Docker deploy access + stack inventory (2026-07-29) ✅ COMPLETE

**Challenge**: Manual deploy (push → SSH password → git pull → docker exec artisan); multi-app stack needs documented layout for future deploys without storing credentials.

**Solution**: Passwordless SSH alias `arka-docker`; Cursor rule `.cursor/rules/deploy.mdc`; inventory section above (paths/ports/containers only). Password used once for key install — not stored in repo.

**Key Learning**: Host `~/stack/apps` mounts to `/var/www`; HERO artisan workdir is `/var/www/app82/arka-hero` in `stack-php82-1`. Never paste server secrets into MEMORY/rules.

**Files**: `.cursor/rules/deploy.mdc`, `MEMORY.md` inventory, `docs/architecture.md` Deployment

---

### [033] Leave detail blocked updateApprovers when plans empty (2026-07-29) ✅ COMPLETE

**Challenge**: `26LV-00324` pending with Herry/Rachman shown, but no Update Approvers form. Approver badges absent → `approval_plans` empty; `canChangeApprovers` required pending plans.

**Solution**: `hasPendingApprovers` also true when status pending and zero plans; `updateApprovers` syncs even if `manual_approvers` unchanged when plans missing.

**Key Learning**: View-mode without Pending/Approved badges = no plan rows. Gate must allow recreating plans, not only editing existing pending steps.

**Files**: `LeaveRequest::hasPendingApprovers`, `LeaveRequestController::updateApprovers`

---

### [032] Edit leave: entitlementData null + Invalid date (2026-07-29) ✅ COMPLETE

**Challenge**: Edit leave JS crashed on `window.entitlementData.remaining_days` when value was `null`; Leave Date showed "Invalid date".

**Solution**: Null-safe check in `lsl-flexible-scripts`; edit picker now uses `.remove()` (not invalid `daterangepicker('destroy')`), strict `YYYY-MM-DD` parse, restore display after recreate, expand min/max to include existing dates.

**Key Learning**: `typeof null === 'object'`; daterangepicker has no `'destroy'` API—use `.data('daterangepicker').remove()`.

**Files**: `lsl-flexible-scripts.blade.php`, `leave-requests/edit.blade.php`, `my-edit.blade.php`

---

### [032] Outlook/Thunderbird-safe email + browser preview (2026-07-30) ✅ COMPLETE

**Challenge**: Approval email layout and CTA needed reliable rendering in Outlook desktop and Thunderbird, plus a way to inspect real document emails without delivery.

**Solution**: Email Blade now uses presentation tables, inline styles, Outlook 96-DPI settings, and a VML CTA fallback. Administrator Debug Email Notify can render the exact template in a new browser tab through `debug.email-notifications.preview`; preview never invokes the mail transport. Recipient display names for the greeting, mail `To` header, debug send, and preview come strictly from `users.name` (email fallback only when no matching user exists). Approver/reminder CTAs open `/approval/requests`; approved/rejected CTAs open the document show URL (both rebased via `DOCUMENT_NOTIFICATIONS_BASE_URL`). Production mails implement `ShouldQueue` with `QUEUE_CONNECTION=database` (no Redis); host crontab runs `schedule:run` + short `queue:work --stop-when-empty` inside `stack-php82-1`. Audit: `email_queued` on enqueue, `email_sent`/`email_failed` via Notification listeners. Idempotency table `document_notification_sends`. Daily overdue reminder (`documents:remind-pending-approvals`, default 3 days). Optional CC from config on approved/rejected. HTML+text multipart. Brand logo is `public/images/logo_2.jpg`: SMTP embeds it as `cid:arka-logo` (avoids broken remote LAN image loads and reduces Thunderbird junk signals); browser preview still uses the absolute `DOCUMENT_NOTIFICATIONS_BASE_URL` URL. Hidden preheader removed; `List-Unsubscribe` + `Auto-Submitted` headers added. Debug litmus + Activity Log delivery metrics. Activity statistics distinguish live `Pending Queue` (current `jobs` rows) from 7-day audit events (`Queued Events`, `Delivered`, `Failed`, `Skipped`). Production send toggle: `DOCUMENT_NOTIFICATIONS_ENABLED`.

**Key Learning**: Keep browser preview and delivered email on one `mailViewData()` source so debug output cannot drift from production markup. Env boolean must use `filter_var(..., FILTER_VALIDATE_BOOLEAN)` so `false` actually disables. Document-type email partials should mirror approval-request fields, not a generic Date/Purpose stub. Shared `ui_tokens.php` keeps compact/cozy density consistent; do not rely on Blade `@include` to set style variables for the parent. On Docker php-FPM without Redis, database queues + minute crontab workers are enough; log `email_queued` separately from `email_sent`.

## **Files**: `DocumentApprovalNotification`, `DocumentNotificationService`, `DocumentNotificationSend`, `RemindPendingApprovalsCommand`, `LogDocumentNotificationSent`/`Failed`, `DebugEmailNotificationController`, `ActivityLogController`, `config/document_notifications.php`, `emails/documents/approval.blade.php`, `emails/documents/approval-text.blade.php`, `public/images/logo_2.jpg`, migrations `jobs` + `document_notification_sends`, `docs/docker-reference.md`

### [031] Leave update wiped approval_plans without recreate (2026-07-29) ✅ COMPLETE

**Challenge**: Editing leave `b58a14ce-…` to add approver saved `manual_approvers` but approvals vanished from inbox.

**Solution**: Leave now mirrors FPTK: `canChangeApprovers` / `getLockedApproverIds`, show-page `updateApprovers` (pending steps only), edit forms lock decided approvers, `syncPendingLeaveApprovers` keeps approved/rejected rows. Restored plans for that request.

**Key Learning**: Never full-recreate approval_plans on edit when any step is decided—only replace `status=0` rows (FPTK/LOT pattern).

**Files**: `LeaveRequest`, `LeaveRequestController::updateApprovers`, `leave.requests.update-approvers`, show/edit blades

---

### [030] Document email notifications + Spatie activity audit (2026-07-29) ✅ COMPLETE

**Challenge**: No email on document approval across 7 types; need reusable mail + audit trail with UI.

**Solution**: `NotifiableDocument` contract on all approval docs; `DocumentNotificationService` hooked from `create_manual_approval_plan` + `ApprovalRequestController`/`ApprovalPlanController` decisions; Spatie `activity_log` (`document_approval` / `document_email`); SYSTEMS → Activity Logs UI (`activity-logs.show`). `subject_id`/`causer_id` altered to string for UUID documents.

**Key Learning**: Centralize notify/audit in approval hub only—never per-module Mail::. UUID morphs need string IDs on `activity_log`. Email/audit failures must never break approve/reject.

**Files**: `DocumentNotificationService`, `DocumentAuditLogger`, `DocumentApprovalNotification`, `ActivityLogController`, `config/document_notifications.php`

---

### [029] FPTK & MPP HOLD for Time-to-Hire pause (2026-07-28) ✅ COMPLETE

**Challenge**: Management can slow recruitment; calendar Time to Hire inflated during intentional freeze. Need HR-only HOLD that freezes ops and excludes hold intervals from metrics.

**Solution**: Status `on_hold` + history tables (`recruitment_request_holds`, `man_power_plan_holds`). FPTK holdable when `submitted`/`approved`; MPP when `active`. Permissions `recruitment-requests.hold` / `mpp.hold` created manually (no seeder). Freeze: apply/advance/approve/close blocked. Reports/dashboard subtract hold overlap via `adjustedDaysBetween()`.

**Key Learning**: Persist hold intervals (not just flags) so overlapping SLA/TTH windows can subtract accurately across multiple hold/unhold cycles. Restore `status_before_hold` on Unhold.

**Files**: `RecruitmentRequest`, `ManPowerPlan`, `RecruitmentReportController`, `DashboardController@recruitment`, hold migrations 2026_07_28_140000\*

---

### [001] Leave Entitlement System Dual-Group Architecture (2025-09-XX) ✅ COMPLETE

**Challenge**: Two distinct project types (standard office vs shift-based operational) require different leave management approaches within same system.

**Solution**: Implemented hybrid leave entitlement system with project classification (`projects.leave_type` field). Group 1 (standard): DOH-based calculations only. Group 2 (periodic): Roster-based periodic leave + DOH-based standard types. Special LSL rule for Group 2: requires 10 days periodic leave taken before eligibility.

**Key Learning**: Database-driven configuration (enum field in projects table) is superior to hardcoded project lists. Enables business users to classify new projects without code changes. Document complex business rules in dedicated technical flow document (`docs/LEAVE_ENTITLEMENT_TECHNICAL_FLOW.md`).

**Files**: `LeaveEntitlementController`, `projects` table migration, `docs/LEAVE_ENTITLEMENT_TECHNICAL_FLOW.md`

---

### [002] Days to Approve Calculation Bug in Official Travel Export (2025-12-XX) ✅ COMPLETE

**Challenge**: Excel export for official travel showed incorrect "Days to Approve" calculation. Anonymous export class couldn't access controller helper methods. Date parsing errors caused null values.

**Solution**: Added `calculateDaysToApproveHelper()` method within anonymous export class. Implemented proper error handling with try-catch blocks for date validation. Used `Carbon::diffInDays()` for accurate calculation between `requested_at` and `approved_at` dates. Updated anonymous class constructor to accept controller instance.

**Key Learning**: Anonymous classes in Laravel Excel exports are isolated scope. Helper methods must be duplicated or passed via constructor. Always add date validation and error handling for null date scenarios. Test export functionality with edge cases (null dates, same-day approvals).

**Files**: `OfficialtravelController::exportExcel()`, Excel export anonymous class

---

### [003] Recruitment Session Stage Validation System (2025-11-XX) ✅ COMPLETE

**Challenge**: Users could edit subsequent recruitment stages even after a stage failed, causing data integrity issues. No visual indicators for stage status.

**Solution**: Implemented comprehensive stage validation in `show-session.blade.php`. PHP logic detects failed stages and locks all subsequent stages. Conditional modal triggers prevent editing locked stages. Added visual lock indicators with tooltips. JavaScript validation with SweetAlert messages for better UX. Yellow clock icons for waiting/in-progress states (AdminLTE classes).

**Key Learning**: Multi-stage workflows require explicit validation at UI level to prevent out-of-sequence data entry. Combine server-side validation (controller) with client-side UX (disabled buttons, visual indicators). Use AdminLTE badge system consistently: success (green), danger (red), warning (yellow), secondary (gray). Always provide user feedback (tooltips, SweetAlert) explaining why actions are disabled.

**Files**: `recruitment/sessions/show-session.blade.php`, `RecruitmentSessionController`

---

### [018] Approval Plan Decision Timestamp Overwrite (2026-07-24) ✅ COMPLETE

**Challenge**: FPTK (and other docs) with multiple approvers showed the same datetime on every approval step. Early approvers (e.g. early July) appeared as the final close date (e.g. 24 July).

**Solution**: Root cause was `closeAllApprovalPlans()` / `closeOpenApprovalPlans()` mass-updating `is_open`, which Eloquent also refreshed `updated_at` on every open plan — including already-approved ones. UI used `updated_at` as the decision time. Fix: add `approval_plans.acted_at` (set on status → approved/rejected via model boot), close `is_open` via query builder without touching timestamps, display via `ApprovalPlan::decisionAt()`.

**Key Learning**: Never use `updated_at` as a business event timestamp when other lifecycle updates (close, is_read) touch the same row. Store a dedicated `acted_at`. Historical rows already overwritten cannot be recovered without audit logs; backfill from `updated_at` is best-effort only.

**Files**: `ApprovalPlan`, migration `2026_07_24_170000_add_acted_at_to_approval_plans_table`, `ApprovalRequestController`, `ApprovalPlanController`, approval UI blades, `RecruitmentReportController`

---

### [017] Room & Consumption Request (RCR) Module (2026-07-20) ✅ COMPLETE

**Challenge**: Need meeting room booking + consumption form matching paper RCR, with letter numbers, manual approval, and future Zoom/IT WO — without waiting on Office Supplies or custom dual-status approval from GA analysis.

**Solution**: Implemented `meeting_rooms` + `room_consumption_requests` + `room_consumption_items`. Manual approval via `room_consumption_request` document type; Reg. No format mirrors FPTK (`0001/HCS-000H/RCR/I/2026`); letter category RCR created manually; Zoom stub columns + IT WO CI3 contract in design doc for Phase 2.

**Phase 2 (2026-07-20)**: CI3 API on `arka-rest-server` — `POST/GET /api/v1/zoom-meeting-requests` creates `wo` with `id_kategori=8` / `id_subkat=35`, all HERO fields packed into `wo.issue` (no ALTER). Idempotency via `id={uuid}` marker in issue. GET parses Meeting ID from `activity`/`komentar`. HERO: `ItWoZoomClient`, auto-dispatch on RCR approval, callback `POST /api/v1/integrations/it-wo/zoom-callback`. Base URL: `http://192.168.32.37/arka-rest-server`.

**Zoom availability on RCR form (2026-07-24)**: When **Need Zoom Meeting ID** is checked, form shows **Zoom Meeting ID Availability** (accounts 131/132/134) via `GET /api/v1/zoom-meeting-availability` (same logic as IT WO `Zoom_m` + `zoom_parser_helper`). HERO proxy: `room-consumption-requests/zoom-availability`.

**Zoom time-range parsing (2026-07-27)**: `zoom_parse_sessions_from_chunk` treats ranges (`08.30-12.00`, `s/d`/`sampai`/`hingga`/`to`, `jam 9 - jam 14`) as **one** session `HH:MM-HH:MM`; WIB/WITA dual = one session (prefer WITA); `Sesi N : HH:MM` stays multi-session. Synced helper: IT WO, `arka-rest-server`, HERO `app/Support/Zoom/zoom_parser_helper.php`.

**Zoom WIB/WITA paren + 1h (2026-07-27)**: Dual TZ also covers `14.30 WITA (13.30 WIB)`, `13.30 WIB (14.30 WITA)`, slash/dash pairs; processed **before** ranges. Heuristic: if both WIB and WITA appear and two nearby clocks differ by **60 minutes**, treat as one timezone dual (prefer WITA / later clock). Helpers: `zoom_extract_wib_wita_duals`, `zoom_pick_wita_from_pair`.

**RCR My Request REQ (2026-07-27)**: My Room & Consumption mirrors My Official Travel: temporary `REQxxxxx` (`submitted_by_user`), no letter on employee form; HR confirms via admin edit (letter RCR + approvers → formal Reg. No preview live on form). Column `submitted_by_user` on `room_consumption_requests`; filter status `pending_hr` on admin list. User manual `docs/user-manual/19-room-consumption-management.md` §3.4 / §5.2–5.3 updated (2026-07-28).

**RCR start_date / end_date (2026-07-29)**: Replaced single `meeting_date` with `start_date` + `end_date` (migration backfills both from old date). Conflict check uses datetime range overlap. Reg. No roman month from `start_date`. IT WO payload keeps `meeting_date` (= start) and adds `end_date`.

**RCR calendar range visibility (2026-07-30)**: Multi-day dashboard events include a compact date-range prefix in the event title, a full Indonesian period in the hover tooltip, and a striped/thicker event bar (`rcr-multi-day-event`) spanning `start_date` through `end_date`.

**RCR letter draft reserved (2026-07-29)**: Draft RCR keeps letter number **reserved** (not `used`); `used` only on submit. Edit form selector passes `include_id` so current letter populates. Saving draft releases letter if previously marked used by this RCR.

**IT WO live test (2026-07-20)**: GET by id works (e.g. 8183). POST create works when `requester_nik` exists in `it_wo.karyawan` and `project_code` exists in `it_wo.project`. Admin NIK `17806` not in IT WO master → API 400. Detail button **Request Zoom via IT WO** posts real JSON via `Http::asJson()`. Sample RCR `a24d3339-…` linked to WO `0008189/WO/ITY/VII/2026` (created with Eko NIK 10917 for smoke test).

**Auto-provision karyawan (2026-07-22)**: ~91% HERO NIKs missing from `it_wo.karyawan`. Rest-server `resolveKaryawan()`: NIK → email (rehire: update nik/nama) → INSERT new with HERO position/department (`resolveJabatanId` creates `departemen`/`jabatan` if missing; fallback `ARKA HERO User`/`ARKA HERO`). Same for acknowledge (first RCR approver). HERO payload adds position/department + acknowledge name/email. **Names use `employees.fullname`** (fallback `users.name`). Acknowledge also resolves by email when HERO NIK missing. Rehire nama update only when NIK actually changes.

**Key Files**: `docs/ROOM_CONSUMPTION_REQUEST_DESIGN.md`, `app/Services/ItWoZoomClient.php`, `arka-rest-server/.../Zoom_meeting_requests.php`

**Key Learning**: Prefer form-aligned fixed consumption enums over premature stock coupling. Reuse FPTK number formatting and overtime/LOT manual approval wiring rather than inventing GA-specific approval statuses. For cross-system identity, match by email for rehire NIK changes and auto-provision org masters by name rather than hard-blocking WO create.

**Files**: `docs/ROOM_CONSUMPTION_REQUEST_DESIGN.md`, `MeetingRoom*`, `RoomConsumptionRequest*`, `RoomConsumptionPermissionSeeder`, `ApprovalPlanController`, `ApprovalRequestController`

---

### [004] Recruitment System Multi-Stage Refactoring (2025-08-XX) ✅ COMPLETE

**Challenge**: Original single-table approach for recruitment assessments (`recruitment_assessments`, `recruitment_offers`) became unwieldy as requirements grew. Different stages had vastly different data structures. Queries were slow, validation was complex.

**Solution**: Refactored to separate table per stage architecture: 7 stage-specific tables (`recruitment_cv_reviews`, `recruitment_psikotes`, `recruitment_tes_teori`, `recruitment_interviews`, `recruitment_offerings`, `recruitment_mcu`, `recruitment_hiring`). Each table optimized for its specific data requirements. `recruitment_sessions` table tracks current stage and overall status. Dedicated controller methods per stage.

**Key Learning**: Don't force different data structures into single table. Separate tables enable better indexing, clearer validation, easier reporting. Multi-stage workflows benefit from explicit stage transition methods. Migration 2025_08_07_150012 provides clean break from old structure. Document stage flow in comments and diagrams.

**Files**: All `recruitment_*` tables, `RecruitmentSessionController`, `RecruitmentSession` model with relationships

---

### [005] Letter Numbering System Integration (2025-06-XX) ✅ COMPLETE

**Challenge**: Multiple document types needed sequential letter numbers. Manual assignment was error-prone, caused duplicates, no audit trail.

**Solution**: Built centralized letter numbering system with lifecycle tracking (available → reserved → used → cancelled). API integration layer (`LetterNumberApiController`) for documents to auto-request numbers on approval. Format: `{sequential}/{category_code}/{subject_code}/{project_code}/{month_roman}/{year}`. Integration points in `OfficialtravelController` and `RecruitmentRequestController`.

**Key Learning**: Centralized number generation systems require thread-safe sequential generation and clear lifecycle management. API-first approach enables future document types to integrate easily. Letter number should be reserved on approval initiation, marked as used only when document is finalized. Provide manual mark-as-used functionality for non-integrated documents.

**Files**: `LetterNumberController`, `LetterNumberApiController`, `letter_numbers` table, API integration in document controllers

---

### [006] Roster System Cycle-Based Restructure (2025-12-XX) ✅ COMPLETE

**Challenge**: Original roster system was too rigid, couldn't handle varying work patterns per level (PM/SPT: 6/2, SPV: 8/2, FM: 9/2, NS: 10/2). Single roster template didn't support employee-specific cycles.

**Solution**: Restructured to roster with multiple cycles per employee. `rosters` table holds employee assignment. `roster_details` table stores individual cycles with start dates and patterns. `roster_daily_status` table tracks daily work/off status. Removed rigid template system. `levels` table includes default roster pattern configuration.

**Key Learning**: Flexible roster systems need cycle-based architecture rather than fixed templates. Employee-level roster assignment with multiple cycles supports real-world complexity. Daily status tracking table enables historical queries and reporting. Level-based default patterns reduce data entry but allow per-employee customization.

**Files**: `RosterController`, `rosters` table, `roster_details` table, `roster_daily_status` table, `levels.roster_pattern`

---

### [007] Leave Request Cancellation Workflow (2025-10-XX) ✅ COMPLETE

**Challenge**: Approved leave requests sometimes need to be cancelled due to operational changes. Direct deletion would lose audit trail. No approval workflow for cancellations.

**Solution**: Implemented `leave_request_cancellations` table for cancellation requests. Workflow: employee submits cancellation request → approver reviews → approve/reject. Original leave request remains in database with status updated to 'cancelled' only after approval. Audit trail maintained for both request and cancellation.

**Key Learning**: Critical transactions (approved leaves) should never be directly deletable. Implement separate cancellation workflow with approval. Maintain complete audit trail of original request, cancellation request, and approval decision. Status field on original record should reflect cancellation only after approval.

**Files**: `LeaveRequestController` cancellation methods, `leave_request_cancellations` table, `leave_requests.status` enum

---

### [008] Bulk Periodic Leave Request System (2025-11-XX) ✅ COMPLETE

**Challenge**: Group 2 projects require periodic leave requests for multiple employees simultaneously. Creating individual requests was time-consuming.

**Solution**: Implemented bulk leave request creation with `batch_id` tracking. System identifies employees due for periodic leave based on roster cycle end dates. Single form creates multiple leave requests with same parameters. Bulk approval preview before submission. All requests in batch share same `batch_id` for easy tracking.

**Key Learning**: Bulk operations require batch tracking for auditability and batch cancellation. Preview functionality critical for user confidence before creating many records. Filter employees by eligibility criteria before showing in bulk form (e.g., due for periodic leave). Provide batch summary after creation (X created successfully, Y failed with reasons).

**Files**: `BulkLeaveRequestController`, `leave_requests.batch_id`, batch cancel methods

---

### [009] Employee Self-Service Registration System (2025-06-XX) ✅ COMPLETE

**Challenge**: HR spends significant time manually entering new employee data. Employees have accurate personal information but no system access during onboarding.

**Solution**: Built token-based invitation system. HR generates invitation tokens for new employees via email. Employees access registration form using token link. Self-service form collects personal data, family members, education, documents. HR reviews and approves/rejects submissions. Upon approval, employee record created and user account activated.

**Key Learning**: Token-based invitations provide security without requiring pre-existing accounts. Token expiration (configurable, e.g., 7 days) adds urgency. Rate limiting on public registration routes prevents abuse. Separate `employee_registrations` table preserves original submission even if rejected. Document upload in registration phase reduces HR workload.

**Files**: `EmployeeRegistrationController`, `EmployeeRegistrationAdminController`, `employee_registration_tokens` table, `employee_registrations` table, `registration_documents` table

---

### [010] Employee Bond Tracking and Violation Management (2025-09-XX) ✅ COMPLETE

**Challenge**: Company invests in employee training and scholarships but lacks system to track bond agreements and violations. Manual spreadsheet tracking is error-prone.

**Solution**: Implemented `employee_bonds` table with bond terms (amount, start date, end date, requirements). Expiry monitoring functionality alerts HR of upcoming bond completions. `bond_violations` table tracks violations with penalty calculations. Document attachment for bond agreements. Mark-as-completed workflow when bond fulfilled.

**Key Learning**: Bond tracking requires clear end dates and completion criteria. Penalty calculation should be pro-rated based on time remaining. Notification system (not yet implemented) would greatly improve compliance monitoring. Link bonds to termination workflow to check for violations before processing termination.

**Update (2026-02)**: Kebijakan perusahaan berubah — penalty tidak lagi dihitung proporsional (prorate), melainkan **jumlah tetap** sebesar total biaya pelatihan (investment value) sampai berakhirnya ikatan dinas. Perubahan hanya di logika `EmployeeBond::calculateProratePenalty()`; struktur tabel dan response API/UI tidak diubah. Data violation lama tetap mengikuti nilai yang sudah tersimpan.

**Files**: `EmployeeBondController`, `BondViolationController`, `employee_bonds` table, `bond_violations` table

---

### [011] Man Power Plan (MPP) Module (2025-11-XX) ✅ COMPLETE

**Challenge**: Recruitment requests (FPTK) created ad-hoc without connection to annual workforce planning. No visibility into planned vs actual hiring.

**Solution**: Implemented MPP system for annual workforce planning. `man_power_plans` table holds plan header (year, project, status). `man_power_plan_details` table stores position requirements with quantities and agreement types. FPTK can reference MPP plan to show planned hiring. Recruitment sessions can link to MPP for tracking progress against plan.

**Key Learning**: Strategic workforce planning requires separation from tactical recruitment. MPP provides annual planning while FPTK handles immediate needs. Link but don't enforce relationship (some FPTKs are unplanned, which is okay). Track MPP fulfillment percentage to measure hiring against plan.

**Files**: `ManPowerPlanController`, `man_power_plans` table, `man_power_plan_details` table, `recruitment_sessions.mpp_detail_id`

---

### [012] 3-Level FPTK Approval Workflow (2025-08-XX) ✅ COMPLETE

**Challenge**: Original recruitment request approval was single-level, insufficient for organizational hierarchy. Need acknowledgment (HR checks completeness), PM approval (hiring manager), Director approval (final decision).

**Solution**: Implemented sequential 3-level approval workflow. Stage 1: HR acknowledges request completeness. Stage 2: PM approves workforce need and budget. Stage 3: Director gives final approval. Each stage has dedicated approval form and action methods. `approval_plans` table tracks progress through stages. Letter number assigned only after director approval.

**Key Learning**: Multi-level approval requires explicit stage tracking and sequential enforcement (can't skip stages). Each approval level should collect different information (HR: checklist, PM: justification, Director: budget approval). Separate controller methods per approval level improves clarity. Blade templates should show approval history and current stage clearly.

**Files**: `RecruitmentRequestController` approval methods, `approval_plans` table, approval stage views

---

### [013] Toast Helper Notification Standardization (2025-XX-XX) ✅ COMPLETE

**Challenge**: Inconsistent notification implementation across controllers. Some used toastr directly, some used SweetAlert, some had no notifications. Different styling and behavior.

**Solution**: Created global helper functions: `toast_success()`, `toast_error()`, `toast_warning()`, `toast_info()` in `app/Helpers/Common.php`. All controller methods return using toast helpers with English messages. Helpers flash messages to session, JavaScript displays them. Single configuration point for styling.

**Key Learning**: Global helpers enforce consistency and simplify maintenance. Session flash messages work with both redirects and AJAX responses. English messages provide consistency for multilingual future. Helper functions abstraction allows changing underlying library without modifying controllers. Document helper usage in architecture docs and memory for future developers.

**Files**: `app/Helpers/Common.php`, main layout JavaScript

---

### [014] Postman API MCP Integration (2025-XX-XX) ✅ COMPLETE

**Challenge**: Manual Postman collection updates time-consuming and frequently outdated. No automated sync between Laravel routes and API documentation.

**Solution**: Implemented Postman API MCP integration with workspace rules in `.cursor/rules/postman-api.mdc`. Standard workflow: get authenticated user → get workspace → get/create collection → sync routes. Collection "ARKA HERO - API" organized by modules with folder structure matching route groups. Variables for BASE_URL and TOKEN. MCP tools enable programmatic collection management.

**Key Learning**: API documentation as code is superior to manual updates. MCP integration enables automation triggers on route changes. Folder organization in Postman should match Laravel route groups for clarity. Environment variables (BASE_URL, TOKEN) enable easy environment switching. Document integration rules in workspace rules file for future AI assistance.

**Files**: `.cursor/rules/postman-api.mdc`, Postman collection "ARKA HERO - API"

---

### [015] Documentation Automation System (2026-01-09) ✅ COMPLETE

**Challenge**: Project documentation scattered, outdated, and inconsistent. No systematic approach to maintaining architecture docs, task tracking, and technical decisions.

**Solution**: Implemented comprehensive documentation automation system via `AGENTS.md`. Structure: `docs/architecture.md` (current system state), `docs/todo.md` (task tracking), `docs/decisions.md` (technical decisions), `docs/backlog.md` (future features), `MEMORY.md` (structured learnings). Documentation standards for each file type. Cross-referencing rules. AI agent protocol for automatic updates after code changes.

**Key Learning**: Living documentation requires systematic maintenance rules. Separate concerns: architecture (CURRENT state), decisions (WHY choices were made), todo (WHAT to work on), backlog (FUTURE ideas), memory (LEARNINGS). AI agents need explicit protocols to maintain documentation. Cross-reference between docs but avoid duplication. Update documentation immediately after significant changes, not as afterthought.

**Files**: `AGENTS.md`, `docs/architecture.md` (89 → 600+ lines), `docs/todo.md`, `docs/decisions.md`, `docs/backlog.md`, `MEMORY.md`

---

### [016] GA Modules Technical Analysis (2026-01-14) ✅ COMPLETE

**Challenge**: Need to expand ARKA HERO beyond HR modules to cover General Affair (GA) operations. Required comprehensive analysis of 5 major GA modules with complete database schema, API design, and integration patterns.

**Solution**: Created comprehensive technical analysis document (`docs/GA_MODULES_ANALYSIS.md`) covering 5 modules: Office Supplies (8 tables, dual approval workflow, stock opname), Vehicle Administration (5 tables, fuel tracking, maintenance, ArkFleet integration), Property Management System (4 tables, room reservations, check-in/out), Ticket Reservations (2 tables, travel booking), Meeting Room Reservations (3 tables, dual approval, supply consumption integration). Total 22 new database tables. All modules follow existing ARKA HERO patterns (UUID primary keys, Eloquent relationships, DataTables UI, RESTful API, approval workflow integration).

**Key Learning**: When expanding system into new domains (GA), critical to maintain architectural consistency with existing patterns while designing for domain-specific requirements. Comprehensive upfront analysis (155 pages) covering database schema, models, controllers, APIs, workflows, integration points, and implementation roadmap prevents architectural drift. Document common integration patterns (approval workflow, letter numbering, employee portals, notifications) as reusable components. GA modules have different workflow patterns than HR (e.g., dual approval for meeting rooms, stock opname variance calculation) but share core infrastructure.

**Files**: `docs/GA_MODULES_ANALYSIS.md` (83K tokens), `docs/backlog.md` updated with GA development priority

---

## Active Technical Debt

### TD-001: Limited Test Coverage ⚠️ PARTIAL

**Issue**: Current PHPUnit test coverage ~10%. Only 2 feature tests exist. Critical workflows (recruitment, leave calculations, approval flows) untested.

**Impact**: High risk of regressions during refactoring. Difficult to validate business logic. Slower development due to manual testing.

**Recommendation**: Prioritize test coverage for critical paths: recruitment session flow end-to-end, leave entitlement calculations, approval workflow state machine, letter number lifecycle. Target: 80% coverage on business logic. Effort: 3-4 weeks.

**Status**: Documented in backlog as high priority

---

### TD-002: Performance Optimization Needed ⚠️ PARTIAL

**Issue**: Some queries show N+1 patterns. Dashboard loads slowly with large datasets. No query result caching. Excel exports timeout with 10,000+ rows.

**Impact**: Degraded user experience with growing data. Potential timeout errors. Server resource inefficiency.

**Recommendation**: Add composite indexes on frequently queried columns. Implement eager loading for relationships. Add Redis caching for dashboard statistics. Queue large Excel exports. Effort: 1-2 weeks.

**Status**: Documented in backlog

---

### TD-003: Missing Production Infrastructure ⚠️ PARTIAL

**Issue**: Staging Docker at `192.168.32.146` is documented + deployable via Cursor (`deploy` / `.cursor/rules/deploy.mdc`). Still no formal production CI/CD, monitoring/alerting, or automated backup runbook beyond `stack/backup/`.

**Impact**: Staging deploys are safer; true production hardening and disaster recovery remain open.

**Recommendation**: Formalize backups/monitoring; consider GitHub Actions later. Do not store server secrets in repo.

**Status**: Staging deploy OK; production CI/CD still open

---

### TD-004: Security Hardening Needed ⚠️ PARTIAL

**Issue**: No security audit performed. No 2FA for admin accounts. No audit logging for sensitive data access. File uploads not scanned for viruses.

**Impact**: Potential security vulnerabilities. Difficult to investigate security incidents. Regulatory compliance concerns.

**Recommendation**: Conduct security audit (penetration testing). Implement 2FA for admin/HR roles. Add audit logging for sensitive operations. Integrate virus scanning for file uploads. Effort: 2-3 weeks.

**Status**: High priority security enhancement

---

## Lessons Learned

### Architecture Lessons

1. **Flexibility Through Configuration**: Database-driven configuration (enum fields, master tables) is superior to hardcoded values. Enables business users to adapt system without code changes.

2. **Separate Tables for Different Data Structures**: Don't force different stage data into single table. Separate tables enable optimization, clearer validation, better performance.

3. **API-First Design**: Building API endpoints alongside web features enables future mobile apps and integrations with minimal additional work.

4. **Audit Trail Everything**: Critical transactions (approvals, cancellations, deletions) require complete audit trail. Use status fields and separate transaction tables, not hard deletes.

5. **Lifecycle Management**: Resources with lifecycle (letter numbers: available → reserved → used) need explicit state management and status tracking.

### Development Lessons

1. **Helper Functions for Consistency**: Global helpers enforce patterns and simplify future changes. Examples: toast notifications, permission checks, date formatting.

2. **Documentation as Code**: Documentation automation systems work better than manual updates. AI agents need explicit protocols.

3. **Stage-Based Workflows**: Multi-stage processes (recruitment, approvals) benefit from explicit stage tracking, validation, and transition methods.

4. **Batch Operations Need Tracking**: Bulk actions require batch IDs for auditability and collective operations (batch cancel, batch status check).

5. **Test Before Scale**: Excel exports, queries, and batch operations should be tested with realistic data volumes. Many issues only appear at scale.

### Business Logic Lessons

1. **Complex Rules Need Documentation**: Document complex business rules (leave entitlement calculations, LSL eligibility) in dedicated technical flow documents, not just code comments.

2. **Validation at Multiple Levels**: Critical workflows need validation at database (constraints), application (Laravel validation), and UI (disabled states, visual indicators) levels.

3. **Approval Workflows Are Non-Linear**: Real-world approval workflows are complex. Design for parallel approvals, approval delegation, approval history, and stage rejection handling.

4. **Self-Service Reduces Workload**: Employee self-service features (registration, leave requests, travel tracking) significantly reduce HR administrative burden.

5. **Integration Points Need APIs**: Future integrations (payroll, biometric, third-party services) require clean API layer. Design API-first even if only web UI exists initially.

---

## Quick Reference Patterns

### Controller Patterns

- `index()` - List with DataTables
- `create()` - Show form
- `store(Request $request)` - Save with validation
- `show($id)` - Display single record
- `edit($id)` - Show edit form
- `update(Request $request, $id)` - Update with validation
- `destroy($id)` - Soft delete or status change
- `apiIndex()`, `apiStore()`, etc. - API versions with Sanctum auth
- Return with `toast_success()` or `toast_error()`

### Approval Workflow Pattern

- `submitForApproval()` - Create approval plan
- `approve()` / `reject()` - Process approval decision
- `approval_plans` table tracks progress
- Post-approval actions: assign letter number, change status

### Export/Import Pattern

- Export classes in `app/Exports/`
- Import classes in `app/Imports/`
- Queue large exports (>1000 rows)
- Add proper error handling for date parsing

### Validation Pattern

- Form Request classes for complex validation
- Controller-level for simple cases
- UI-level disabled states for workflow validation

---

**Last Memory Review**: 2026-01-14
**Next Memory Archive**: When file exceeds 500 lines (currently ~390 lines)
**Archive To**: `memory-2026-01.md`
