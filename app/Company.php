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

    public function projectNextcloudStandardSubdirectories(): array
    {
        $settings = is_array($this->settings) ? $this->settings : [];
        if (array_key_exists('project_nextcloud_subdirectories', $settings) && is_array($settings['project_nextcloud_subdirectories'])) {
            return array_values(array_filter(array_map('trim', $settings['project_nextcloud_subdirectories']), function ($dir) {
                return $dir !== '';
            }));
        }

        $default = config('filesystems.project_report_nextcloud_standard_subdirectories', []);
        $defaultList = is_array($default) ? $default : [];
        $defaultList = array_merge($defaultList, [
            trim((string) config('filesystems.project_report_nextcloud_subdirectory', '30_Preventive_Maintenance')),
            trim((string) config('filesystems.project_report_nextcloud_document_subdirectory', '31_Document_Maintenance')),
        ]);

        return array_values(array_unique(array_filter(array_map('trim', $defaultList), function ($dir) {
            return $dir !== '';
        })));
    }
}
