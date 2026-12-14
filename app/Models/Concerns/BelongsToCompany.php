<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\CompanyContext;
use App\Support\CompanyScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);
        static::creating(function ($model) {
            if (empty($model->company_id) && $companyId = CompanyContext::id()) {
                $model->company_id = $companyId;
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function newEloquentBuilder($query): CompanyBuilder
    {
        return new CompanyBuilder($query);
    }
}
