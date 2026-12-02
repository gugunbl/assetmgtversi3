<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = [
        'name',
        'code',
        'slug',
        'email',
        'phone',
        'address',
        'city',
        'logo',
        'is_active',
        'settings',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->withPivot(['role', 'is_active'])
            ->withTimestamps();
    }

    public function projects()
    {
        return $this->hasMany(Project::class, 'company_id');
    }

    public function customers()
    {
        return $this->hasMany(MCustomer::class, 'company_id');
    }

    public function sales()
    {
        return $this->hasMany(MSales::class, 'company_id');
    }

    public function perangkats()
    {
        return $this->hasMany(Perangkat::class, 'company_id');
    }

    public function cases()
    {
        return $this->hasMany(MCase::class, 'company_id');
    }

    public function nextcloudIntegrations()
    {
        return $this->hasMany(CompanyNextcloudIntegration::class, 'company_id');
    }

    public function currentNextcloudIntegration()
    {
        return $this->belongsTo(CompanyNextcloudIntegration::class, 'current_nextcloud_integration_id')
            ->where('company_id', $this->getKey());
    }

    public function projectNextcloudRoot()
    {
        $settings = is_array($this->settings) ? $this->settings : [];
        $root = isset($settings['project_nextcloud_root'])
            ? $settings['project_nextcloud_root']
            : config('filesystems.project_report_nextcloud_root', '');

        return trim((string) $root, '/');
    }
}
