<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\LetterCategory;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()->hasRole('administrator'), 403);

            return $next($request);
        });
    }

    public function index()
    {
        $companies = Company::query()
            ->withCount(['users', 'projects', 'employees', 'documentTemplates'])
            ->orderBy('name')
            ->get();
        $title = 'Companies';

        return view('companies.index', compact('companies', 'title'));
    }

    public function create()
    {
        $company = new Company;
        $title = 'Create Company';

        return view('companies.form', compact('company', 'title'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|alpha_dash|unique:companies,code',
            'address' => 'nullable|string|max:1000',
        ]);

        $company = Company::query()->create([
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'address' => $data['address'] ?? null,
        ]);

        $source = Company::query()->where('code', 'ARKA')->first();
        if ($source) {
            $company->copyTemplatesFrom($source);
        } else {
            LetterCategory::query()->orderBy('id')->get()->each(function (LetterCategory $category) use ($company) {
                $company->documentTemplates()->create([
                    'letter_category_id' => $category->id,
                    'letterhead' => $company->name,
                ]);
            });
        }

        $request->user()->companies()->syncWithoutDetaching([$company->id]);

        return redirect()->route('companies.show', $company)->with('toast_success', 'Company created');
    }

    public function show(Company $company)
    {
        $company->loadCount(['users', 'projects', 'employees', 'documentTemplates']);
        $users = $company->users()->with('roles')->orderBy('name')->get();
        $title = $company->name;

        return view('companies.show', compact('company', 'users', 'title'));
    }

    public function edit(Company $company)
    {
        $title = 'Edit Company';

        return view('companies.form', compact('company', 'title'));
    }

    public function update(Request $request, Company $company)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:1000',
        ];
        if ($company->code === null) {
            $rules['code'] = 'prohibited';
        } else {
            $rules['code'] = 'required|string|max:20|alpha_dash|unique:companies,code,'.$company->id;
        }

        $data = $request->validate($rules);
        $company->name = $data['name'];
        $company->address = $data['address'] ?? null;
        if ($company->code !== null) {
            $company->code = strtoupper($data['code']);
        }
        $company->save();

        return redirect()->route('companies.show', $company)->with('toast_success', 'Company updated');
    }
}
