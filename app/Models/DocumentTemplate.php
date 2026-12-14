<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentTemplate extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    public function letterCategory(): BelongsTo
    {
        return $this->belongsTo(LetterCategory::class);
    }
}
