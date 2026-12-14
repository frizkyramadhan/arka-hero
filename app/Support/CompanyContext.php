<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

class CompanyContext
{
    private static ?int $companyId = null;

    public static function id(): ?int
    {
        return self::$companyId;
    }

    public static function set(?int $companyId): void
    {
        self::$companyId = $companyId;
    }

    public static function activate(?User $user, Request $request): void
    {
        self::$companyId = null;

        $requested = $request->header('X-Company-Id') ?: $request->input('company_id');
        $requested = $requested !== null && $requested !== '' ? (int) $requested : null;

        if ($user) {
            $allowed = $user->companies()->pluck('companies.id');
            if ($requested) {
                abort_unless($allowed->contains($requested), 403);
                self::remember($user, $requested, $request);
                return;
            }

            $sessionId = (int) $request->session()->get('company_id');
            if ($sessionId && $allowed->contains($sessionId)) {
                self::$companyId = $sessionId;
                return;
            }

            $last = (int) $user->last_active_company_id;
            if ($last && $allowed->contains($last)) {
                self::remember($user, $last, $request);
                return;
            }

            $first = $allowed->first();
            if ($first) {
                self::remember($user, (int) $first, $request);
                return;
            }

            if ($request->is('api/*')) {
                abort(422, 'Company is required.');
            }

            return;
        }

        if (! $request->is('api/*')) {
            return;
        }

        if ($requested) {
            abort_unless(Company::query()->whereKey($requested)->exists(), 422);
            self::$companyId = $requested;
            return;
        }

        $arka = Company::query()->where('code', 'ARKA')->value('id');
        if ($arka) {
            self::$companyId = (int) $arka;
        }
    }

    public static function switchTo(User $user, int $companyId): void
    {
        abort_unless($user->companies()->whereKey($companyId)->exists(), 403);
        self::remember($user, $companyId, request());
    }

    private static function remember(User $user, int $companyId, Request $request): void
    {
        self::$companyId = $companyId;
        if ($request->hasSession()) {
            $request->session()->put('company_id', $companyId);
        }
        if ((int) $user->last_active_company_id !== $companyId) {
            $user->forceFill(['last_active_company_id' => $companyId])->save();
        }
    }
}
