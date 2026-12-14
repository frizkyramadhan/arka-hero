<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\CompanyContext;
use App\Support\CompanyScope;
use Illuminate\Database\Eloquent\Builder;

class CompanyBuilder extends Builder
{
    public function find($id, $columns = ['*'])
    {
        if (is_array($id) || $id === null || ! CompanyContext::id() || in_array(CompanyScope::class, $this->removedScopes(), true)) {
            return parent::find($id, $columns);
        }

        $found = parent::find($id, $columns);
        if ($found) {
            return $found;
        }

        $other = $this->model->newQueryWithoutScope(CompanyScope::class)->find($id, $columns);
        $user = auth()->user();
        if (! $other || ! $user instanceof User) {
            return null;
        }

        if (! $user->companies()->whereKey($other->company_id)->exists()) {
            return null;
        }

        CompanyContext::switchTo($user, (int) $other->company_id);

        return $other;
    }
}
