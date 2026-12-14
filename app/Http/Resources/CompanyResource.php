<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'address' => $this->address,
        ];
    }

    /**
     * Company attached to an employee payload. Address stays on GET /api/companies.
     *
     * @return array{id: int, name: string, code: ?string}|null
     */
    public static function identifier(mixed $company): ?array
    {
        if (! $company) {
            return null;
        }

        return [
            'id' => $company->id,
            'name' => $company->name,
            'code' => $company->code,
        ];
    }
}
