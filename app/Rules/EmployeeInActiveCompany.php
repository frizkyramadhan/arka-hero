<?php

namespace App\Rules;

use App\Models\Employee;
use App\Support\CompanyContext;
use Illuminate\Contracts\Validation\Rule;

class EmployeeInActiveCompany implements Rule
{
    public function passes($attribute, $value): bool
    {
        $companyId = CompanyContext::id();
        if (! $companyId || $value === null || $value === '') {
            return false;
        }

        return Employee::query()
            ->where('company_id', $companyId)
            ->where('identity_card', $value)
            ->exists();
    }

    public function message(): string
    {
        return 'Employee with this Identity Card does not exist in the active company.';
    }
}
