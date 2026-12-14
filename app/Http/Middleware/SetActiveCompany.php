<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\CompanyContext;
use Closure;
use Illuminate\Http\Request;

class SetActiveCompany
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        CompanyContext::activate($user instanceof User ? $user : null, $request);

        return $next($request);
    }
}
