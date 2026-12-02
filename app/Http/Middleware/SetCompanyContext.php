<?php

namespace App\Http\Middleware;

use App\Services\CompanyContext;
use Closure;
use Illuminate\Http\Request;

class SetCompanyContext
{
    protected CompanyContext $companyContext;

    public function __construct(CompanyContext $companyContext)
    {
        $this->companyContext = $companyContext;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check()) {
            // Allow switchCompany action to proceed even if active_company_id is not yet set
            if (!session()->has('active_company_id') && !$request->routeIs('companies.switch')) {
                return redirect()->route('companies.select');
            }

            $company = $this->companyContext->getActiveCompany();

            // If user has no active company (and is not super-admin), reject safely
            if (!$company && !auth()->user()->isSuperAdmin()) {
                auth()->logout();
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Anda belum memiliki akses ke company aktif. Hubungi administrator.',
                ]);
            }

            // Share current active company with all Blade views
            $isPlatformSuperAdmin = method_exists(auth()->user(), 'isPlatformSuperAdmin') && auth()->user()->isPlatformSuperAdmin();
            view()->share('currentCompany', $company);
            view()->share('userCompanies', $isPlatformSuperAdmin
                ? \App\Company::where('is_active', true)->get() 
                : auth()->user()->companies()->where('companies.is_active', true)->get()
            );
        }

        return $next($request);
    }
}
