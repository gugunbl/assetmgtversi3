<?php

namespace App;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use BelongsToCompany;

    protected $table = 'm_project';
    protected $primaryKey = 'id_project'; // Jika primary key bukan 'id'
    
    protected $fillable = [
        'company_id',
        'id_project',
        'tahun',
        'nama_project',
        'nomor_spk',
        'tanggal_spk',
        'status_implementation',
        'customer',
        'divisi',
        'tanggal_kom',
        'tanggal_akhir_implementasi',
        'status_maintenance',
        'tanggal_mulai_maintenance',
        'tanggal_akhir_maintenance',
        'link_dokumen',
        'pm_implementasi',
        'pm_maintenance',
        'technical_writer',
        'category',
        'sales',
        'team',
        'keterangan',
        'top_impl_total',
        'top_maintenance_total',
        'top_maintenance_signer_total',
        'top_maintenance_notes',
        'project_report_total',
        'project_report_period_type',
        'tipe_maintenance',
        'nextcloud_root',
        'nextcloud_integration_id',
        'nextcloud_folder_created',
        'nextcloud_folder_created_at',
    ];

    protected $casts = [
        'nextcloud_folder_created' => 'boolean',
        'nextcloud_folder_created_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function (Project $project) {
            if (
                $project->getAttribute('nextcloud_root') === null
                || $project->getAttribute('nextcloud_integration_id') === null
            ) {
                $company = $project->relationLoaded('company')
                    ? $project->getRelation('company')
                    : $project->company;

                if ($project->getAttribute('nextcloud_root') === null) {
                    $project->nextcloud_root = $company
                        ? $company->projectNextcloudRoot()
                        : trim((string) config('filesystems.project_report_nextcloud_root', ''), '/');
                }

                if (
                    $project->getAttribute('nextcloud_integration_id') === null
                    && $company
                ) {
                    $integration = $company->currentNextcloudIntegration;
                    if ($company->current_nextcloud_integration_id !== null && !$integration) {
                        throw new \RuntimeException('Profil koneksi Nextcloud aktif untuk company tidak ditemukan.');
                    }

                    $project->nextcloud_integration_id = $integration ? $integration->id : null;
                }
            }
        });
    }

    public static function isValidNextcloudFolderName($folder)
    {
        $folder = (string) $folder;

        return trim($folder) !== ''
            && $folder !== '.'
            && $folder !== '..'
            && preg_match('/[\/\\\\\x00-\x1F]/u', $folder) === 0;
    }

    public static function nextcloudFolderValidationRules()
    {
        return [
            'required',
            'string',
            'max:255',
            function ($attribute, $value, $fail) {
                if (!static::isValidNextcloudFolderName($value)) {
                    $fail('Folder project harus sama persis dengan nama folder Nextcloud dan tidak boleh mengandung garis miring atau karakter kontrol.');
                }
            },
        ];
    }

    public static function isValidNextcloudRoot($root)
    {
        $root = trim((string) $root, '/');
        if ($root === '') {
            return true;
        }

        foreach (explode('/', $root) as $segment) {
            if (!static::isValidNextcloudFolderName($segment)) {
                return false;
            }
        }

        return true;
    }

    public function nextcloudRoot()
    {
        $snapshot = $this->getAttribute('nextcloud_root');
        if ($snapshot !== null) {
            return trim((string) $snapshot, '/');
        }

        $company = $this->relationLoaded('company')
            ? $this->getRelation('company')
            : $this->company;

        return $company
            ? $company->projectNextcloudRoot()
            : trim((string) config('filesystems.project_report_nextcloud_root', ''), '/');
    }

    public function nextcloudIntegration()
    {
        return $this->belongsTo(CompanyNextcloudIntegration::class, 'nextcloud_integration_id')
            ->where('company_id', $this->company_id);
    }

    public function nextcloudBrowserUrl()
    {
        $integration = $this->relationLoaded('nextcloudIntegration')
            ? $this->getRelation('nextcloudIntegration')
            : $this->nextcloudIntegration;

        if ($integration) {
            return trim((string) $integration->browser_url);
        }

        if ($this->getAttribute('nextcloud_integration_id') !== null) {
            return '';
        }

        $company = $this->relationLoaded('company')
            ? $this->getRelation('company')
            : $this->company;

        if ($company) {
            $companyIntegration = $company->relationLoaded('currentNextcloudIntegration')
                ? $company->getRelation('currentNextcloudIntegration')
                : $company->currentNextcloudIntegration;

            if ($companyIntegration) {
                return trim((string) $companyIntegration->browser_url);
            }

            if ($company->getAttribute('current_nextcloud_integration_id') !== null) {
                return '';
            }
        }

        return trim((string) config('filesystems.project_report_nextcloud_browser_url', ''));
    }

    public function getLinkDokumenUrlAttribute()
    {
        $browserUrl = $this->nextcloudBrowserUrl();
        $folder = (string) $this->link_dokumen;

        if ($browserUrl === '' || !static::isValidNextcloudFolderName($folder)) {
            return null;
        }

        $root = $this->nextcloudRoot();
        if (!static::isValidNextcloudRoot($root)) {
            return null;
        }

        $path = '/' . ($root !== '' ? $root . '/' : '') . $folder;

        return rtrim($browserUrl, '/') . '/?dir=' . rawurlencode($path);
    }
    
    /**
     * Relasi ke Perangkat
     */
    public function perangkats()
    {
        return $this->hasMany(Perangkat::class, 'id_project', 'id_project');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'project_user', 'id_project', 'user_id');
    }

    public function teamSupports()
    {
        return $this->belongsToMany(TeamSupport::class, 'project_team_support', 'project_id', 'team_support_id');
    }

// App/Project.php

public function topMaintenance()
{
    return $this->hasMany(
        \App\ProjectTopMaintenance::class,
        'project_id',
        'id_project'
    );
}


    
    public function topImplementasi()
{
    return $this->hasMany(
        \App\ProjectTopImplementasi::class,
        'project_id',
        'id_project'
    );
}

    public function reports()
    {
        return $this->hasMany(
            \App\ProjectReport::class,
            'project_id',
            'id_project'
        );
    }

    public function comments()
    {
        return $this->hasMany(\App\ProjectComment::class, 'project_id', 'id_project')->orderBy('created_at', 'desc');
    }


    public function mPMImplementasi()
    {
        return $this->belongsTo(Mprojectmanager::class,  'pm_implementasi', 'id_pm')
        ->where('status',1);
        // atau return $this->belongsTo(Category::class);
    }

    public function mPMMaintenance()
    {
        return $this->belongsTo(Mprojectmanager::class,  'pm_maintenance', 'id_pm')
        ->where('status',1);
        // atau return $this->belongsTo(Category::class);
    }


    public function mcategory()
    {
        return $this->belongsTo(Category::class,  'category', 'id')
        ->where('status',1);
        // atau return $this->belongsTo(Category::class);
    }

    public function statusMaintenance()
    {
        return $this->belongsTo(Status::class, 'status_maintenance', 'id_status')
        ->where('is_type',1);//filter is_type
    }
    
    /**
     * Relasi ke Status (untuk status implementation)
     */
    public function statusImplementation()
    {
        return $this->belongsTo(Status::class, 'status_implementation', 'id_status')
        ->where('is_type', 1); // <- Tambahkan ini
    }

    public function m_status()
    {
        return $this->belongsTo(MStatus::class, 'status_implementation', 'id_status')
                    ->where('is_type', 1);
    }

}
