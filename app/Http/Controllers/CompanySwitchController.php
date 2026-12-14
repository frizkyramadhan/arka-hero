<?php

namespace App\Http\Controllers;

use App\Support\CompanyContext;
use Illuminate\Http\Request;

class CompanySwitchController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|exists:companies,id',
        ]);

        CompanyContext::switchTo($request->user(), (int) $data['company_id']);

        return redirect()->back();
    }
}
