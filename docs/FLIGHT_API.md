# Flight Request (FRF) and Letter of Guarantee (LG) API

**Base URL**: `http://localhost/arka-hero/api/v1`  
**Auth**: `X-API-Key: {API_KEY}` or `Authorization: Bearer {API_KEY}`  
**Company**: optional `X-Company-Id` (defaults to company code `ARKA`)  
**Headers**: `Accept: application/json`, `Content-Type: application/json`

Approval decisions (approve/reject) stay on the existing Approval Request module. These endpoints create approval plans from `manual_approvers` and return the current plan status.

---

## Combined search — FRF + LG

### GET `/flight-search`

Cari NIK atau booking code, hasilnya FRF dan LG yang saling terhubung.

Query (minimal satu):

| Param | Description |
|---|---|
| `nik` | NIK pemohon FRF, follower FRF, follower LOT, atau NIK penumpang tiket LG |
| `booking_code` | Kode booking tiket LG |
| `q` | Pencarian umum: NIK, booking code, nomor FRF, nomor LG, nama |

Jika `nik` dan `booking_code` dikirim bersamaan, hasil harus cocok keduanya.

```http
GET /api/v1/flight-search?booking_code=HDTYEG
GET /api/v1/flight-search?nik=11829
```

Response:

```json
{
  "success": true,
  "data": [
    {
      "frf": {
        "id": "uuid",
        "form_number": "26FRF-00019",
        "status": "issued",
        "request_type": "travel_based",
        "reference_number": "ARKA/B0003/HR-000H/IV/2026",
        "requested_at": "2026-05-21",
        "nik": "10254",
        "employee_name": "Nama Karyawan",
        "department": "Relation & Coordination",
        "project": "HO - Balikpapan",
        "purpose_of_travel": "kunjungan ke BO jakarta",
        "followers": [{ "nik": "15621", "name": "Nama Follower" }],
        "flights": [{ "segment_type": "departure", "flight_date": "2026-05-29", "flight_time": "08:00", "departure_city": "Balikpapan", "arrival_city": "Jakarta", "airline": "Citylink" }]
      },
      "lg": [
        {
          "id": "uuid",
          "issued_number": "FR0127/ARKA/LG/V/2026",
          "issued_date": "2026-05-21",
          "status": "pending",
          "business_partner": "Nama Travel Agent",
          "has_invoice": false,
          "invoice_number": null,
          "invoice_date": null,
          "total_ticket_price": 1200000,
          "total_company_amount": 1200000,
          "total_advance_amount": 0,
          "tickets": [{ "booking_code": "HDTYEG", "nik": "15621", "passenger_name": "Nama Penumpang", "detail_reservation": "29 MAY 2026 // BAL JAK // 08.00", "ticket_price": 1200000, "company_amount": 1200000, "advance_amount": null }]
        }
      ]
    }
  ],
  "meta": { "frf_count": 1, "lg_count": 1, "limit": 50 }
}
```

Setiap baris berisi ringkasan satu FRF beserta LG yang terhubung. `reference_number` adalah nomor LOT atau cuti asal. FRF tanpa LG punya `lg: []`. Detail lengkap tetap tersedia di `GET /flight-requests/{id}` dan `GET /flight-issuances/{id}`.

---

## Shared response shape

Success:

```json
{
  "success": true,
  "message": "optional",
  "data": {},
  "meta": { "current_page": 1, "last_page": 1, "per_page": 25, "total": 0 }
}
```

Error:

```json
{ "success": false, "message": "..." }
```

Validation errors use HTTP 422 with Laravel `errors`.

---

## FRF — Flight Request Form

Status: `draft` → `submitted` → `approved` → `issued` → `completed`  
Also: `rejected`, `cancelled`

Request type: `standalone` | `leave_based` | `travel_based`

### GET `/flight-requests/meta`

Status labels, request types, segment types, follower titles, and allowed actions per status.

### GET `/flight-requests`

Query:

| Param | Description |
|---|---|
| `per_page` | 1–100, default 25 |
| `status` | single status or array |
| `request_type` | `standalone`, `leave_based`, `travel_based` |
| `employee_id` | UUID |
| `employee_name` | partial match |
| `nik` | NIK pemohon, follower FRF, follower LOT, atau penumpang LG |
| `booking_code` | kode booking tiket LG terkait |
| `form_number` | partial match |
| `requested_by` | user id |
| `date_from` / `date_to` | `requested_at` range |
| `search` | form number, name, NIK, purpose, follower, booking code |
| `for_issuance` | `1` = only `approved` + `issued` |

### GET `/flight-requests/lookups/employees`

Active administrations. Query: `search`, `limit` (max 200).

### GET `/flight-requests/lookups/followers`

Same pool as employees, for standalone follower rows.

### GET `/flight-requests/lookups/leave-requests`

Leave requests with status `pending` or `approved`. Query: `employee_id`, `limit`.  
Each row includes `employee_data` snapshot for the FRF form.

### GET `/flight-requests/lookups/official-travels`

Official travels with status `submitted` or `approved`. Query: `employee_id`, `limit`.  
Each row includes `employee_data` and read-only LOT `followers`.

### POST `/flight-requests`

Create draft or submit.

```json
{
  "request_type": "standalone",
  "requested_by": 1,
  "submit_action": "draft",
  "employee_id": null,
  "administration_id": null,
  "employee_name": "Jane Doe",
  "nik": "123456",
  "position": "Engineer",
  "department": "Operations",
  "project": "HO",
  "phone_number": "08123456789",
  "purpose_of_travel": "Site visit",
  "total_travel_days": "3",
  "leave_request_id": null,
  "official_travel_id": null,
  "manual_approvers": [2, 3],
  "notes": "optional",
  "details": [
    {
      "segment_type": "departure",
      "flight_date": "2026-12-30",
      "departure_city": "BPN",
      "arrival_city": "CGK",
      "airline": "GA",
      "flight_time": "08:00"
    }
  ],
  "followers": [
    {
      "is_manual": false,
      "administration_id": 10,
      "title": "Mr."
    },
    {
      "is_manual": true,
      "title": "Mrs.",
      "follower_name": "Guest Name",
      "nik": "6471...",
      "phone_number": "0812..."
    }
  ]
}
```

Rules:

- `requested_by` is required (`users.id`).
- `submit_action`: `draft` or `submit`. Submit requires `manual_approvers`.
- `leave_based` requires `leave_request_id`. Empty employee fields are filled from the leave request.
- `travel_based` requires `official_travel_id`. Followers come from the LOT and are not stored on the FRF.
- `standalone` requires `employee_id` or `employee_name`. Followers are stored on the FRF.
- At least one flight segment is required. `flight_time` format `H:i`.

HTTP 201. Form number is generated as `YYFRF-#####`.

### GET `/flight-requests/{id}`

Full detail: employee snapshot, source leave/LOT, segments, followers, approval plans, linked LG summaries, and `capabilities`.

### PUT `/flight-requests/{id}`

Allowed when status is `draft`, `approved`, or `issued` (same as HR web edit).  
`submitted` cannot be edited; use `PUT .../approvers` for pending approvers.  
On `approved`/`issued`, `manual_approvers` is left unchanged.

Body matches create, without `requested_by` / `submit_action`.

### DELETE `/flight-requests/{id}`

Draft only.

### POST `/flight-requests/{id}/submit`

Draft only. Optional body `{ "manual_approvers": [2, 3] }` replaces stored approvers, then creates `flight_request` approval plans.

### PUT `/flight-requests/{id}/approvers`

Submitted FRF with at least one pending step. Locked (already decided) approvers must stay in the same order.

```json
{ "manual_approvers": [2, 4, 5] }
```

### POST `/flight-requests/{id}/cancel`

Allowed for `draft`, `submitted`, `approved`.

```json
{
  "cancellation_reason": "Trip cancelled",
  "cancelled_by": 1
}
```

Related FRF approval plans are deleted.

### POST `/flight-requests/{id}/complete`

Issued only. Sets status `completed`.

---

## LG — Letter of Guarantee (issuance)

One LG can cover several FRFs. One FRF can have several LGs.  
Creating an LG sets linked FRFs to `issued`. Deleting the last LG of an issued FRF rolls that FRF back to `approved`.

LG status: `pending` | `approved` | `rejected`

Issued number format: `{letter_number}/{COMPANY}/LG/{ROMAN_MONTH}/{YEAR}`  
Example: `FR0128/ARKA/LG/VII/2026`

### GET `/flight-issuances`

Query: `per_page`, `issued_number`, `fr_number`, `business_partner_id`, `status`, `nik`, `booking_code`, `has_invoice` (`1` sudah ada, `0` belum), `date_from`, `date_to`, `search`.  
Setiap baris menyertakan `has_invoice`, `invoice_number`, dan `invoice_date`.  
`search` mencakup nomor LG, nomor surat, vendor, nomor FRF, NIK, nama, booking code, dan nama penumpang.

### GET `/flight-issuances/eligible-flight-requests`

FRFs with status `approved` or `issued`, including flight segments for ticket mapping.  
Query: `form_number`, `search`, `limit`.

### GET `/flight-issuances/lookups`

Returns:

- active business partners
- reserved/available letter numbers (default category `FR`; override with `letter_category_id`, or `all_letter_numbers=1`)
- active employees for ticket passengers
- optional `flight_request_ids[]` to include those FRFs and flattened `flight_segments`
- `issued_number_pattern`

### GET `/flight-issuances/preview-issued-number`

Query: `letter_number_id` (required), `issued_date` (optional, default today).

### POST `/flight-issuances`

```json
{
  "flight_request_ids": ["uuid-frf-1"],
  "issued_by": 1,
  "issued_date": "2026-12-28",
  "letter_number_id": 100,
  "issued_number": null,
  "business_partner_id": "uuid-bp",
  "notes": "optional",
  "invoice_number": null,
  "invoice_date": null,
  "manual_approvers": [2, 3],
  "details": [
    {
      "ticket_order": 1,
      "flight_request_detail_id": "uuid-segment",
      "booking_code": "ABC123",
      "detail_reservation": "30 DEC 2026 // BPN CGK // 08.00",
      "passenger_manual": 0,
      "employee_id": "uuid-employee",
      "passenger_name": null,
      "ticket_price": 1500000,
      "service_charge": 50000,
      "service_vat": 5500,
      "company_amount": 1555500,
      "employee_amount": 0
    }
  ]
}
```

Rules:

- `flight_request_id` (single) is accepted as well as `flight_request_ids`.
- Every FRF must be `approved` or `issued`.
- `issued_by` is required.
- If `issued_number` is empty and `letter_number_id` is set, the number is generated.
- Each ticket must point to a segment of the linked FRF(s).
- Passenger: `passenger_manual=1` requires `passenger_name`; otherwise `employee_id` is required.
- `employee_amount` is stored as `advance_amount`.
- If `letter_number_id` is reserved, it is marked used.

HTTP 201.

### GET `/flight-issuances/{id}`

Header, vendor, letter number, linked FRFs + segments, tickets (resolved passenger + segment), totals, approval plans.

### PUT `/flight-issuances/{id}/invoice`

Aplikasi lain mencatat invoice LG tanpa mengubah tiket.

```json
{
  "invoice_number": "INV-PRATA-001",
  "invoice_date": "2026-12-20"
}
```

`invoice_number` wajib dikirim. Kirim `null` untuk menghapus invoice. `has_invoice` menjadi `true` jika nomor invoice terisi.

### PUT `/flight-issuances/invoice`

Sama, tetapi LG dicari dari nomor terbit:

```json
{
  "issued_number": "FR0330/ARKA/LG/XII/2026",
  "invoice_number": "INV-PRATA-001",
  "invoice_date": "2026-12-20"
}
```

### PUT `/flight-issuances/{id}`

Linked FRFs cannot be changed. Ticket rows with `id` are updated; rows without `id` are created; omitted existing tickets are deleted.  
Changing `letter_number_id` releases the old number and assigns the new one.  
Changing `manual_approvers` rebuilds LG approval plans.

### DELETE `/flight-issuances/{id}`

Deletes tickets, pivot links, and LG approval plans. Releases the letter number. Rolls FRF status back to `approved` when no LG remains.

---

## Typical integration flow

1. `GET /flight-search?nik=...` or `GET /flight-search?booking_code=...` to find linked FRF + LG.
2. `GET /flight-requests/lookups/...` to fill the form.
3. `POST /flight-requests` with `submit_action=submit`.
4. Approvers decide in Approval Request (web).
5. `GET /flight-issuances/eligible-flight-requests`.
6. `GET /flight-issuances/lookups?flight_request_ids[]=...`.
7. `GET /flight-issuances/preview-issued-number?letter_number_id=...&issued_date=...`.
8. `POST /flight-issuances`.
9. After travel, `POST /flight-requests/{id}/complete`.
