<div style="text-align: justify; text-justify: inter-word;">

# Recruitment Management

| **Versi** | **Tanggal** | **Revisi (ringkas)**                                                                                                                                                                                                                                                                                                             |
| :-------- | :---------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1.7       | 2026-12-14  | **Auto-close 6 bulan** — masa **Hold** tidak dihitung ke batas kedaluwarsa; deadline diperpanjang sebesar durasi hold. |
| 1.6       | 2026-10-07  | **Close FPTK** — FPTK **Approved** dapat di-close dengan alasan **Promosi / Mutasi Internal** atau **Void** beserta catatan; sesi yang masih berjalan otomatis dibatalkan; **Reopen FPTK** dan kartu **Close History**. |
| 1.5       | 2026-08-28  | **FPTK Internship/Daily Worker** — tabel **Recruitment Sessions** di detail FPTK hanya **MCU** dan **Hiring & Onboarding**; session baru dimulai di MCU. |
| 1.4       | 2026-07-28  | **Hold FPTK** — panduan diperluas: syarat status, aksi yang dibekukan, kartu **Hold History**, filter **On Hold**, dampak dashboard/laporan; field **Requested By** / **Requested On** digabung ke kartu **FPTK Information**. |
| 1.3       | 2026-07-28  | **HOLD / UNHOLD** FPTK & MPP — HR dengan permission `recruitment-requests.hold` / `mpp.hold` dapat menahan rekrutmen; masa hold tidak dihitung di Time to Hire / Aging / Stale; dashboard menampilkan kartu **On Hold**. |
| 1.2       | 2026-06-23  | **Hiring & Onboarding** — registrasi ke Employee Management **opsional**; **Registration Type** (**New Employee** / **Existing Employee**); mode existing menautkan karyawan tanpa form Administration; tombol dinamis (**Register Employee**, **Update Hiring Session**, **View Employee**); badge **Employee not registered**. Aturan **Approval Rules Information** FPTK **Replacement**: HO/BO/APS tambah **HCL Director** (urutan 3); Site Project tambah **Operational General Manager** (urutan 2), **HCS Division Manager** (urutan 3). |
| 1.1       | 2026-05-25  | **Update Approvers** pada detail FPTK **Submitted**: hanya langkah **Pending** yang dapat diganti; approver yang sudah **Approved**/**Rejected** terkunci.                                                                                                                                                                       |
| 1.0       | 2026-05-25  | Panduan awal: dashboard HR, **Requests (FPTK)** & **Requests (MPP)**, **Candidates (CV)**, **Sessions** (alur tahap rekrutmen), **Reports**, **My Recruitment Request**, troubleshooting.                                                                                                                                        |

Panduan ini menjelaskan modul rekrutmen di ARKA HERO untuk **staf HR** yang mengoperasikan menu grup **Recruitment Management** di **HERO SECTION** (dashboard, permintaan FPTK/MPP, kandidat, sesi rekrutmen, laporan) dan untuk **semua karyawan** yang mengajukan permintaan tenaga kerja lewat **My Features** → **My Recruitment Request**.

| **Istilah**                | Arti singkat                                                                                                                                                                                                                         |
| :------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Recruitment Management** | Grup menu di **HERO SECTION** untuk dashboard HR, permintaan rekrutmen, kandidat, sesi, dan laporan.                                                                                                                                 |
| **FPTK**                   | _Formulir Permintaan Tenaga Kerja_ — dokumen resmi permintaan rekrutmen; di sistem tercatat sebagai **Recruitment Request (FPTK)** dengan **Request Number** / **FPTK Number**.                                                      |
| **MPP**                    | _Man Power Plan_ — rencana kebutuhan tenaga kerja per proyek; di menu **Requests (MPP)**.                                                                                                                                            |
| **Letter Number**          | Nomor surat dari modul **Letter Administration**; dipilih saat HR membuat FPTK agar **FPTK Number** ter-generate otomatis.                                                                                                           |
| **Approver Selection**     | Pemilihan satu atau lebih **approver** sebelum **Save & Submit** atau **Submit for Approval**; alur persetujuan mengikuti **My Approvals**.                                                                                          |
| **Update Approvers**       | Tombol pada kartu **Approval Status** (detail FPTK **Submitted**) untuk mengganti approver yang masih **Pending**; approver yang sudah memutuskan tidak dapat diubah.                                                                |
| **Recruitment Session**    | Satu proses rekrutmen yang menghubungkan **kandidat** dengan FPTK/MPP yang **Approved**/**Active**; berjalan per tahap (**CV Review**, **Psikotes**, **Interview HR-User-Trainer**, **Offering**, **MCU**, **Hiring & Onboarding**). FPTK **Internship**/**Daily Worker** hanya **MCU** dan **Hiring & Onboarding**. |
| **Transition Stage**       | Tombol HR pada **Recruitment Timeline** untuk memindahkan sesi kandidat ke tahap rekrutmen lain secara manual (dengan alasan audit); memerlukan izin khusus.                                                                         |
| **Candidate (CV)**         | Data pelamar beserta curriculum vitae di **bank CV** (pool kandidat); dapat dipilih dan dimasukkan ke FPTK **Approved** atau baris MPP **Active** lewat **Recruitment Session**.                                                     |
| **Global Status**          | Status kandidat di pool: **Available**, **In Process**, **Hired**, **Blacklisted**.                                                                                                                                                  |
| **Final Status**           | Status akhir sesi: **In Process**, **Hired**, **Rejected**, **Withdrawn**, **Cancelled**.                                                                                                                                            |
| **My Recruitment Request** | Submenu **My Features** bagi karyawan untuk mengajukan dan memantau FPTK mandiri (nomor sementara **REQxxxxx** sampai HR menetapkan nomor resmi).                                                                                    |
| **Close Request**          | Penutupan FPTK/MPP yang tidak lagi dibuka rekrutmen. FPTK di-close dengan alasan (**Promosi / Mutasi Internal** atau **Void**) dan catatan; lihat [§3.5](#fptk-close-reopen).                                                     |
| **HOLD / UNHOLD**          | Penahanan sementara FPTK (**Submitted**/**Approved**) atau MPP (**Active**) oleh HR (permission khusus). Saat **On Hold**, approval & rekrutmen dibekukan; rentang waktu hold tidak dihitung di laporan Time to Hire / Aging / Stale. |

---

## 1. Ringkasan Menu

| **Menu**                   | **Navigasi (sidebar)**                                              | **Uraian**                                                                                                   |
| :------------------------- | :------------------------------------------------------------------ | :----------------------------------------------------------------------------------------------------------- |
| **Dashboard**              | **HERO SECTION** → **Recruitment Management** → **Dashboard**       | Ringkasan FPTK aktif, pool kandidat, sesi, grafik tahap, dan sesi terbaru.                                   |
| **Requests (FPTK)**        | **HERO SECTION** → **Recruitment Management** → **Requests (FPTK)** | Daftar permintaan FPTK HR; filter, tambah, ubah, ajukan, cetak, assign nomor surat.                          |
| **Requests (MPP)**         | **HERO SECTION** → **Recruitment Management** → **Requests (MPP)**  | Daftar **Man Power Plan** per proyek; tambah dan kelola rencana kebutuhan tenaga kerja.                      |
| **Candidates (CV)**        | **HERO SECTION** → **Recruitment Management** → **Candidates (CV)** | **Bank CV** / pool kandidat; simpan profil pelamar, lalu pilih kandidat untuk FPTK/MPP lewat sesi rekrutmen. |
| **Sessions**               | **HERO SECTION** → **Recruitment Management** → **Sessions**        | Daftar FPTK/MPP yang siap rekrutmen beserta progres kandidat; pintu masuk ke detail sesi per kandidat.       |
| **Reports**                | **HERO SECTION** → **Recruitment Management** → **Reports**         | Pintu masuk laporan funnel, aging, time-to-hire, offer acceptance, assessment, stale candidates.             |
| **My Recruitment Request** | **My Features** → **My Recruitment Request**                        | Self-service karyawan: daftar, buat, ubah, lihat FPTK mandiri.                                               |

**Catatan peran:** Menu **Dashboard** sampai **Reports** hanya tampil jika akun memiliki hak akses rekrutmen HR. **My Recruitment Request** tampil terpisah di grup **My Features** dan tidak membuka submenu **Recruitment Management**.

---

## 2. Untuk HR — **Recruitment Dashboard**

### Langkah-langkah — membuka **Recruitment Dashboard** (_Recruitment Analytics and Overview_)

1. **Login** ke ARKA HERO.
2. Di sidebar, buka **HERO SECTION** → **Recruitment Management** → **Dashboard**.
3. Baca kartu ringkasan:

- **Active/Approved FPTK** — jumlah permintaan FPTK yang masih aktif/disahkan (**All requests currently active**).
- **On Hold** — jumlah FPTK dan MPP yang sedang ditahan sementara (**recruitment frozen**); klik angka atau buka **Requests (FPTK)** / **Requests (MPP)** dengan filter **On Hold** untuk daftar detail.
- **Candidate Pool** — kandidat **Available** atau **In Process** (**Available or in process**).
- **Total Sessions** — total sesi rekrutmen sepanjang waktu (**All time applications**).
- **New Applications** — sesi baru pada bulan berjalan (**Applications in [bulan tahun]**).

4. Tinjau grafik **Active Sessions by Stage** (donut) dan panel **Quick Statistics**: **Success Rate**, **Active Rate**, **Rejection Rate**.
5. Pada tabel **Recent Sessions**, baca kolom **FPTK/MPP Number**, **Position**, **Candidate**, **Stage**, **Status**, **Applied Date**; gunakan ikon **View** atau tombol **View All** untuk ke halaman **Sessions**.
6. Panel **Stage Breakdown** menampilkan jumlah sesi per tahap aktif; **Quick Actions** → **View All Sessions** membuka daftar sesi lengkap.

<p align="center" id="recruitment-dashboard">
    <img
        src="images/recruitment-management-dashboard.png"
        alt="Recruitment Dashboard judul Recruitment Analytics and Overview breadcrumb Home; kartu Active/Approved FPTK 20, Candidate Pool 122, Total Sessions 31, New Applications 1; donut Active Sessions by Stage Psikotes interview MCU; Quick Statistics Success Rate Active Rate Rejection Rate; tabel Recent Sessions kolom FPTK/MPP Number Position Candidate Stage Status Applied Date Action; Stage Breakdown dan Quick Actions View All Sessions"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 2.1 — Recruitment Dashboard</em>
</p>

---

## 3. Untuk HR — **Requests (FPTK)**

### 3.1 Daftar dan filter **Recruitment Request (FPTK)**

1. **Login** → sidebar **HERO SECTION** → **Recruitment Management** → **Requests (FPTK)**.
2. Judul kartu: **Recruitment Request (FPTK)**. Tombol **Export** (jika tersedia) mengunduh data; tombol **Add** (kuning, ikon **+**) membuka form baru.
3. Buka panel **Filter** untuk menyaring:

- **Request Number**, **Department**, **Project**, **Position**, **Level**
- **Date From** / **Date To**
- **Status** — **Draft**, **Submitted**, **Approved**, **On Hold**, **Rejected**, **Cancelled**, **Closed**

4. Tabel menampilkan kolom **No**, **Request Number**, **Department**, **Project**, **Position**, **Level**, **Employment Type**, **Status**, **Requested By**, **Action** (ikon **View**).
5. Klik **Reset** di filter untuk mengosongkan kriteria.

<p align="center" id="recruitment-fptk-list">
    <img
        src="images/recruitment-requests-fptk-list.png"
        alt="Recruitment Request FPTK breadcrumb Home FPTK tombol Add panel Filter Request Number Department Project Position Level Date From Date To Status Reset tabel No Request Number Department Project Position Level Employment Type Status badge Submitted Approved Closed Requested By Action ikon View pagination Showing entries"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 3.1 — Daftar Requests (FPTK)</em>
</p>

### 3.2 Form tambah atau ubah FPTK (_Create Recruitment Request (FPTK)_ / _Edit Recruitment Request (FPTK)_)

Klik **Add** dari daftar, atau buka **Edit** dari detail FPTK berstatus **Draft**.

**1. Letter Number**

Pilih nomor surat kategori **FPTK** lewat komponen **Letter Number**. Setelah dipilih, field **FPTK Number** terisi otomatis (format mengikuti penomoran perusahaan, misalnya **[Letter Number]/HCS-[Project Code]/FPTK/[bulan Romawi]/[tahun]**). Jika nomor surat belum ada, gunakan opsi **Create New** dari selector (selaras modul **Letter Administration**).

**2. FPTK Information**

- **FPTK Number** — ter-generate dari **Letter Number**.
- **Request Date** — tanggal permintaan.
- **Department**, **Project**, **Position**, **Level** — wajib.
- **Job Description** — wajib; uraian tugas posisi.

**3. Request Details**

- **Required Quantity** — jumlah orang (1–50).
- **Required Date** — tanggal kebutuhan tenaga kerja.
- **Request Reason** — **Additional - Workplan**, **Replacement - Promotion, Mutation, Demotion**, atau **Replacement - Resign, Termination, End of Contract**.
- **Employment Type** — **PKWTT (Permanent)**, **PKWT (Contract)**, **Daily Worker**, **Internship**.

**4. Requirements**

- **Gender** — **Male**, **Female**, **Any**.
- **Marital Status** — **Single**, **Married**, **Any**.
- **Min Age** / **Max Age**, **Education**, **Required Skills**, **Required Experience** — pelengkap sesuai kebutuhan.

**5. Additional Requirements** _(panel kanan)_

- **Physical Requirements**, **Mental Requirements**, **Other Requirements**.
- Centang **Posisi ini memerlukan Tes Teori** jika posisi mekanik atau membutuhkan kompetensi teknis (**Tes Teori** akan muncul di alur sesi).

**6. Approver Selection**

Pilih approver sesuai dengan aturan approval yang berlaku. Klik **Approval Rules Information** untuk melihat aturanya. Wajib diisi sebelum pengajuan.

Ringkasan aturan untuk **Recruitment Request (FPTK)**:

| Request Reason | Project | Urutan approver (sequential) |
| :------------- | :------ | :--------------------------- |
| **Additional** | HO, BO, APS | (1) Division Manager department terkait → (2) HCS Division Manager → (3) HCL Director |
| **Additional** | Site Project | (1) Project Manager → (2) Operational General Manager → (3) HCS Division Manager |
| **Replacement** | HO, BO, APS | (1) Division Manager department terkait → (2) HCS Division Manager → (3) HCL Director |
| **Replacement** | Site Project | (1) Project Manager → (2) Operational General Manager → (3) HCS Division Manager |

Approver yang dipilih harus memiliki role **approver**. Jika approver yang diperlukan tidak tersedia, hubungi **HR HO Balikpapan**.

**7. Simpan**

- **Save as Draft** — dapat diedit kemudian.
- **Save & Submit** — langsung mengajukan; setelah submit FPTK **tidak dapat diedit** lagi (konfirmasi di layar).
- **Cancel** — kembali ke daftar tanpa menyimpan.

<p align="center" id="recruitment-fptk-create">
    <img
        src="images/recruitment-requests-fptk-create.png"
        alt="Create Recruitment Request FPTK breadcrumb Add New Letter Number Refresh List Create New FPTK Information Request Details Requirements Additional Requirements Approver Selection Save as Draft Save and Submit Cancel"
        style="max-width: 85%; width: 85%; height: auto;"
    />
<br><em>Gambar 3.2 — Form Create Recruitment Request (FPTK)</em>
</p>

**Catatan:** Pengajuan mandiri karyawan lewat **My Recruitment Request** tidak memakai **Letter Number** di form awal; nomor sementara **REQxxxxx** diganti HR setelah konfirmasi — lihat [bagian 8](#section-8-my-recruitment-request).

### 3.3 Detail FPTK, persetujuan, dan nomor resmi

Buka detail lewat ikon **View** pada daftar. Judul: **Detail Recruitment Request**; header menampilkan nomor FPTK, proyek, tanggal, dan badge status.

**Membaca halaman detail**

- Kartu **FPTK Information** — department, project, position, level, quantity, required date, employment type, alasan permintaan, kebutuhan tes teori, **Requested By** (nama dan email pemohon), **Requested On** (tanggal/waktu pembuatan permintaan).
- **Job Description & Requirements** — uraian pekerjaan dan persyaratan kandidat.
- **Approval Status** — daftar approver berurutan dengan badge status (**Pending**, **Approved**, **Rejected**, dll.) bila sudah diajukan. Pada FPTK **Submitted** yang masih punya langkah **Pending**, HR dapat membuka form **Approver Selection** di kartu yang sama (lihat [mengubah approver pending](#mengubah-approver-pending) di bawah). Form **Update Approvers** **tidak** tersedia saat FPTK **On Hold**.
- **Hold History** — muncul di kolom kanan (hanya di menu HR **Requests (FPTK)**, bukan di **My Recruitment Request**) jika pernah ada hold; menampilkan ringkasan periode hold, total hari kumulatif, dan timeline tiap rentang hold → unhold beserta alasan dan pelaku (lihat [§3.4](#fptk-hold-unhold)).
- Tabel **Recruitment Sessions** — muncul setelah ada kandidat terdaftar; kolom tahap mengikuti jenis FPTK (**CV Review** … **Hiring & Onboarding** untuk PKWTT/PKWT; **MCU** dan **Hiring & Onboarding** saja untuk **Internship**/**Daily Worker**).

<p align="center" id="recruitment-fptk-detail-reading">
    <img
        src="images/recruitment-requests-fptk-detail-submitted-overview.png"
        alt="Detail FPTK Submitted badge Submitted header nomor FPTK tanggal kartu FPTK Information Department Project Position Level Required Quantity Required Date Employment Type Request Reason Theory Test Requirement Not Required kartu Approval Status daftar approver Approved dan Pending Job Description Requirements"
        style="max-width: 71%; width: 71%; height: auto;"
    />
<br><em>Gambar 3.3 — Membaca halaman detail FPTK Submitted: <strong>FPTK Information</strong> dan <strong>Approval Status</strong></em>
</p>

<p align="center" id="recruitment-fptk-job-description-requirements">
    <img
        src="images/recruitment-requests-fptk-job-description-requirements.png"
        alt="Job Description and Requirements Job Description Gender Marital Status Age Range Education Required Skills Required Experience Physical Requirements Mental Requirements Other Requirements Theory Test Requirement Not Required Requested By Back to List Print FPTK"
        style="max-width: 71%; width: 71%; height: auto;"
    />
<br><em>Gambar 3.4 — <strong>Job Description &amp; Requirements</strong>, kebutuhan posisi, dan <strong>Requested By</strong> pada detail FPTK Submitted</em>
</p>

**Aksi (panel kanan, sesuai status dan hak akses)**

| Status                        | Aksi umum                                                                                                                      |
| :---------------------------- | :----------------------------------------------------------------------------------------------------------------------------- |
| **Draft**                     | **Edit**, **Delete**, **Submit for Approval** (HR; konfirmasi SweetAlert — setelah submit isi FPTK tidak bisa diedit)          |
| **Submitted**                 | Approver memproses lewat **My Approvals**; HR dapat **Update Approvers** selama masih ada langkah **Pending** (lihat di bawah) |
| **Submitted** / **Approved**  | HR dengan izin **`recruitment-requests.hold`** dapat **Hold** (lihat [§3.4](#fptk-hold-unhold))                              |
| **On Hold**                   | **Unhold** (izin yang sama); approval, rekrutmen, dan **Close Request** dibekukan hingga unhold                                |
| **Approved**                  | **Assign Letter Number** jika belum ada nomor surat resmi; **Close FPTK** (izin hold, lihat [§3.5](#fptk-close-reopen))       |
| **Closed** (manual)           | **Reopen FPTK** (izin hold)                                                                                                    |
| Semua (kecuali ditolak/batal) | **Print FPTK**, **Back to List**                                                                                               |

**Catatan:** Setelah **Submit for Approval**, field FPTK (department, posisi, quantity, dll.) **tidak dapat diedit** lagi; yang masih dapat disesuaikan HR hanya **approver pada langkah Pending** lewat **Update Approvers**.

**Penjelasan singkat — alur persetujuan FPTK**

1. Pembuat (HR atau karyawan via HR) menyimpan **Draft** atau mengajukan (**Submitted**).
2. **Approver** yang dipilih memberi keputusan di **My Approvals** (lihat panduan **My Approvals**, jenis dokumen **Recruitment Request**).
3. Setelah **Approved**, HR menetapkan **Letter Number** bila belum otomatis — tombol **Assign Letter Number**.
4. FPTK **Approved** dengan nomor resmi siap menerima kandidat di menu **Sessions**.

<a id="mengubah-approver-pending"></a>

### Langkah-langkah — mengubah approver yang masih **Pending** (_Update Approvers_)

Fitur ini hanya untuk **HR** dengan hak **`recruitment-requests.edit`**, pada detail FPTK berstatus **Submitted**, dan **bukan** dari halaman **My Recruitment Request** karyawan.

1. Buka detail FPTK (**View** dari daftar **Requests (FPTK)**).
2. Pada kartu **Approval Status** di kolom kanan, baca daftar approver:
    - Approver yang sudah **Approved** atau **Rejected** ditampilkan dengan badge status dan **tidak** memiliki tombol hapus (terkunci).
    - Approver yang masih **Pending** dapat dihapus (ikon **×**) lalu diganti lewat kotak pencarian approver.
3. Untuk **mengganti** approver pending: klik **×** pada baris pending, ketik nama/email approver pengganti (minimal 2 karakter), pilih dari daftar — orang baru akan masuk pada **urutan yang sama**.
4. Anda juga dapat **menghapus** approver pending di akhir daftar atau **menambah** approver pending baru di urutan belakang, selama minimal satu approver tetap ada dan approver terkunci tidak diubah.
5. Klik **Update Approvers**. Pesan sukses mengonfirmasi pembaruan langkah pending; approver baru menerima antrean di **My Approvals**.

**Catatan:**

- Form **Update Approvers** **tidak** muncul jika semua langkah sudah diputuskan (tidak ada **Pending** tersisa) atau FPTK bukan **Submitted**.
- Urutan approver mengikuti nomor **1**, **2**, **3**, … pada badge; approver terkunci tetap di posisi semula.
- Approver **tidak boleh duplikat** dalam satu FPTK.

<p align="center" id="recruitment-fptk-approval-status-update">
    <img
        src="images/recruitment-requests-fptk-approval-status-update.png"
        alt="Kartu Approval Status pencarian approver daftar urut 1 Hanggoro Approved 2 Wahyu Ansyar Approved terkunci border putus-putus 3 Achmad Faonizan 4 Eddy Nasri Pending tombol x catatan Approver Approved Rejected tidak dapat diubah hanya Pending dapat diganti tombol Update Approvers"
        style="max-width: 50%; width: 50%; height: auto;"
    />
<br><em>Gambar 3.5 — Kartu Approval Status: approver terkunci (Approved) dan pending (ikon ×) dengan tombol Update Approvers</em>
</p>

### Langkah-langkah — **HOLD** / **UNHOLD** FPTK

<a id="fptk-hold-unhold"></a>

Fitur **Hold** menahan sementara satu FPTK tanpa membatalkan atau menutup dokumen. Selama **On Hold**, sistem membekukan persetujuan dan seluruh aktivitas rekrutmen terkait FPTK tersebut; **waktu yang berlalu selama hold tidak dihitung** sebagai hari proses di laporan **Time-to-Hire Analysis**, **Request Aging & SLA**, dan **Stale Candidates Report** (kolom **Hold Days** / status SLA **On Hold** bila relevan).

**Siapa yang dapat menggunakan**

| Aspek | Ketentuan |
| :---- | :-------- |
| **Permission** | **`recruitment-requests.hold`** — dibuat dan di-assign manual di Spatie (tidak ada seeder default); biasanya staf HR HO. |
| **Menu** | Detail dari **Requests (FPTK)** (bukan halaman **My Recruitment Request** karyawan). |
| **Scope proyek** | Mengikuti aturan assignment proyek user (sama seperti aksi HR lain pada FPTK). |

**Status yang boleh di-hold**

| Status FPTK saat ini | Boleh **Hold**? |
| :------------------- | :-------------- |
| **Submitted** (termasuk sebagian approver sudah approve) | Ya |
| **Approved** | Ya |
| **Draft**, **Rejected**, **Cancelled**, **Closed**, **On Hold** | Tidak |

Setelah **Hold**, badge status berubah menjadi **On Hold** (ungu). Sistem menyimpan status sebelumnya (**Submitted** atau **Approved**) agar dapat dikembalikan saat **Unhold**.

**Langkah — menahan FPTK (Hold)**

1. Buka detail FPTK berstatus **Submitted** atau **Approved** (**View** dari daftar **Requests (FPTK)**).
2. Di panel aksi (kolom kanan), klik tombol **Hold** (ungu).
3. Pada modal **Hold FPTK**, isi **Hold Reason** (wajib, maks. 1000 karakter — contoh: instruksi Management menunda rekrutmen).
4. Konfirmasi. Pesan sukses muncul; status menjadi **On Hold**.

**Langkah — membuka kembali (Unhold)**

1. Buka detail FPTK **On Hold**.
2. Klik **Unhold** (biru).
3. Pada modal **Unhold FPTK**, isi **Release Reason** / catatan (opsional).
4. Konfirmasi. Status kembali ke **Submitted** atau **Approved** sesuai kondisi sebelum hold; proses approval dan rekrutmen dapat dilanjutkan.

**Kartu Hold History (detail FPTK)**

Jika FPTK pernah di-hold, kartu **Hold History** tampil di kolom kanan (HR). Isinya:

- **Ringkasan** — jumlah periode hold, total hari kumulatif, indikator jika masih ada hold aktif.
- **Timeline per periode** — tanggal/waktu mulai hold → selesai (atau **Masih berjalan**), durasi, **Alasan hold**, **Alasan unhold** (jika ada), nama user yang melakukan hold/unhold.

Riwayat bersifat audit; periode hold yang sudah ditutup tetap tersimpan setelah **Unhold**.

**Yang dibekukan saat FPTK On Hold**

| Area | Perilaku |
| :--- | :------- |
| **My Approvals** | Approver **tidak dapat** approve/reject FPTK yang on hold. |
| **Update Approvers** | Form **Update Approvers** diblokir; pesan: approver tidak dapat diubah hingga **Unhold**. |
| **Apply to FPTK** / **Add Candidate** | Tidak dapat menambah kandidat baru ke FPTK ini. |
| **Recruitment Sessions** | Tahap sesi tidak dapat dilanjutkan; halaman sesi menampilkan pesan freeze; **Transition Stage** dan penilaian tahap terkunci sesuai aturan sesi on hold. |
| **Close Request** | Menutup FPTK dari halaman sesi **ditolak** hingga **Unhold**. |
| **Edit isi FPTK** | Tetap mengikuti aturan umum (setelah **Submitted**, isi utama tidak diedit — hold **bukan** mode edit). |

**Filter dan dashboard**

- Di daftar **Requests (FPTK)**, filter **Status** → **On Hold** untuk melihat semua FPTK yang sedang ditahan.
- Di **Recruitment Dashboard**, kartu **On Hold** menampilkan jumlah FPTK + MPP on hold; sesi terbaru dapat memuat badge indikasi parent on hold.

**Catatan**

- Hold **tidak** menggantikan **Rejected**, **Cancelled**, atau **Closed**; gunakan hold hanya untuk penundaan sementara yang disepakati HR/Management.
- Penutupan otomatis FPTK setelah **6 bulan** menghitung hanya waktu aktif: **masa hold tidak dihitung** (deadline diperpanjang sebesar durasi hold). Saat status **On Hold**, cron penutupan juga melewati FPTK tersebut hingga **Unhold**.
- Untuk **MPP** (**Active** → **On Hold**), permission **`mpp.hold`**, dan perilaku freeze serupa di level rencana proyek, lihat penjelasan singkat di [bagian 4](#recruitment-mpp-hold) (MPP tidak otomatis men-hold FPTK turunannya).

<a id="fptk-close-reopen"></a>

### 3.5 Close dan Reopen FPTK

Gunakan **Close FPTK** bila FPTK yang sudah **Approved** tidak lagi direkrut dari luar, misalnya posisi diisi lewat **promosi / mutasi karyawan existing**, atau FPTK **di-void** karena alasan tertentu (berbeda dengan hold yang hanya menunda sementara). Tombol hanya muncul untuk pengguna dengan izin **`recruitment-requests.hold`**.

**Langkah — close FPTK**

1. Buka detail FPTK **Approved** (atau halaman sesinya di menu **Sessions**).
2. Klik **Close FPTK** (di halaman sesi: **Close Request**).
3. Pilih **Close Reason**: **Promosi / Mutasi Internal** atau **Void**, lalu isi **Notes** (wajib), misalnya nama karyawan yang dipromosikan atau dasar void.
4. Konfirmasi. Status menjadi **Closed · {alasan}**. Semua sesi kandidat yang masih **In Process** otomatis **dibatalkan** dengan catatan tersebut.

**Langkah — reopen FPTK**

1. Buka detail FPTK **Closed** yang di-close manual (promosi/void).
2. Klik **Reopen FPTK**, isi **Reopen Reason**, lalu konfirmasi. Status kembali **Approved**.
3. Sesi yang dibatalkan saat close **tidak** aktif kembali; tambahkan kandidat baru bila perlu. Batas 6 bulan penutupan otomatis dihitung ulang sejak tanggal reopen (masa hold setelahnya tetap tidak dihitung).

FPTK yang tertutup otomatis karena **Terpenuhi** (semua posisi terisi) atau **Kedaluwarsa** (6 bulan waktu aktif, tanpa masa hold) tidak dapat dibuka kembali. Kartu **Close History** di detail FPTK mencatat setiap close (alasan, catatan, pelaku, tanggal) dan reopen.

---

## 4. Untuk HR — **Requests (MPP)**

**Man Power Plan (MPP)** merencanakan kebutuhan tenaga kerja per **Project** untuk periode tertentu, terpisah dari FPTK per posisi.

### Langkah-langkah — daftar dan filter MPP

1. Sidebar **HERO SECTION** → **Recruitment Management** → **Requests (MPP)**.
2. Judul kartu: **Man Power Plan (MPP)**; tombol **Add** untuk MPP baru.
3. **Filter**: **MPP Number**, **Project**, **Status** (**Active**, **On Hold**, **Closed**), **Year**; **Reset** mengosongkan filter.
4. Tabel: **No**, **MPP Number**, **Project**, **Title**, **Plan**, **Existing**, **Diff**, **Completion**, **Status**, **Action**.

<p align="center" id="recruitment-mpp-list">
    <img
        src="images/recruitment-requests-mpp-list.png"
        alt="Daftar Man Power Plan MPP: filter MPP Number Project Status Year, tabel MPP Number Project Title Plan Existing Diff Completion Status Action"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 4.1 — Daftar <strong>Man Power Plan (MPP)</strong>: filter, tabel Plan/Existing/Diff/Completion, dan aksi View/Edit/Delete</em>
</p>

### Langkah-langkah — membuat MPP (_Add New_)

1. Klik **Add**. Form **MPP Information**:
    - **Project**, **Title** (wajib), **Description** (opsional).
2. Isi baris detail posisi (tabel di form): **Position**, **Plan Quantity**, **Existing Quantity** — sistem menghitung **Difference**.
3. Simpan sesuai tombol di layar (**Save MPP** / **Cancel**). MPP berstatus **Active** siap dipakai di **Sessions** untuk rekrutmen per detail posisi.

<p align="center" id="recruitment-mpp-create">
    <img
        src="images/recruitment-requests-mpp-create.png"
        alt="Form Create new MPP document MPP Information Project Title Description Position Details Add Position Plan Existing Diff Theory Test Agreement Type Save MPP Cancel"
        style="max-width: 85%; width: 85%; height: auto;"
    />
<br><em>Gambar 4.2 — Form <strong>Create new MPP document</strong>: <strong>MPP Information</strong>, tabel detail posisi, dan tombol <strong>Save MPP</strong></em>
</p>

### Langkah-langkah — melihat detail MPP (_MPP Details_)

1. Dari daftar **Man Power Plan (MPP)**, klik ikon **View** (biru) pada kolom **Action**.
2. Halaman **MPP Details** menampilkan:
    - Kartu **MPP Information** — **MPP Number**, **Project**, **Status**, **Created By**, **Title** (dan **Description** jika diisi).
    - Empat kartu ringkasan: **Total Plan**, **Total Existing**, **Total Diff**, **Completion** (%).
    - Tabel **Position Details & Recruitment Sessions** — per baris posisi: jabatan/department, **Qty Unit**, **Plan** / **Existing** / **Diff** (kolom **S**, **NS**, **Total**), **Theory Test**, **Status** posisi (**Pending** atau **Fulfilled**), dan aksi baris.

**Aksi di header (kanan atas kartu MPP Information)**

| Tombol        | Kapan tampil             | Fungsi                                                                                                                               |
| :------------ | :----------------------- | :----------------------------------------------------------------------------------------------------------------------------------- |
| **Edit**      | MPP berstatus **Active** | Membuka form ubah data MPP dan detail posisi.                                                                                        |
| **Close MPP** | MPP berstatus **Active** | Menutup MPP (konfirmasi SweetAlert). Setelah ditutup, sesi rekrutmen baru **tidak** dapat dibuat; status berubah menjadi **Closed**. |
| **Back**      | Selalu                   | Kembali ke daftar **Requests (MPP)**.                                                                                                |

**Aksi per baris posisi (kolom Action)**

| Tombol            | Kapan tampil                                                     | Fungsi                                                                                                                                                                                                             |
| :---------------- | :--------------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **View Sessions** | Selalu (ikon mata, biru)                                         | Menampilkan atau menyembunyikan daftar **Recruitment Sessions** untuk posisi tersebut. Sub-tabel menampilkan **Session Number**, **Candidate**, **Applied Date**, **Current Stage**, **Progress**, dan **Status**. |
| **Add Candidate** | MPP **Active** dan posisi belum **Fulfilled** (ikon plus, hijau) | Membuka modal **Add Candidate to MPP Detail** — cari kandidat/CV lalu hubungkan ke baris MPP untuk memulai sesi rekrutmen. Tombol yang sama juga tersedia di area sesi yang dibuka.                                |

**Aksi pada sub-tabel sesi (setelah View Sessions)**

| Tombol   | Fungsi                                                                                                       |
| :------- | :----------------------------------------------------------------------------------------------------------- |
| **View** | Membuka halaman timeline sesi kandidat di tab baru (**Recruitment Session** — lihat bagian **6. Sessions**). |

<p align="center" id="recruitment-mpp-detail">
    <img
        src="images/recruitment-requests-mpp-detail.png"
        alt="MPP Details MPP Information Total Plan Existing Diff Completion Position Details Recruitment Sessions View Sessions Add Candidate session Hired Current Stage Hire Progress Edit Close MPP Back"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 4.3 — Halaman <strong>MPP Details</strong>: ringkasan plan/existing/diff, tabel posisi dengan sesi rekrutmen (contoh baris diperluas), dan tombol <strong>Edit</strong>, <strong>Close MPP</strong>, <strong>Back</strong></em>
</p>

**Catatan:** Rekrutmen dari MPP tidak memakai alur FPTK/letter number yang sama; sesi kandidat terhubung ke baris **MPP Detail** (posisi dalam rencana).

<a id="recruitment-mpp-hold"></a>

### Hold / Unhold MPP (ringkas)

MPP **Active** dapat ditahan dengan permission **`mpp.hold`**: tombol **Hold** / **Unhold** di header **MPP Details**, alasan hold wajib, kartu **Hold History** sama seperti FPTK. Saat MPP **On Hold**, **Add Candidate**, penutupan MPP, dan progres sesi terkait dibekukan. Hold MPP **tidak** otomatis mengubah status FPTK terpisah. Detail langkah dan dampak laporan mengikuti pola [Hold FPTK (§3.4)](#fptk-hold-unhold).

---

## 5. Untuk HR — **Candidates (CV)**

Menu **Candidates (CV)** berfungsi sebagai **bank CV** (_candidate pool_) — repositori data pelamar dan berkas CV yang **terpisah** dari permintaan rekrutmen (**Requests (FPTK)** / **Requests (MPP)**). HR terlebih dahulu menyimpan dan mengelola profil kandidat di sini; kandidat dengan **Global Status** **Available** dapat dipilih dan dimasukkan ke proses rekrutmen dengan cara:

- **Apply to FPTK** — dari detail kandidat, pilih FPTK **Approved** yang masih membuka slot (lihat bagian **3. Requests (FPTK)**).
- **Reuse on FPTK** — lanjutkan kandidat dari sesi FPTK sebelumnya ke FPTK baru (salin proses atau mulai dari awal); histori FPTK lama tetap tersimpan.
- **Add Candidate** — dari detail **MPP Details**, pilih kandidat untuk baris posisi MPP **Active** (lihat bagian **4. Requests (MPP)**).

**Apply** / **Reuse** membuat **Recruitment Session** baru yang menghubungkan kandidat dengan FPTK, lalu melanjutkan tahap rekrutmen di menu **Sessions** (lihat bagian **6**).

<br>

### Langkah-langkah — daftar kandidat

1. Sidebar **Recruitment Management** → **Candidates (CV)**.
2. Judul: **Recruitment Candidates (CV)**; tombol **Add** menambah kandidat baru.
3. **Filter**: **Candidate Number**, **Full Name**, **Email**, **Phone**, **Education Level**, **Position Applied**, **Global Status**, **Registration Date From/To**.
4. Tabel: **No**, **Candidate Number**, **Full Name**, **Email**, **Phone**, **Education**, **Position Applied**, **Global Status**, **Registration Date**, **Action**.

<p align="center" id="recruitment-candidates-list">
    <img
        src="images/recruitment-candidates-list.png"
        alt="Recruitment Candidates CV tombol Add filter Candidate Number Full Name Email Phone Education Level Position Applied Global Status Registration Date From To Reset tabel Candidate Number Full Name Global Status Available In Process Action View Edit Delete"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 5.1 — Daftar <strong>Recruitment Candidates (CV)</strong>: filter, status <strong>Available</strong>/<strong>In Process</strong>, dan aksi View/Edit/Delete</em>
</p>

### Langkah-langkah — menambah kandidat (_Add New_)

1. Dari daftar **Recruitment Candidates (CV)**, klik **Add**.
2. Isi form **Add New Candidate**:

**1. Personal Information** — **Full Name**, **Email**, **Phone Number**, **Date of Birth**, **Address** (wajib).

**2. Professional Information** — **Last Education Level**, **Years of Experience** (wajib); **Position Applied For**, **Skills & Competencies**, **Certifications**, **Previous Companies** (opsional).

**3. Salary Information** — **Current Salary**, **Expected Salary** (opsional).

**4. Remarks** _(panel kanan)_ — **Additional Notes** (opsional).

**5. CV Upload** — unggah berkas CV (**PDF**, **DOC**, **DOCX**, **ZIP**, **RAR**; maks. 10 MB).

**6. Simpan** — **Save Candidate** atau **Back** ke daftar.

<p align="center" id="recruitment-candidates-create">
    <img
        src="images/recruitment-candidates-create.png"
        alt="Add New Candidate Personal Information Professional Information Salary Information Remarks CV Upload Save Candidate Back"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 5.2 — Form <strong>Add New Candidate</strong>: data pribadi, profesional, gaji, unggah CV, dan tombol <strong>Save Candidate</strong></em>
</p>

### Langkah-langkah — detail kandidat dan aksi

1. Dari daftar **Recruitment Candidates (CV)**, klik ikon **View** (biru) pada kolom **Action**.
2. Halaman detail menampilkan **Candidate Number**, nama, email, dan badge **Global Status** (misalnya **Available**, **In Process**, **Hired**, **Blacklisted**).
3. Baca kartu **Candidate Information**, **Address**, **Skills & Competencies**, **Previous Companies**, dan **Recruitment Sessions** (daftar sesi yang sudah menghubungkan kandidat ke FPTK/MPP).
4. Contoh di bawah: kandidat berstatus **Available** yang **belum** dimasukkan ke FPTK/MPP — bagian **Recruitment Sessions** masih kosong (_No recruitment sessions found for this candidate_) dan tombol **Apply to FPTK** tersedia untuk memulai proses rekrutmen.

<p align="center" id="recruitment-candidates-detail-available">
    <img
        src="images/recruitment-candidates-detail-available.png"
        alt="Detail kandidat Available Candidate Information Address Skills Recruitment Sessions kosong Apply to FPTK Back to List Edit Download CV Blacklist Delete Print Statistics"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 5.3 — Detail kandidat <strong>Available</strong> di bank CV: belum ada sesi rekrutmen, siap dihubungkan ke FPTK lewat <strong>Apply to FPTK</strong></em>
</p>

5. Contoh berikut: kandidat berstatus **In Process** — sudah dimasukkan ke FPTK/MPP lewat **Recruitment Session**. Badge **In Process** muncul di header; kartu **Recruitment Sessions** menampilkan tabel dengan **Session Number**, **FPTK/MPP No.**, **Position**, **Department**, **Status**, **Applied Date**, dan tombol **View** untuk membuka timeline sesi. Tombol **Apply to FPTK** **tidak** tampil karena kandidat sedang dalam proses rekrutmen.

<p align="center" id="recruitment-candidates-detail-in-process">
    <img
        src="images/recruitment-candidates-detail-in-process.png"
        alt="Detail kandidat In Process Recruitment Sessions Session Number FPTK MPP No Position Department Status Applied Date View Statistics Applications"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 5.4 — Detail kandidat <strong>In Process</strong>: sudah terhubung ke FPTK/MPP (contoh nomor MPP), dengan daftar <strong>Recruitment Sessions</strong></em>
</p>

**Aksi (panel kanan, sesuai status dan hak akses)**

| Tombol                    | Fungsi                                                                                                                                                                                                 |
| :------------------------ | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Back to List**          | Kembali ke daftar bank CV.                                                                                                                                                                             |
| **Edit**                  | Ubah data kandidat.                                                                                                                                                                                    |
| **Download CV**           | Unduh lampiran CV kandidat.                                                                                                                                                                            |
| **Apply to FPTK**         | Modal **Apply to FPTK**: pilih FPTK **Approved** yang masih membuka slot; sistem membuat **Recruitment Session** baru. Tersedia untuk kandidat **Available** (juga di kartu **Recruitment Sessions**). |
| **Reuse on FPTK**         | Modal **Reuse Candidate on FPTK**: pilih **session sumber** (FPTK lama), **FPTK target**, dan mode proses. Tersedia bila ada sesi yang bisa dilanjutkan (termasuk **Hired**) dan FPTK **Approved** yang belum pernah dilamar kandidat ini. |
| **Blacklist**             | Modal **Blacklist Candidate** dengan **Blacklist Reason** wajib; kandidat tidak dapat dilamar ke FPTK/MPP baru.                                                                                        |
| **Remove from Blacklist** | Muncul jika kandidat sudah **Blacklisted**; mengembalikan kandidat ke pool.                                                                                                                            |

#### Reuse on FPTK (lanjutkan kandidat antar FPTK)

Gunakan bila FPTK lama sudah terpenuhi/ditutup, atau kandidat **Hired** (misalnya magang) akan diproses lagi ke FPTK karyawan, tanpa input ulang data kandidat.

**Langkah-langkah**

1. Buka detail kandidat di **Candidates (CV)** (atau ikon **Reuse** di kolom Action daftar sesi FPTK).
2. Klik **Reuse on FPTK**.
3. Pilih **Source Session** (sesi FPTK sebelumnya — **Cancelled** / **Rejected** / **In Process** / **Hired**).
4. Pilih **Target FPTK** (**Approved**, belum pernah dilamar kandidat ini).
5. Pilih mode:
   - **Salin proses sebelumnya** — tahap yang sudah lulus dan **valid** di alur FPTK target disalin; **Progress Summary** dihitung ulang. Untuk magang/harian → FPTK reguler: **MCU & Hiring** tersalin; tahap awal (CV Review, Psikotes, dll.) tetap kosong — isi lewat **Transition Stage**.
   - **Mulai dari awal** — session baru mulai dari tahap awal FPTK target (CV Review atau MCU).
6. Klik **Continue on FPTK**.

**Hasil**

- Session baru di FPTK target berstatus **In Process**, dengan jejak **Continued From** ke session lama.
- Session sumber non-hired menjadi **Forwarded** (bukan cancelled); sumber **Hired** **tetap Hired** (histori magang tidak diubah).
- Kartu **Summary** di hub FPTK menyesuaikan; progress session baru mencerminkan tahap yang tersalin.

**Contoh pemakaian**

- **Magang → karyawan:** salin MCU/Hiring → di timeline FPTK baru buka **Transition Stage** → isi CV Review / Psikotes / dll. → lanjut alur reguler.
- **Reguler → reguler (beda site/FPTK):** mis. FPTK site **017C** closing, kebutuhan pindah ke FPTK **022** yang sudah **Approved** & masih ada slot → **Reuse** (salin proses atau mulai dari awal). Histori di 017C tetap; proses hire di 022 terpisah. Target harus sudah bisa menerima aplikasi — jangan close sumber sebelum FPTK tujuan siap jika kandidat masih perlu dialihkan.

**Pintasan dari daftar:** ikon plus biru pada kolom **Action** (kandidat **Available** / **Hired**) membuka alur **Apply to FPTK**.

Untuk MPP, kandidat dari bank CV juga dapat dimasukkan lewat **Add Candidate** pada detail **MPP Details** (bukan dari halaman detail kandidat).

**Catatan:** Bank CV bukan dokumen rekrutmen tersendiri — kandidat baru masuk proses hanya setelah dihubungkan ke FPTK/MPP lewat **Recruitment Session**. Kandidat **Blacklisted** tidak dapat di-reuse. Kandidat **Hired** boleh di-reuse ke FPTK lain. **Global Status** berubah ke **In Process** saat masuk sesi baru. Saat FPTK terpenuhi (**fulfilled**) atau kedaluwarsa, sisa sesi **In Process** otomatis dibatalkan.

---

## 6. Untuk HR — **Sessions**

Sesi rekrutmen menghubungkan **kandidat** dengan FPTK **Approved** atau baris **MPP Active**. Satu FPTK/MPP dapat memiliki beberapa sesi (beberapa kandidat).

### 6.1 Daftar **Recruitment Sessions**

1. Sidebar **Recruitment Management** → **Sessions** (tombol **Dashboard** di kanan atas kembali ke dashboard rekrutmen).
2. **Filter**: **FPTK/MPP Number**, **Department**, **Project**, **Position**, **Required Date From/To**.
3. Tabel: **No**, **Source** (FPTK atau MPP), **Project**, **FPTK/MPP No.**, **Position**, **Candidate Count**, **Overall Progress**, **Final Status**, **Required Date**, **Action**.
4. Klik **View** pada baris untuk membuka halaman sesi FPTK/MPP (daftar kandidat per permintaan).

<p align="center" id="recruitment-sessions-list">
    <img
        src="images/recruitment-sessions-list.png"
        alt="Recruitment Sessions filter Source FPTK MPP Project FPTK MPP No Position Candidate Count Overall Progress Final Status Hired In Process Required Date Action View Add Dashboard"
        style="max-width: 80%; width: 80%; height: auto;"
    />
<br><em>Gambar 6.1 — Daftar <strong>Recruitment Sessions</strong>: sumber FPTK/MPP, progres, status akhir, dan aksi View/Add</em>
</p>

<br>
<br>

### 6.2 Halaman sesi FPTK/MPP (Approved / Active)

1. Dari daftar **Recruitment Sessions**, klik **View** (atau **Add** untuk langsung menambah kandidat) pada baris FPTK **Approved** atau MPP **Active**.
2. Header menampilkan proyek, nomor **FPTK/MPP**, tanggal, dan badge status (**Approved** untuk FPTK, **Active** untuk MPP).
3. Baca bagian utama halaman:
    - **FPTK Information** / **MPP Detail** — metadata permintaan (department, posisi, quantity, employment type, theory test requirement, dll.).
    - **Recruitment Progress** — ringkasan visual kandidat **Hired**, **In Process**, **Rejected**; catatan tahap yang di-skip (misalnya posisi tanpa **Tes Teori**).
    - **Summary** _(panel kanan)_ — **Total**, **Hired**, **In Process**, **Fill Rate** (%).
    - **Candidate Sessions** — tabel progres per kandidat per tahap (**CV Review**, **Psikotes**, **Interview HR**, **Interview User**, **Offering**, **MCU**, **Hiring & Onboarding**, **Final Status**). FPTK **Internship**/**Daily Worker** hanya menampilkan **MCU** dan **Hiring & Onboarding**.

**Quick Actions (panel kanan)**

| Tombol               | Fungsi                                                                                                                                              |
| :------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Add Candidate**    | Modal **Add Candidate to FPTK** / **MPP Detail**: cari kandidat di bank CV (**Search Candidate/CV**), pilih **Select**, konfirmasi penambahan sesi. |
| **View Dashboard**   | Kembali ke **Recruitment Dashboard**.                                                                                                               |
| **Back to Sessions** | Kembali ke daftar **Recruitment Sessions**.                                                                                                         |
| **Close Request**    | _(FPTK **Approved** saja, izin hold)_ Membuka form close dengan alasan dan catatan, sama seperti [§3.5](#fptk-close-reopen). **Tidak tersedia** jika FPTK induk **On Hold** — **Unhold** terlebih dahulu. |

**FPTK/MPP On Hold**

Jika permintaan induk sedang **On Hold**, header sesi menampilkan status **On Hold** / pesan freeze. **Add Candidate**, penilaian tahap, **Transition Stage**, dan **Close Request** dinonaktifkan atau ditolak hingga HR melakukan **Unhold** pada detail FPTK/MPP (lihat [§3.4](#fptk-hold-unhold)).

**Aksi pada tabel Candidate Sessions**

| Tombol     | Fungsi                                                                 |
| :--------- | :--------------------------------------------------------------------- |
| **View**   | Membuka **Recruitment Timeline** sesi kandidat (lihat §**6.3**).       |
| **Delete** | Menghapus sesi kandidat dari permintaan (sesuai hak akses dan status). |

<p align="center" id="recruitment-sessions-fptk-approved">
    <img
        src="images/recruitment-sessions-fptk-approved.png"
        alt="Halaman sesi FPTK Approved 0005 HCS-000H FPTK VIII 2025 Accounting Major Supervisor FPTK Information Theory Test Not Required Recruitment Progress Candidate Sessions Eka Sari CV Review In Process Quick Actions Summary"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 6.2 — Halaman sesi FPTK <strong>Approved</strong>: <strong>FPTK Information</strong>, catatan skip <strong>Tes Teori</strong>, <strong>Recruitment Progress</strong>, <strong>Candidate Sessions</strong> (Eka Sari), <strong>Summary</strong>, dan <strong>Quick Actions</strong></em>
</p>

### 6.3 Detail sesi per kandidat (_Recruitment Timeline_)

Klik **View** pada baris kandidat (dari tabel sesi FPTK/MPP atau **Recent Sessions**). Header menampilkan nama kandidat, proyek, badge **Final Status** (**In Process**, **Hired**, **Rejected**, dll.).

**Recruitment Timeline** — urutan tahap dengan indikator warna (abu = belum, kuning = berjalan, hijau = lulus, merah = gagal). Tahap aktif dapat dibuka untuk input penilaian (ikon/edit pada tahap yang **unlocked**).

| Tahap (UI)              | Ringkasan                                                                                                                                                                                                                                         |
| :---------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **CV Review**           | Keputusan **Recommended** / **Not Recommended** + **Review Date**, **Notes**.                                                                                                                                                                     |
| **Psikotes**            | Skor **Psikotes Online** dan **Psikotes Offline**; kriteria layar: ≥ 40 lanjut, &lt; 40 tidak direkomendasikan.                                                                                                                                   |
| **Tes Teori**           | Hanya jika FPTK mencentang tes teori atau posisi mekanik; skor dan keputusan lulus/gagal.                                                                                                                                                         |
| **Interview**           | Sub-tipe **HR Interview**, **User Interview**, **Trainer Interview** (pilih **Interview Type**); keputusan per wawancara; semua wajib selesai sebelum lanjut.                                                                                     |
| **Offering**            | **Offering Letter Number** (selector surat), keputusan offering (**Accepted** / **Rejected**).                                                                                                                                                    |
| **MCU**                 | **Fit to Work**, **Unfit**, atau **Follow Up** + **Review Date**, **Notes**.                                                                                                                                                                      |
| **Hiring & Onboarding** | Formulir gabungan **Personal Data** / **Existing Employee**, **Administration Data**, dan **Agreement** (judul modal di layar: **Hire Stage**). **Submit Hire** menyelesaikan rekrutmen; registrasi ke **Employee Management** bersifat opsional. |

**Pengecualian alur**

| Kondisi                                                    | Tahap yang dijalankan                                              |
| :--------------------------------------------------------- | :----------------------------------------------------------------- |
| **Employment Type** = **Internship** atau **Daily Worker** | Hanya **MCU** dan **Hiring & Onboarding** (proses disederhanakan). |
| Posisi **tanpa Tes Teori**                                 | Tahap **Tes Teori** dilewati; progress disesuaikan.                |

<p align="center" id="recruitment-session-timeline">
    <img
        src="images/recruitment-session-candidate-timeline.png"
        alt="Recruitment Timeline sesi kandidat Eka Sari In Process HO Balikpapan: timeline CV Review Psikotes Interview Offering MCU Hiring Onboarding Session Information FPTK Quick Actions Back to Session Transition Stage Progress Summary"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 6.3 — <strong>Recruitment Timeline</strong> sesi kandidat <strong>In Process</strong>: timeline tahap, <strong>Session Information</strong>/FPTK, <strong>Quick Actions</strong>, dan <strong>Progress Summary</strong></em>
</p>

**Quick Actions (panel kanan)**

| Tombol               | Fungsi                                                                                                                                                                                                |
| :------------------- | :---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Back to Session**  | Kembali ke halaman sesi FPTK/MPP (daftar **Candidate Sessions** per permintaan).                                                                                                                      |
| **Transition Stage** | Memindahkan sesi kandidat ke **tahap rekrutmen lain** secara manual. Hanya tampil jika akun Anda memiliki izin mengubah tahap sesi (**recruitment-sessions.edit-stages**). Lihat penjelasan di bawah. |

#### Tombol **Transition Stage**

Gunakan **Transition Stage** bila HR perlu **memindahkan posisi tahap** sesi kandidat tanpa menunggu alur penilaian otomatis — misalnya koreksi administratif, penyesuaian alur khusus, atau pemulihan setelah kesalahan input. Tombol ini **bukan** pengganti pengisian modal penilaian; setelah pindah tahap, HR tetap mengisi assessment di tahap yang aktif bila diperlukan.

**Langkah-langkah**

1. Di halaman **Recruitment Timeline** sesi kandidat, panel **Quick Actions** → klik **Transition Stage**.
2. Modal **Transition Stage** menampilkan **Current Stage** (tahap saat ini).
3. Pilih **Target Stage** — daftar tahap yang valid untuk sesi ini (mengikuti jenis FPTK/MPP; tahap saat ini tidak muncul di daftar). Contoh label: **CV Review**, **Psikotes**, **Interview**, **Offering**, **MCU**, **Hiring & Onboarding**.
4. Isi **Reason for Transition** (wajib) — alasan perpindahan; sistem **mencatat** teks ini untuk audit.
5. _(Opsional)_ Centang **Force Transition (bypass validation rules)** hanya jika Anda sengaja perlu **melewati aturan validasi** normal (misalnya melewati tahap yang assessment-nya gagal). Gunakan dengan hati-hati.
6. Baca peringatan kuning bila muncul (transisi **mundur** atau **melompati** satu/lebih tahap).
7. Klik **Transition Stage** di modal → konfirmasi _Transition to selected stage? This will update the recruitment progress._ → proses selesai.

<p align="center" id="recruitment-session-transition-stage">
    <img
        src="images/recruitment-session-transition-stage.png"
        alt="Modal Transition Stage Current Stage CV Review Target Stage Reason for Transition Force Transition bypass validation rules Cancel Transition Stage"
        style="max-width: 50%; width: 50%; height: auto;"
    />
<br><em>Gambar 6.3b — Modal <strong>Transition Stage</strong>: <strong>Current Stage</strong>, <strong>Target Stage</strong>, <strong>Reason for Transition</strong>, opsi <strong>Force Transition</strong>, dan tombol aksi</em>
</p>

**Apa yang berubah setelah transisi berhasil**

- **Current Stage** pindah ke **Target Stage** yang dipilih.
- **Stage Status** kembali **Pending** (tahap baru menunggu penilaian/input).
- **Overall Progress** dan ringkasan di **Progress Summary** disesuaikan.
- Pesan sukses di layar menyebut tahap asal dan tujuan.

**Aturan validasi (tanpa Force Transition)**

| Arah transisi                                  | Perilaku umum                                                                                                                          |
| :--------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------- |
| **Maju** (ke tahap berikutnya atau lebih jauh) | Diizinkan.                                                                                                                             |
| **Mundur** (ke tahap sebelumnya)               | Diizinkan **kecuali** ada tahap di antara yang assessment-nya **gagal** (mis. **Not Recommended**, psikotes gagal) — transisi ditolak. |
| **Ke tahap yang sama**                         | Ditolak.                                                                                                                               |

Daftar **Target Stage** mengikuti alur sesi: FPTK **Internship**/**Daily Worker** hanya **MCU** dan **Hiring & Onboarding**; posisi tanpa tes teori tidak menampilkan **Tes Teori** (selaras §**6.3** _Pengecualian alur_).

<br>

### 6.4 Mengisi penilaian per tahap (modal)

Setiap tahap aktif pada **Recruitment Timeline** membuka modal khusus. Pola umum:

1. Klik tahap yang **unlocked** (ikon/edit) pada timeline atau baris tahap di tabel **Assessments**.
2. Isi field wajib (bertanda merah / asterisk).
3. Pilih keputusan atau skor sesuai tahap (**Recommended**, **Pass**, **Accepted**, **Fit to Work**, dll.).
4. Klik **Submit Decision** / **Submit Assessment** / **Submit Offering** — konfirmasi _You cannot edit after submission_.
5. Jika lulus, **current stage** berpindah ke tahap berikutnya; jika gagal, **Final Status** dapat menjadi **Rejected**.

Tahap yang muncul mengikuti jenis posisi (misalnya **Tes Teori** dan **Trainer Interview** hanya untuk posisi mekanik/teknis; **Internship**/**Daily Worker** hanya **MCU** dan **Hiring & Onboarding** — lihat tabel pengecualian di §**6.3**).

#### Modal **CV Review** (_Choose Your Decision_)

- **CV Review Decision** — **Recommended** atau **Not Recommended**.
- **Review Date**, **Notes** (wajib).
- **Submit Decision** aktif setelah keputusan dipilih.

<p align="center" id="recruitment-session-modal-cv-review">
    <img
        src="images/recruitment-session-modal-cv-review.png"
        alt="Modal CV Review Choose Your Decision CV Review Decision Recommended Not Recommended Review Date Notes Submit Decision Cancel"
        style="max-width: 50%; width: 50%; height: auto;"
    />
<br><em>Gambar 6.4a — Modal <strong>CV Review</strong> (<strong>Choose Your Decision</strong>): keputusan Recommended/Not Recommended, <strong>Review Date</strong>, <strong>Notes</strong>, dan tombol <strong>Submit Decision</strong></em>
</p>

#### Modal **Psikotes** (_Psikotes Assessment_)

- **Psikotes Online** — **Rata-rata Hasil** (kriteria ≥ 40 lanjut, &lt; 40 tidak direkomendasikan).
- **Psikotes Offline** — skor **TIU** (kriteria ≥ 8 lanjut, &lt; 8 kurang).
- **Review Date** (wajib), **Catatan** (opsional).
- **Submit Assessment**.

<p align="center" id="recruitment-session-modal-psikotes">
    <img
        src="images/recruitment-session-modal-psikotes.png"
        alt="Modal Psikotes Assessment Psikotes Online Rata-rata Hasil Psikotes Offline Skor TIU Review Date Catatan Submit Assessment Close"
        style="max-width: 70%; width: 70%; height: auto;"
    />
<br><em>Gambar 6.4b — Modal <strong>Psikotes Assessment</strong>: skor <strong>Psikotes Online</strong> dan <strong>Psikotes Offline</strong> (TIU), kriteria kelulusan, <strong>Review Date</strong>, <strong>Catatan</strong>, dan <strong>Submit Assessment</strong></em>
</p>

#### Modal **Tes Teori** (_Tes Teori Assessment_)

Hanya untuk posisi yang memerlukan tes teori.

- Petunjuk kategori skor (Mechanic Senior/Advance/Mechanic/Helper/Belum Kompeten).
- **Skor Tes Teori**, **Review Date** (wajib), **Catatan** (opsional).
- **Submit Assessment**.

<p align="center" id="recruitment-session-modal-tes-teori">
    <img
        src="images/recruitment-session-modal-tes-teori.png"
        alt="Modal Tes Teori Assessment Skor Tes Teori Review Date Catatan Submit Assessment"
        style="max-width: 70%; width: 70%; height: auto;"
    />
<br><em>Gambar 6.4c — Modal <strong>Tes Teori Assessment</strong>: petunjuk <strong>Kategori Berdasarkan Skor</strong> (Mechanic Senior/Advance/Mechanic/Helper Mechanic/Belum Kompeten), <strong>Skor Tes Teori</strong>, <strong>Review Date</strong> (wajib), <strong>Catatan</strong> (opsional), dan <strong>Submit Assessment</strong></em>
</p>

#### Modal **Interview** (_Choose Your Decision_)

- **Interview Type** — **HR Interview**, **User Interview**, **Trainer Interview** (tipe yang sudah selesai disabled).
- Ringkasan status wawancara yang sudah diisi (jika ada).
- **Interview Decision** — **Recommended** atau **Not Recommended**.
- **Notes**, **Review Date** (wajib).
- Ulangi pengisian untuk setiap tipe wawancara yang diwajibkan posisi tersebut.

<p align="center" id="recruitment-session-modal-interview">
    <img
        src="images/recruitment-session-modal-interview.png"
        alt="Modal Interview Choose Your Decision Interview Type Select Interview Type Interview Decision Recommended Not Recommended Notes Review Date Submit Decision Cancel"
        style="max-width: 50%; width: 50%; height: auto;"
    />
<br><em>Gambar 6.4d — Modal <strong>Interview</strong> (<strong>Choose Your Decision</strong>): <strong>Interview Type</strong>, keputusan Recommended/Not Recommended, <strong>Notes</strong>, <strong>Review Date</strong>, dan <strong>Submit Decision</strong></em>
</p>

#### Modal **Offering** (_Offering Stage_)

- **Offering Letter Number** — pilih nomor surat lewat selector (**Letter Administration**); nomor offering terisi otomatis.
- **Offering Decision** — **Accepted** atau **Rejected**.
- **Notes** (opsional), **Review Date** (wajib).
- **Submit Offering**.

<p align="center" id="recruitment-session-modal-offering">
    <img
        src="images/recruitment-session-modal-offering.png"
        alt="Modal Offering Stage Letter Number Select Offering Letter Number Refresh List Create New Offering Decision Accepted Rejected Notes Review Date Submit Offering Close"
        style="max-width: 50%; width: 50%; height: auto;"
    />
<br><em>Gambar 6.4e — Modal <strong>Offering Stage</strong>: pemilihan <strong>Letter Number</strong>, keputusan Accepted/Rejected, <strong>Notes</strong>, <strong>Review Date</strong>, dan <strong>Submit Offering</strong></em>
</p>

#### Modal **MCU** (_Medical Check Up Assessment_)

- **MCU Result** — **Fit to Work**, **Unfit**, atau **Follow Up**.
- **Notes** (opsional), **Review Date** (wajib).
- **Submit Assessment**.

<p align="center" id="recruitment-session-modal-mcu">
    <img
        src="images/recruitment-session-modal-mcu.png"
        alt="Modal Medical Check Up Assessment MCU Result Fit to Work Unfit Follow Up Notes Review Date Submit Assessment Close"
        style="max-width: 50%; width: 50%; height: auto;"
    />
<br><em>Gambar 6.4f — Modal <strong>Medical Check Up Assessment</strong>: <strong>MCU Result</strong> (Fit to Work/Unfit/Follow Up), <strong>Notes</strong>, <strong>Review Date</strong>, dan <strong>Submit Assessment</strong></em>
</p>

#### Modal **Hiring & Onboarding** (_Hire Stage_)

Tahap **Hiring & Onboarding** menyelesaikan rekrutmen kandidat melalui modal **Hire Stage**.

**Langkah-langkah:**

1. Pada **Recruitment Timeline**, klik tahap **Hiring & Onboarding**.
2. (Opsional) Centang **Register to Employee Management** jika ingin sekaligus mendaftarkan atau menautkan karyawan ke **Employee Management** — lihat §**Registrasi karyawan (opsional)** di bawah.
3. Isi bagian **Agreement**:
    - Pilih **Letter Number** dari dropdown (**Refresh List** / **Create New** jika perlu); nilai **Letter Number** di bawah terisi otomatis.
    - **Agreement Type** terpilih otomatis sesuai **Employment Type** FPTK (misalnya **PKWT**, **PKWTT**, **Intern**, **Daily**).
4. Isi **Notes** (opsional) dan **Review Date** (wajib).
5. Klik tombol submit di footer modal — label tombol mengikuti opsi registrasi (lihat tabel di bawah).
6. Konfirmasi dialog; sesi ditandai **Hired** dan kuota FPTK/MPP diperbarui.

**Field wajib (selalu ditampilkan):**

- **Agreement** — **Letter Number** (selector surat), **Agreement Type** (otomatis dari FPTK).
- **Notes** (opsional).
- **Review Date** (wajib).

**Registrasi karyawan (opsional):**

- Checkbox **Register to Employee Management** — jika tidak dicentang, rekrutmen tetap selesai (**Hired**) tanpa membuat atau menautkan record karyawan.
- Jika dicentang, pilih **Registration Type**:
    - **New Employee** — isi **Personal Data** dan **Administration Data** untuk karyawan baru.
    - **Existing Employee** — cari karyawan yang sudah ada (nama / NIK / KTP); ringkasan read-only personal + administration dari **Employee Management**; tidak ada form **Administration Data** tambahan dan tidak ada perubahan record administration.

| Kondisi                                        | Label tombol submit (modal **Hire Stage**) |
| :--------------------------------------------- | :----------------------------------------- |
| Checkbox tidak dicentang                       | **Submit Hire**                            |
| Checkbox dicentang, mode **New Employee**      | **Submit Hire & Register Employee**        |
| Checkbox dicentang, mode **Existing Employee** | **Submit Hire & Link Employee**            |

**Status karyawan setelah Hired:**

- Karyawan sudah ditautkan — badge **Hired** dan tombol **View Employee** (halaman detail karyawan).
- Belum ditautkan — badge **Employee not registered** dan tombol **Register Employee** (modal pasca-hire dengan opsi **New Employee** / **Existing Employee**; tombol **Register Employee** atau **Update Hiring Session**).

**Field tambahan saat registrasi diaktifkan (mode New Employee):**

- **Personal Data** — **Fullname**, **Identity Card No**, **Place/Date of Birth**, **Religion**, **Gender**, **Marital Status**, **Phone**, **Address**, **Email**.
- **Administration Data** — **NIK**, **Date of Hire**, **Place of Hire (POH)**, **Class**, **Position**, **Department** (otomatis dari posisi), **Project**, **Grade**, **Level**, **FPTK No** (otomatis), **FOC** (wajib untuk PKWT).

<p align="center" id="recruitment-session-modal-hire">
    <img
        src="images/recruitment-session-modal-hire-stage.png"
        alt="Modal Hire Stage banner Info Register to Employee Management checkbox Agreement Letter Number PKWT Agreement Type Notes Review Date Submit Hire Close"
        style="max-width: 60%; width: 60%; height: auto;"
    />
<br><em>Gambar 6.4g — Modal <strong>Hiring &amp; Onboarding</strong> (<strong>Hire Stage</strong>): banner <strong>Info</strong>, checkbox opsional <strong>Register to Employee Management</strong>, bagian <strong>Agreement</strong> (<strong>Letter Number</strong>, <strong>Agreement Type</strong>), <strong>Notes</strong>, <strong>Review Date</strong>, dan tombol <strong>Submit Hire</strong></em>
<br><br>
    <img
        src="images/recruitment-session-modal-hire-personal-data.png"
        alt="Modal Hire Stage Registration Type New Employee Personal Data Fullname Identity Card Religion Gender"
        style="max-width: 60%; width: 60%; height: auto;"
    />
<br><em>Gambar 6.4g (1) — <strong>Registration Type</strong> dan bagian <strong>Personal Data</strong> (muncul jika checkbox registrasi dicentang, mode <strong>New Employee</strong>)</em>
<br><br>
    <img
        src="images/recruitment-session-modal-hire-administration.png"
        alt="Modal Hire Stage Administration Data NIK Date of Hire POH Class Position Department Project Grade Level FPTK No"
        style="max-width: 60%; width: 60%; height: auto;"
    />
<br><em>Gambar 6.4g (2) — Bagian <strong>Administration Data</strong> (mode <strong>New Employee</strong>): <strong>NIK</strong>, <strong>Date of Hire</strong>, <strong>POH</strong>, <strong>Class</strong>, <strong>Position</strong>, <strong>Department</strong>, <strong>Project</strong>, <strong>Grade</strong>, <strong>Level</strong>, <strong>FPTK No</strong></em>
<br><br>
    <img
        src="images/recruitment-session-modal-hire-agreement.png"
        alt="Modal Hire Stage Agreement Letter Number PKWT Agreement Type Notes Review Date Submit Hire"
        style="max-width: 60%; width: 60%; height: auto;"
    />
<br><em>Gambar 6.4g (3) — Cuplikan bagian <strong>Agreement</strong> dengan selector <strong>Letter Number</strong> dan <strong>Submit Hire</strong> (varian tanpa registrasi karyawan)</em>
</p>

---

## 7. Untuk HR — **Reports**

Buka **HERO SECTION** → **Recruitment Management** → **Reports**. Judul: **Recruitment Reports**. Setiap kartu memiliki tombol **View Report**:

| Laporan                              | Isi singkat                                                |
| :----------------------------------- | :--------------------------------------------------------- |
| **Recruitment Funnel by Stage**      | Progres kandidat per tahap; filter tanggal; ekspor Excel.  |
| **Request Aging & SLA**              | Lama proses FPTK, durasi tiap approver, kepatuhan SLA; **Hold Days** tampil terpisah. **Days Open**, **Days to Approve**, **Approval Timeline**, dan SLA tidak menghitung waktu **On Hold**. Status SLA **On Hold** saat FPTK sedang ditahan. Export Excel memakai kolom yang sama; tiap langkah **Approval Timeline** tampil di baris terpisah, dan **Hold Days** 0 tetap tertulis 0. |
| **Time-to-Hire Analysis**            | Hari dari pembuatan permintaan hingga onboarding kandidat; **hold days** dikurangkan dari perhitungan. |
| **Offer Acceptance Rate**            | Tingkat penerimaan offering per departemen/posisi.         |
| **Interview & Assessment Analytics** | Hasil assessment kandidat yang lulus **CV Review**.        |
| **Stale Candidates Report**          | Kandidat tanpa aktivitas/progres terbaru; sesi dengan parent **On Hold** ditandai status **On Hold**, bukan **Stale**.                  |

<p align="center" id="recruitment-reports-index">
    <img
        src="images/recruitment-reports-index.png"
        alt="Recruitment Reports: kartu Recruitment Funnel Request Aging Time-to-Hire Offer Acceptance Rate Interview Assessment Analytics Stale Candidates dengan tombol View Report"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 7.1 — Halaman <strong>Reports</strong> (<strong>HR Analytics &amp; Reports</strong>): enam kartu laporan — <strong>Recruitment Funnel by Stage</strong>, <strong>Request Aging &amp; SLA</strong>, <strong>Time-to-Hire Analysis</strong>, <strong>Offer Acceptance Rate</strong>, <strong>Interview &amp; Assessment Analytics</strong>, dan <strong>Stale Candidates Report</strong> — masing-masing dengan tombol <strong>View Report</strong></em>
</p>

Pada masing-masing laporan, gunakan filter yang tersedia di layar lalu **Export** / **View Report** sesuai label tombol.

---

<a id="section-8-my-recruitment-request"></a>

## 8. My Recruitment Request

**My Recruitment Request** digunakan untuk mengajukan **FPTK** (_Formulir Permintaan Tenaga Kerja_) — dokumen resmi permintaan rekrutmen karyawan baru. Nomor FPTK resmi akan ditetapkan oleh HR setelah konfirmasi.

**Navigasi:** **My Features** → **My Recruitment Request**

**Catatan:** Halaman ini menampilkan permintaan rekrutmen yang relevan dengan proyek dan departemen Anda.

### Langkah-langkah — Daftar & Filter Permintaan Rekrutmen

Dari sidebar **My Features**, buka **My Recruitment Request**. Halaman **My Recruitment Requests** menampilkan breadcrumb (misalnya **My Dashboard / My Recruitment Request**), judul bagian yang dapat menampilkan permintaan Anda (misalnya dengan nama pengguna), ringkasan filter aktif bila ada (proyek atau departemen yang dipilih), tombol **+ Add**, bilah **Filter**, dan tabel dengan kolom seperti **No**, **FPTK Number**, **Position**, **Department**, **Project**, **Request By**, **Status**, **Requested At**, dan **Actions**. Pada **Actions**, baris berstatus **Draft** biasanya menampilkan **View** dan **Edit**; setelah diajukan (misalnya **Submitted**), umumnya hanya **View** yang tersedia — kombinasi mengikuti status dan hak akses.

<p align="center" id="my-recruitment-requests-list">
    <img
        src="images/my-recruitment-requests-list.png"
        alt="My Recruitment Requests breadcrumb Add Filter tabel FPTK Number Position Department Project Request By Status Requested At Actions View Edit"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 8.1 — Daftar My Recruitment Requests</em>
</p>

Tombol **Add** membuka form FPTK baru.

**Filter** tersedia:

- **Status** — Draft, Acknowledged, PM Approved, Approved, Rejected, Cancelled.

### Langkah-langkah — Membuat Permintaan Rekrutmen Baru

Klik **Add**. Halaman **Create My Recruitment Request (FPTK)** terbuka (breadcrumb **Home / My Recruitment Requests / Add New**). Banner informasi menjelaskan bahwa permintaan akan dikirim ke HR dan **nomor FPTK resmi ditetapkan HR setelah konfirmasi**.

**1. FPTK Information**

- **Request Number** — hanya baca; nomor sementara berformat **REQxxxxx** sampai HR menetapkan nomor resmi.
- **Request Date** — tanggal pengajuan; biasanya terisi otomatis dan tidak dapat diubah di layar ini.
- **Department**, **Project**, **Position**, **Level** — wajib dipilih dari dropdown.
- **Job Description** — wajib; uraian tugas dan tanggung jawab posisi.

**2. Request Details**

- **Required Quantity** — jumlah orang yang dibutuhkan (minimal 1).
- **Required Date** — tanggal di mana tenaga kerja diharapkan tersedia.
- **Request Reason** — pilih alasan permintaan dari daftar (misalnya penggantian, tambahan workplan, dll.). Jika layar Anda menampilkan opsi **Other**, isi juga field alasan tambahan yang diminta.
- **Employment Type** — jenis kontrak (misalnya **PKWTT**, **PKWT**, harian, magang) sesuai pilihan di form.

**3. Requirements**

- **Gender** dan **Marital Status** — wajib.
- **Min Age** dan **Max Age** — opsional; pastikan nilai minimum tidak lebih besar dari maksimum jika keduanya diisi.
- **Education**, **Required Skills**, **Required Experience** — pelengkap sesuai kebutuhan posisi.

**4. Additional Requirements** _(panel kanan)_

Isi **Physical Requirements**, **Mental Requirements**, dan **Other Requirements** bila relevan. Centang **Posisi ini memerlukan Tes Teori** jika posisi membutuhkan kompetensi teknis atau tes teori sesuai kebijakan Anda.

**5. Selesai**

- **Submit to HR** — menyimpan permintaan sebagai **Draft** dengan nomor **REQxxxxx**; Anda dapat mengubahnya kemudian dan mengajukan untuk approval melalui alur edit/detail sesuai pesan sukses di layar dan tombol yang tersedia setelah data tersimpan.
- **Cancel** — kembali ke [daftar](#my-recruitment-requests-list) tanpa menyimpan.

<p align="center" id="my-recruitment-create">
    <img
        src="images/my-recruitment-request-create-fptk.png"
        alt="Create My Recruitment Request FPTK breadcrumb Add New banner HR FPTK Information Request Details Requirements Additional Requirements Submit to HR Cancel"
        style="max-width: 85%; width: 85%; height: auto;"
    />
<br><em>Gambar 8.2 — Create My Recruitment Request (FPTK)</em>
</p>

<a id="my-recruitment-request-detail"></a>

### Detail permintaan (Draft / belum direview HR)

Pada [daftar](#my-recruitment-requests-list), klik **View** pada baris yang ingin dibuka.

Selama permintaan masih **Draft** dan **belum direview atau ditindaklanjuti oleh HR** seperti penetapan nomor surat resmi, nomor di header biasanya tetap berformat **REQxxxxx** — itu adalah **nomor sementara** dari pengajuan mandiri. **Nomor FPTK resmi** (polanya mengikuti penomoran perusahaan, misalnya **xxxx/HCS-[kode proyek]/FPTK/bulan/tahun**) diberikan oleh **HR setelah konfirmasi**, sebagaimana dijelaskan di banner form pembuatan.

Badge **Draft** pada judul menandakan Anda masih dapat menyunting data. Halaman detail menampilkan ringkasan **FPTK Information** (termasuk **Requested By** dan **Requested On**), **Job Description & Requirements**, serta tabel **Recruitment Sessions** bila sudah ada kandidat.

<p align="center" id="my-recruitment-detail-draft">
    <img
        src="images/my-recruitment-request-detail-draft.png"
        alt="Detail permintaan FPTK Draft REQ00001 FPTK Information Job Description Requirements Requested By Back to List Edit Print FPTK"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 8.3 — Detail permintaan FPTK (Draft)</em>
</p>

**Tombol aksi pada Draft di jalur ini**

- **Back to List** — kembali ke **My Recruitment Requests**.
- **Edit** — membuka form perubahan (**Update Recruitment Request**); perbaiki isi di sini selama masih **Draft** dan sebelum HR mengunci alur pengeditan.
- **Print FPTK** — cetak/preview dokumen di tab baru.

Di halaman detail **My Recruitment Requests**, tombol **Submit for Approval** umumnya **tidak** ditampilkan untuk pengguna personal pada status **Draft**; kelanjutan hingga acknowledgment dan nomor resmi mengikuti prosedur **HR**. Jika layar Anda menampilkan opsi pengajuan lain (misalnya setelah pembaruan sistem), ikuti petunjuk yang muncul.

<a id="my-recruitment-sessions"></a>

### Detail permintaan dan proses rekrutmen (Recruitment Sessions)

Setelah HR memproses pengajuan, nomor berubah dari **REQxxxxx** menjadi **nomor FPTK resmi** (misalnya **xxxx/HCS-[kode proyek]/FPTK/bulan/tahun**). Badge status bisa **Submitted**, **Acknowledged**, **Approved**, atau lainnya — cuplikan di bawah memakai **Approved**.

Detail halaman memuat kartu **FPTK Information** (termasuk pemohon dan tanggal permintaan), **Job Description & Requirements**, serta blok tes teori jika ada. Di jalur personal, **Edit** biasanya hilang setelah bukan draft; **Back to List** dan **Print FPTK** tetap tersedia. Status **On Hold** berarti HR menahan sementara proses — sesi rekrutmen tidak berjalan hingga **Unhold** (Anda tidak melihat tombol hold di **My Recruitment Request**).

<p align="center" id="my-recruitment-detail-approved-sessions">
    <img
        src="images/my-recruitment-request-detail-approved-sessions.png"
        alt="Detail FPTK Approved nomor resmi badge Approved FPTK Information Requested By Job Description Requirements Back to List Print FPTK"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 8.4 — Detail permintaan FPTK (Approved)</em>
</p>

**Recruitment Sessions** menampilkan badge jumlah session dan satu baris per kandidat. Kolom tahap mengikuti employment type: PKWTT/PKWT memakai **CV Review** … **Hiring & Onboarding**; **Internship**/**Daily Worker** hanya **MCU** dan **Hiring & Onboarding**. Simbol sel menandakan selesai, sedang berjalan, atau belum dimulai. Pada halaman detail utuh, kotak **Theory Test Requirement** menjelaskan tes teori atau alur magang/harian yang disederhanakan.

<p align="center" id="my-recruitment-sessions-table">
    <img
        src="images/my-recruitment-recruitment-sessions.png"
        alt="Recruitment Sessions judul badge jumlah tabel No Candidate Name CV Review Psikotes Tes Teori Interview HR User Offering MCU Hire Onboarding Final Status In Process Hired Action View"
        style="max-width: 90%; width: 90%; height: auto;"
    />
<br><em>Gambar 8.5 — Recruitment Sessions</em>
</p>

Untuk pertanyaan tentang tahapan atau keputusan pada seorang kandidat, koordinasikan dengan tim **HR** yang menangani FPTK tersebut.

---

## 9. Kesalahan & bantuan

| Gejala / pesan (contoh)                                                        | Kemungkinan penyebab                                                     | Apa yang bisa dicoba                                                                                                                                                                                   |
| :----------------------------------------------------------------------------- | :----------------------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Please select at least one approver before submitting**                      | **Approver Selection** kosong                                            | Pilih minimal satu approver sebelum **Save & Submit** / **Submit for Approval**.                                                                                                                       |
| **Only draft recruitment requests can be submitted**                           | Status bukan **Draft**                                                   | Buka permintaan **Draft** atau minta HR membuat entri baru.                                                                                                                                            |
| **After submitting, this FPTK cannot be edited anymore**                       | FPTK sudah **Submitted**                                                 | Isi FPTK (department, posisi, dll.) tidak bisa **Edit** lagi; untuk ganti approver pending gunakan **Update Approvers** di kartu **Approval Status** (lihat [bagian 3.3](#mengubah-approver-pending)). |
| **Approver yang sudah disetujui atau ditolak tidak dapat diubah atau dihapus** | Mencoba mengubah/menghapus approver yang sudah **Approved**/**Rejected** | Hanya ubah baris **Pending**; approver terkunci tetap di posisinya.                                                                                                                                    |
| **Approver tidak boleh duplikat**                                              | Approver yang sama dipilih lebih dari sekali                             | Pilih approver berbeda untuk setiap urutan.                                                                                                                                                            |
| Tombol **Update Approvers** tidak tampil                                       | Semua langkah sudah diputuskan atau status bukan **Submitted**           | Normal jika tidak ada langkah **Pending**; selesaikan alur approval atau buat FPTK baru bila perlu.                                                                                                    |
| **FPTK hanya dapat dihapus dalam status draft**                                | Menghapus FPTK non-Draft                                                 | Hanya **Draft** yang bisa **Delete**.                                                                                                                                                                  |
| Tombol tahap sesi tidak aktif / terkunci                                       | Tahap sebelumnya belum selesai atau sesi **Rejected**                    | Selesaikan tahap berurutan; baca **Recruitment Timeline** dan tooltip alasan kunci.                                                                                                                    |
| **Psikotes** &lt; 40 / **Not Recommended**                                     | Kandidat tidak memenuhi kriteria tahap                                   | Sesi berakhir **Rejected**; cari kandidat lain atau evaluasi ulang kebijakan penilaian.                                                                                                                |
| **Apply to FPTK** gagal / FPTK tidak muncul                                    | FPTK belum **Approved**, slot penuh, atau kandidat **Blacklisted**       | Pastikan FPTK disetujui dan masih buka; cek **Global Status** kandidat.                                                                                                                                |
| Menu **Recruitment Management** tidak tampil                                   | Hak akses HR rekrutmen belum diberikan                                   | Hubungi administrator untuk role/permission rekrutmen.                                                                                                                                                 |
| Nomor masih **REQxxxxx**                                                       | HR belum assign **Letter Number**                                        | Tunggu konfirmasi HR atau tanyakan status di **Requests (FPTK)**.                                                                                                                                      |
| Tombol **Hold** tidak tampil pada detail FPTK                         | Status bukan **Submitted**/**Approved**, atau akun tanpa **`recruitment-requests.hold`** | Pastikan status dan permission; hold tidak berlaku untuk **Draft**/**Closed**.                                                                                                                        |
| **FPTK tidak dapat di-hold** / pesan status tidak valid               | FPTK sudah **On Hold** atau status tidak memenuhi syarat                                  | Hanya **Submitted** dan **Approved** yang dapat di-hold sekali dalam satu waktu (satu hold aktif).                                                                                                    |
| **FPTK sedang On Hold** (approval, apply, sesi, close)              | Rekrutmen dibekukan sengaja                                                               | HR **Unhold** di detail FPTK jika penundaan selesai; approver menunggu hingga unhold.                                                                                                                 |
| **Approver tidak dapat diubah** saat On Hold                          | **Update Approvers** diblokir selama hold                                                 | **Unhold** terlebih dahulu, lalu ubah approver pending jika masih **Submitted**.                                                                                                                      |

### Menghubungi administrator

Siapkan **username** (bukan password), waktu kejadian, menu yang dibuka (**Requests (FPTK)**, **Sessions**, **My Recruitment Request**, dll.), **Request Number** / **FPTK Number** / **Candidate Number**, nama kandidat bila relevan, dan cuplikan pesan error di layar. Untuk masalah persetujuan, sebutkan juga apakah dokumen sudah muncul di **My Approvals** approver terkait.

</div>

---
