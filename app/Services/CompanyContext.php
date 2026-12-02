<?php

namespace App\Services;

use App\Company;
use App\User;
use Illuminate\Support\Facades\Session;

class CompanyContext
{
    protected const SESSION_KEY = 'active_company_id';
    protected ?Company $cachedCompany = null;

    /**
     * Get the active company ID for current request/session.
     */
    public function getActiveCompanyId(): ?int
    {
        $company = $this->getActiveCompany();
        return $company ? (int) $company->id : null;
    }

    /**
     * Get the active company instance.
     */
    public function getActiveCompany(): ?Company
    {
        if ($this->cachedCompany !== null) {
            return $this->cachedCompany;
        }

        $user = auth()->user();
        if (!$user) {
            return null;
        }

        $sessionCompanyId = Session::get(self::SESSION_KEY);

        $isPlatformSuperAdmin = method_exists($user, 'isPlatformSuperAdmin') 
            ? $user->isPlatformSuperAdmin() 
            : ((int) ($user->id ?? 0) === 1);

        // Platform Super Admin (master user 1) can access any active company
        if ($isPlatformSuperAdmin) {
            if ($sessionCompanyId) {
                $this->cachedCompany = Company::where('is_active', true)->find($sessionCompanyId);
                if ($this->cachedCompany) {
                    return $this->cachedCompany;
                }
            }

            // Default to the first active company
            $this->cachedCompany = Company::where('is_active', true)->first();
            if ($this->cachedCompany) {
                Session::put(self::SESSION_KEY, $this->cachedCompany->id);
            }
            return $this->cachedCompany;
        }

        if ($user && method_exists($user, 'companies')) {
            // For company admin & members: strictly check membership
            if ($sessionCompanyId) {
                $membership = $user->companies()->where('companies.id', $sessionCompanyId)->where('companies.is_active', true)->first();
                if ($membership) {
                    $this->cachedCompany = $membership;
                    return $this->cachedCompany;
                }
            }

            // Default to user's first available active company
            $firstCompany = $user->companies()->where('companies.is_active', true)->first();
            if ($firstCompany) {
                $this->cachedCompany = $firstCompany;
                Session::put(self::SESSION_KEY, $firstCompany->id);
                return $this->cachedCompany;
            }
        }

        return null;
    }

    /**
     * Switch the active company for the current user.
     * Throws exception or returns false if unauthorized.
     */
    public function setActiveCompany(int $companyId, ?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return false;
        }

        $targetCompany = Company::where('is_active', true)->find($companyId);
        if (!$targetCompany) {
            return false;
        }

        $isPlatformSuperAdmin = method_exists($user, 'isPlatformSuperAdmin') 
            ? $user->isPlatformSuperAdmin() 
            : ((int) ($user->id ?? 0) === 1);

        if ($isPlatformSuperAdmin) {
            Session::put(self::SESSION_KEY, $targetCompany->id);
            $this->cachedCompany = $targetCompany;
            return true;
        }

        // Validate membership
        $hasAccess = $user->companies()->where('companies.id', $companyId)->where('companies.is_active', true)->exists();
        if ($hasAccess) {
            Session::put(self::SESSION_KEY, $targetCompany->id);
            $this->cachedCompany = $targetCompany;
            return true;
        }

        return false;
    }

    /**
     * Clear cached company in memory (useful for tests).
     */
    public function reset(): void
    {
        $this->cachedCompany = null;
    }
}
