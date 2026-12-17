<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LetterNumber extends Model
{
    use HasFactory;
    use BelongsToCompany;

    protected $guarded = [];

    protected $dates = ['letter_date', 'start_date', 'end_date', 'used_at'];

    protected $casts = [
        'used_at' => 'datetime',
        'is_active' => 'boolean',
        'letter_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Relationships
    public function category()
    {
        return $this->belongsTo(LetterCategory::class, 'letter_category_id');
    }

    public function subject()
    {
        return $this->belongsTo(LetterSubject::class, 'subject_id');
    }

    public function administration()
    {
        return $this->belongsTo(Administration::class, 'administration_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservedBy()
    {
        return $this->belongsTo(User::class, 'reserved_by');
    }

    public function usedBy()
    {
        return $this->belongsTo(User::class, 'used_by');
    }

    // Integration relationships
    public function officialTravel()
    {
        return $this->hasOne(Officialtravel::class, 'letter_number_id');
    }

    // Dynamic relationship berdasarkan related_document_type
    public function relatedDocument()
    {
        switch ($this->related_document_type) {
            case 'officialtravel':
                return $this->officialTravel();
            case 'room_consumption_request':
                return $this->belongsTo(RoomConsumptionRequest::class, 'related_document_id');
            default:
                return null;
        }
    }

    public function roomConsumptionRequest()
    {
        return $this->belongsTo(RoomConsumptionRequest::class, 'related_document_id');
    }

    /**
     * URL halaman dokumen terkait untuk Integration Information / View Document.
     */
    public function relatedDocumentRoute(): ?string
    {
        if (! $this->related_document_type || ! $this->related_document_id) {
            return null;
        }

        $id = $this->related_document_id;

        return match ($this->related_document_type) {
            'officialtravel' => route('officialtravels.show', $id),
            'recruitment_request' => route('recruitment.requests.show', $id),
            'recruitment_offering', 'recruitment_hiring' => route('recruitment.sessions.candidate', $id),
            'flight_request_issuance' => route('flight-issuances.show', $id),
            'employee_bond' => route('employee-bonds.show', $id),
            'room_consumption_request' => route('room-consumption-requests.show', $id),
            default => null,
        };
    }

    /**
     * Label tombol View … pada kartu Integration Information.
     */
    public function relatedDocumentLinkLabel(): string
    {
        return match ($this->related_document_type) {
            'officialtravel' => 'Official Travel Letter',
            'recruitment_request' => 'Recruitment Request',
            'recruitment_offering' => 'Recruitment Session',
            'recruitment_hiring' => 'Recruitment Session',
            'flight_request_issuance' => 'Letter of Guarantee',
            'employee_bond' => 'Employee Bond',
            'room_consumption_request' => 'Room & Consumption Request',
            default => 'Document',
        };
    }

    // Accessor untuk mendapatkan data employee melalui administration
    public function getEmployeeAttribute()
    {
        return $this->administration ? $this->administration->employee : null;
    }

    public function getNikAttribute()
    {
        return $this->administration ? $this->administration->nik : null;
    }

    public function getEmployeeNameAttribute()
    {
        return $this->administration && $this->administration->employee ?
            $this->administration->employee->fullname : null;
    }

    // Mendapatkan project_code dari administration atau dari field project_code langsung
    public function getEmployeeProjectAttribute()
    {
        if ($this->administration && $this->administration->project) {
            return $this->administration->project->project_code;
        }
        return $this->project_code;
    }

    /**
     * Generate letter number dengan pendekatan yang lebih reliable
     * Menggunakan database sequence untuk menghindari race condition
     * Sequence per category/year/project_id
     */
    public static function composeLetterNumber(string $categoryCode, int $sequence, ?int $companyId = null): string
    {
        // Sequence form is shared. The company code is the label in LOT and LG, not a suffix here.
        return $categoryCode.sprintf('%04d', $sequence);
    }

    public function generateLetterNumberReliable()
    {
        // Pastikan relasi category sudah di-load
        if (! $this->relationLoaded('category')) {
            $this->load('category');
        }

        $category = $this->category;
        if (! $category) {
            throw new \Exception('Letter category not found for ID: '.$this->letter_category_id);
        }

        $year = $this->letter_date instanceof \Carbon\Carbon
            ? $this->letter_date->year
            : (int) date('Y', strtotime((string) $this->letter_date));
        $projectId = $this->project_id;

        return DB::transaction(function () use ($category, $year, $projectId) {
            // Lock rows for this category/year/project so concurrent creates serialize.
            static::where('letter_category_id', $this->letter_category_id)
                ->where('year', $year)
                ->where('project_id', $projectId)
                ->lockForUpdate()
                ->orderBy('sequence_number', 'desc')
                ->first();

            $nextSequence = (int) static::where('letter_category_id', $this->letter_category_id)
                ->where('year', $year)
                ->where('project_id', $projectId)
                ->max('sequence_number') + 1;

            $maxAttempts = 50;
            $attempt = 0;

            while ($attempt < $maxAttempts) {
                $attempt++;

                $this->sequence_number = $nextSequence;
                $this->year = $year;
                $formattedSequence = sprintf('%04d', $nextSequence);
                $this->letter_number = static::composeLetterNumber($category->category_code, $nextSequence, $this->company_id);

                // Match DB unique index: letter_number + year + project_id
                $exists = static::where('letter_number', $this->letter_number)
                    ->where('year', $year)
                    ->where('project_id', $projectId)
                    ->exists();

                if (! $exists) {
                    return true;
                }

                Log::warning('Letter number slot occupied, skipping to next sequence', [
                    'letter_number' => $this->letter_number,
                    'year' => $year,
                    'project_id' => $projectId,
                    'letter_category_id' => $this->letter_category_id,
                    'next_sequence' => $nextSequence,
                ]);

                $nextSequence++;
            }

            throw new \Exception("Failed to generate unique letter number after {$maxAttempts} attempts");
        });
    }

    /**
     * Generate letter number (legacy method - now uses generateLetterNumberReliable)
     */
    public function generateLetterNumber()
    {
        return $this->generateLetterNumberReliable();
    }

    /**
     * Converts a month number to its Roman numeral representation.
     *
     * @param int $month
     * @return string
     */
    private function getRomanMonth($month)
    {
        $map = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII'
        ];
        return $map[(int)$month];
    }

    // Mark nomor sebagai used
    public function markAsUsed($documentType, $documentId, $userId = null)
    {
        $this->update([
            'status' => 'used',
            'related_document_type' => $documentType,
            'related_document_id' => $documentId,
            'used_at' => now(),
            'used_by' => $userId ?? auth()->id(),
        ]);
    }

    // Cancel reserved nomor
    public function cancel()
    {
        $this->update([
            'status' => 'cancelled',
        ]);
    }

    // Scope untuk filter berdasarkan status
    public function scopeReserved($query)
    {
        return $query->where('status', 'reserved');
    }

    public function scopeUsed($query)
    {
        return $query->where('status', 'used');
    }

    public function scopeAvailable($query)
    {
        return $query->whereIn('status', ['reserved']);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('letter_category_id', $categoryId);
    }

    public function scopeByYear($query, $year)
    {
        return $query->where('year', $year);
    }

    /**
     * Get next sequence number dengan cara yang aman untuk menghindari race condition
     * Sequence per category/year/project_id
     *
     * @param int $categoryId
     * @param string|null $year
     * @param int|null $projectId
     * @return int
     */
    public static function getNextSequenceNumberSafe($categoryId, $year = null, $projectId = null)
    {
        $year = $year ?? date('Y');

        return DB::transaction(function () use ($categoryId, $year, $projectId) {
            $category = LetterCategory::find($categoryId);
            if (!$category) {
                throw new \Exception('Letter category not found');
            }

            $query = static::where('letter_category_id', $categoryId)
                ->where('year', $year)
                ->where('project_id', $projectId);

            $lastNumber = $query->lockForUpdate()
                ->orderBy('sequence_number', 'desc')
                ->first();

            return $lastNumber ? $lastNumber->sequence_number + 1 : 1;
        });
    }

    // Get next sequence number for a category/year/project
    public static function getNextSequenceNumber($categoryId, $projectId = null)
    {
        $currentYear = date('Y');
        $lastNumber = static::byCategory($categoryId)
            ->where('year', $currentYear)
            ->where('project_id', $projectId)
            ->orderBy('sequence_number', 'desc')
            ->first();

        return $lastNumber ? $lastNumber->sequence_number + 1 : 1;
    }

    /**
     * Create letter number dengan retry logic untuk menghindari duplicate entry
     *
     * @param array $attributes
     * @return static
     * @throws \Exception
     */
    public static function createWithRetry(array $attributes)
    {
        $maxAttempts = 5;
        $attempt = 0;

        do {
            $attempt++;

            try {
                return static::create($attributes);
            } catch (\Illuminate\Database\QueryException $e) {
                // Cek apakah error adalah duplicate entry
                if ($e->getCode() == 23000 && strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    if ($attempt >= $maxAttempts) {
                        throw new \Exception("Failed to create letter number after {$maxAttempts} attempts due to duplicate entry");
                    }

                    // Tunggu sebentar sebelum retry
                    usleep(300000); // 0.3 detik
                    continue;
                }

                // Jika bukan duplicate entry, throw exception asli
                throw $e;
            }
        } while ($attempt < $maxAttempts);

        throw new \Exception("Failed to create letter number after {$maxAttempts} attempts");
    }

    /**
     * Create or Update letter number berdasarkan ID atau letter_number
     *
     * @param array $attributes
     * @return static
     */
    public static function createOrUpdate(array $attributes)
    {
        // Priority 1: Update by ID if provided
        if (!empty($attributes['id'])) {
            $existingRecord = static::find($attributes['id']);
            if ($existingRecord) {
                $existingRecord->update($attributes);
                return $existingRecord;
            }
        }

        // Priority 2: Update by letter_number if provided (only if year matches)
        if (!empty($attributes['letter_number'])) {
            $query = static::where('letter_number', $attributes['letter_number']);

            // If year is provided, also check year match
            if (!empty($attributes['year'])) {
                $query->where('year', $attributes['year']);
            }

            $existingRecord = $query->first();
            if ($existingRecord) {
                $existingRecord->update($attributes);
                return $existingRecord;
            }
        }

        // Priority 3: Create new record
        return static::create($attributes);
    }

    /**
     * Get estimated next letter number for a category/year/project
     */
    public static function getEstimatedNextNumber($categoryId, $year = null, $projectId = null)
    {
        if (!$year) {
            $year = date('Y');
        }

        try {
            $category = LetterCategory::find($categoryId);
            if (!$category) {
                return null;
            }

            $query = static::where('letter_category_id', $categoryId)
                ->where('year', $year)
                ->where('project_id', $projectId);

            $lastNumber = $query->orderBy('sequence_number', 'desc')->first();
            $nextSequence = $lastNumber ? $lastNumber->sequence_number + 1 : 1;

            return [
                'next_sequence' => $nextSequence,
                'next_letter_number' => static::composeLetterNumber($category->category_code, $nextSequence, $projectId ? Project::query()->whereKey($projectId)->value('company_id') : null),
                'last_letter_number' => $lastNumber?->letter_number,
                'last_sequence' => $lastNumber?->sequence_number,
                'last_status' => $lastNumber?->status,
                'year' => $year,
                'project_id' => $projectId,
                'category_code' => $category->category_code,
            ];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error getting estimated next number: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get estimated next numbers for all active categories
     * Since numbering is per project, this shows aggregate across all projects or filtered projects
     * 
     * @param int|null $year Year to filter by
     * @param array|null $projectIds Array of project IDs to filter by (null = all projects)
     * @return array
     */
    public static function getEstimatedNextNumbersForAllCategories($year = null, $projectIds = null)
    {
        if (!$year) {
            $year = date('Y');
        }

        $categories = LetterCategory::where('is_active', 1)->get();
        $estimates = [];

        foreach ($categories as $category) {
            // For dashboard, show aggregate: get max sequence across all user's projects
            // This represents the highest sequence number used across all projects
            // If single project is selected, show for that specific project
            $query = static::where('letter_category_id', $category->id)
                ->where('year', $year);
            
            if ($projectIds !== null && !empty($projectIds)) {
                // If single project (array with 1 element), use where for specific project
                if (count($projectIds) === 1) {
                    $query->where('project_id', $projectIds[0]);
                } else {
                    $query->whereIn('project_id', $projectIds);
                }
            }
            
            $lastNumber = $query->orderBy('sequence_number', 'desc')->first();
            $nextSequence = $lastNumber ? $lastNumber->sequence_number + 1 : 1;
            $formattedSequence = sprintf('%04d', $nextSequence);

            $estimates[$category->id] = [
                'next_sequence' => $nextSequence,
                'next_letter_number' => static::composeLetterNumber($category->category_code, $nextSequence, \App\Support\CompanyContext::id()),
                'year' => $year,
                'project_id' => (count($projectIds) === 1) ? $projectIds[0] : null, // Specific project or aggregate
                'category_code' => $category->category_code
            ];
        }

        return $estimates;
    }

    /**
     * Get last few numbers for a category/year/project
     * 
     * @param int $categoryId
     * @param int $limit
     * @param int|null $year
     * @param int|null $projectId If null, get from all projects
     * @param array|null $projectIds Array of project IDs to filter by (for dashboard aggregate)
     * @return \Illuminate\Support\Collection
     */
    public static function getLastNumbersForCategory($categoryId, $limit = 5, $year = null, $projectId = null, $projectIds = null)
    {
        try {
            $category = LetterCategory::find($categoryId);
            if (!$category) {
                return collect();
            }

            $year = $year ?? date('Y');

            $query = static::where('letter_category_id', $categoryId)
                ->where('year', $year)
                ->where('status', '!=', 'cancelled');
            
            if ($projectId !== null) {
                $query->where('project_id', $projectId);
            } elseif ($projectIds !== null && !empty($projectIds)) {
                // For dashboard: get from all user's projects
                $query->whereIn('project_id', $projectIds);
            }
            
            $query->orderBy('sequence_number', 'desc');

            return $query->limit($limit)->get();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error getting last numbers for category: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Get letter count for a category/year/project
     * 
     * @param int $categoryId
     * @param int|null $year
     * @param int|null $projectId If null, count from all projects
     * @param array|null $projectIds Array of project IDs to filter by (for dashboard aggregate)
     * @return int
     */
    public static function getLetterCountForCategory($categoryId, $year = null, $projectId = null, $projectIds = null)
    {
        try {
            $category = LetterCategory::find($categoryId);
            if (!$category) {
                return 0;
            }

            $year = $year ?? date('Y');

            $query = static::where('letter_category_id', $categoryId)
                ->where('year', $year)
                ->where('status', '!=', 'cancelled');
            
            if ($projectId !== null) {
                $query->where('project_id', $projectId);
            } elseif ($projectIds !== null && !empty($projectIds)) {
                // For dashboard: count from all user's projects
                $query->whereIn('project_id', $projectIds);
            }

            return $query->count();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error getting letter count for category: ' . $e->getMessage());
            return 0;
        }
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Hanya generate jika letter_number benar-benar kosong
            if (empty($model->letter_number) || $model->letter_number === null) {
                try {
                    $model->generateLetterNumberReliable();
                } catch (\Exception $e) {
                    // Log error dan throw kembali untuk handling di controller
                    \Illuminate\Support\Facades\Log::error('Failed to generate letter number: ' . $e->getMessage());
                    throw $e;
                }
            }

            // Set default values hanya jika belum diset
            if (empty($model->reserved_by)) {
                $model->reserved_by = auth()->id() ?? 1;
            }
            if (empty($model->status)) {
                $model->status = 'reserved';
            }
        });

        static::updating(function ($model) {
            // Pastikan letter_number tidak di-override saat update
            if ($model->isDirty('letter_number') && !empty($model->getOriginal('letter_number'))) {
                // Jika letter_number berubah dan sebelumnya sudah ada, log perubahan
                \Illuminate\Support\Facades\Log::info('Letter number updated', [
                    'id' => $model->id,
                    'old_letter_number' => $model->getOriginal('letter_number'),
                    'new_letter_number' => $model->letter_number,
                    'user_id' => auth()->id()
                ]);
            }
        });
    }
}
