<?php

namespace App\Models;

use App\Support\CompanyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $guarded = [];

    public static function letterLabel(?int $companyId = null): string
    {
        $companyId = $companyId ?: \App\Support\CompanyContext::id();
        $code = $companyId ? static::query()->whereKey($companyId)->value('code') : null;

        return $code ?: 'ARKA';
    }

    public static function formFooter(string $code, mixed $document = null): string
    {
        $companyId = null;
        if (is_object($document) && ! empty($document->company_id)) {
            $companyId = (int) $document->company_id;
        }

        return self::letterLabel($companyId).'/HCS/IV/'.$code;
    }

    public function codeBadgeClass(): string
    {
        return match (strtoupper((string) $this->code)) {
            'ARKA' => 'badge bg-orange',
            'ADIKARA' => 'badge badge-primary',
            default => 'badge badge-dark',
        };
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function projects(): HasMany
    {
        // CompanyScope would hide this company's rows while another company is active.
        return $this->hasMany(Project::class)->withoutGlobalScope(CompanyScope::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class)->withoutGlobalScope(CompanyScope::class);
    }

    public function documentTemplates(): HasMany
    {
        return $this->hasMany(DocumentTemplate::class)->withoutGlobalScope(CompanyScope::class);
    }

    public function copyTemplatesFrom(self $source): void
    {
        $source->documentTemplates()->get()->each(function (DocumentTemplate $template) {
            $this->documentTemplates()->create([
                'letter_category_id' => $template->letter_category_id,
                'letterhead' => $template->letterhead,
                'body' => $template->body,
            ]);
        });
    }
}
