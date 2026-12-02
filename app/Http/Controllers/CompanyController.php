<?php

namespace App\Http\Controllers;

use App\Company;
use App\Services\CompanyContext;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    protected CompanyContext $companyContext;

    public function __construct(CompanyContext $companyContext)
    {
        $this->companyContext = $companyContext;
    }

    /**
     * Switch active company in session.
     */
    public function switchCompany(Request $request)
    {
        $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
        ]);

        $success = $this->companyContext->setActiveCompany((int) $request->company_id);

        if (!$success) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk berpindah ke company ini.');
        }

        $activeCompany = $this->companyContext->getActiveCompany();

        if ($request->has('redirect_to')) {
            return redirect($request->redirect_to)->with('status', 'Berhasil beralih ke company ' . ($activeCompany ? $activeCompany->name : ''));
        }

        return back()->with('status', 'Berhasil beralih ke company ' . ($activeCompany ? $activeCompany->name : ''));
    }

    /**
     * Show post-login select company screen.
     */
    public function selectScreen()
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $isPlatformSuperAdmin = method_exists($user, 'isPlatformSuperAdmin') && $user->isPlatformSuperAdmin();

        $companies = $isPlatformSuperAdmin
            ? Company::where('is_active', true)->get()
            : $user->companies()->where('companies.is_active', true)->get();

        if ($companies->isEmpty()) {
            auth()->logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda belum memiliki akses ke company aktif mana pun. Hubungi administrator.',
            ]);
        }

        // Auto-select a single company after login, but allow users to revisit this screen.
        if ($companies->count() === 1 && !$isPlatformSuperAdmin && !session()->has('active_company_id')) {
            $this->companyContext->setActiveCompany($companies->first()->id);
            return $user->can('menu-dashboard') ? redirect()->route('home') : redirect()->route('home_user');
        }

        $currentCompany = $this->companyContext->getActiveCompany();

        return view('auth.select_company', compact('companies', 'currentCompany'));
    }

    /**
     * Display a listing of companies (Super Admin only).
     */
    public function index()
    {
        if (!auth()->user()->isPlatformSuperAdmin()) {
            abort(403, 'Akses terbatas untuk Platform Super Admin.');
        }

        $companies = Company::withCount(['users', 'projects', 'perangkats', 'cases'])->paginate(15);

        return view('companies.index', compact('companies'));
    }

    /**
     * Show form for creating a new company.
     */
    public function create()
    {
        if (!auth()->user()->isPlatformSuperAdmin()) {
            abort(403, 'Akses terbatas untuk Platform Super Admin.');
        }

        return view('companies.create');
    }

    /**
     * Store a new company.
     */
    public function store(Request $request)
    {
        if (!auth()->user()->isPlatformSuperAdmin()) {
            abort(403, 'Akses terbatas untuk Platform Super Admin.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:companies,code',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'logo' => 'nullable|string|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->has('is_active') ? 1 : 0;
        $validated['logo'] = $this->normalizeLogoPath($validated['logo'] ?? null);

        $company = Company::create($validated);

        // Always associate current super-admin to this new company as well
        $company->users()->syncWithoutDetaching([
            auth()->id() => ['role' => 'super-admin', 'is_active' => 1]
        ]);

        return redirect()->route('companies.index')->with('status', 'Company ' . $company->name . ' berhasil dibuat.');
    }

    /**
     * Show form for editing an existing company.
     */
    public function edit(Company $company)
    {
        if (!auth()->user()->isPlatformSuperAdmin()) {
            abort(403, 'Akses terbatas untuk Platform Super Admin.');
        }

        $users = User::orderBy('name')->get();
        $companyUserIds = $company->users()->pluck('users.id')->toArray();

        return view('companies.edit', compact('company', 'users', 'companyUserIds'));
    }

    /**
     * Update an existing company.
     */
    public function update(Request $request, Company $company)
    {
        if (!auth()->user()->isPlatformSuperAdmin()) {
            abort(403, 'Akses terbatas untuk Platform Super Admin.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:companies,code,' . $company->id,
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'logo' => 'nullable|string|max:2048',
            'is_active' => 'nullable|boolean',
            'members' => 'nullable|array',
            'members.*' => 'integer|exists:users,id',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = $request->has('is_active') ? 1 : 0;
        $validated['logo'] = $this->normalizeLogoPath($validated['logo'] ?? null);

        $company->update($validated);

        if ($request->has('members')) {
            $syncData = [];
            foreach ($request->input('members', []) as $userId) {
                $user = User::find($userId);
                $role = ($user && $user->isSuperAdmin()) ? 'super-admin' : 'member';
                $syncData[$userId] = ['role' => $role, 'is_active' => 1];
            }
            // Ensure super-admin remains
            $syncData[auth()->id()] = ['role' => 'super-admin', 'is_active' => 1];
            $company->users()->sync($syncData);
        }

        return redirect()->route('companies.index')->with('status', 'Company ' . $company->name . ' berhasil diperbarui.');
    }

    private function normalizeLogoPath(?string $logo): ?string
    {
        $logo = trim((string) $logo);
        if ($logo === '') {
            return null;
        }

        $path = parse_url($logo, PHP_URL_PATH);

        return is_string($path) ? $path : $logo;
    }
}
