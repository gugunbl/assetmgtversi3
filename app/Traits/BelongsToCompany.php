<?php

namespace App\Traits;

use App\Company;
use App\Scopes\CompanyScope;
use App\Services\CompanyContext;

trait BelongsToCompany
{
    /**
     * Boot the trait and register global scope and model events.
     */
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model) {
            if (empty($model->company_id)) {
                $context = app(CompanyContext::class);
                $activeId = $context->getActiveCompanyId();
                if ($activeId) {
                    $model->company_id = $activeId;
                }
            }
        });
    }

    /**
     * Get the company that owns the model.
     */
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
