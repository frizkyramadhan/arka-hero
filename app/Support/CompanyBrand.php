<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;

class CompanyBrand
{
    public const ADIKARA_LOGO = 'images/logo-adikara.jpg';

    public static function from(mixed $document): ?Company
    {
        if ($document instanceof Company) {
            return $document;
        }

        if ($document instanceof Model && method_exists($document, 'company')) {
            $company = $document->company;
            if ($company instanceof Company) {
                return $company;
            }
        }

        if (is_object($document) && ! empty($document->company_id)) {
            return Company::query()->find($document->company_id);
        }

        $companyId = CompanyContext::id();

        return $companyId ? Company::query()->find($companyId) : null;
    }

    public static function isAdikara(?Company $company): bool
    {
        return $company !== null && strtoupper((string) $company->code) === 'ADIKARA';
    }

    public static function logoUrl(mixed $document = null, string $arkaRelativePath = 'assets/dist/img/logo.png'): string
    {
        if (self::isAdikara(self::from($document))) {
            return asset(self::ADIKARA_LOGO);
        }

        return asset(ltrim($arkaRelativePath, '/'));
    }

    public static function logoAlt(mixed $document = null): string
    {
        return self::isAdikara(self::from($document)) ? 'PT. Adikara Mulia' : 'ARKA';
    }
}
