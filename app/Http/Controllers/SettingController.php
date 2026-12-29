<?php

namespace App\Http\Controllers;

use App\CompanyNextcloudIntegration;
use App\Project;
use App\Services\CompanyContext;
use Illuminate\Http\Request;
use anlutro\LaravelSettings\Facade as Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class SettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:update-settings');
        $this->middleware('permission:view-activity-log', ['only' => ['activity']]);
    }
    public function index() {
        activity('settings')
            ->causedBy(Auth::user())
            ->log('view');
        $title =  'Settings';
        $roles = Role::pluck('name', 'id');
        $currentCompany = app(CompanyContext::class)->getActiveCompany();
        $nextcloudIntegration = $currentCompany
            ? $currentCompany->currentNextcloudIntegration
            : null;
        $projectNextcloudRoot = $currentCompany
            ? $currentCompany->projectNextcloudRoot()
            : trim((string) config('filesystems.project_report_nextcloud_root', ''), '/');
        $projectNextcloudSubdirectoriesText = $currentCompany
            ? implode("\n", $currentCompany->projectNextcloudStandardSubdirectories())
            : implode("\n", (array) config('filesystems.project_report_nextcloud_standard_subdirectories', []));

        return view('settings.edit', compact(
            'roles',
            'title',
            'currentCompany',
            'projectNextcloudRoot',
            'projectNextcloudSubdirectoriesText',
            'nextcloudIntegration'
        ));
    }

    public function update(Request $request) {
        $company = app(CompanyContext::class)->getActiveCompany();
        if (!$company) {
            abort(403, 'Company aktif tidak ditemukan.');
        }

        $currentIntegration = $company->currentNextcloudIntegration;
        $useGlobalNextcloudConnection = $request->boolean('use_global_nextcloud_connection');
        $webdavUrl = rtrim(trim((string) $request->input('nextcloud_webdav_url', '')), '/');
        $browserUrl = rtrim(trim((string) $request->input('nextcloud_browser_url', '')), '/');
        $username = trim((string) $request->input('nextcloud_username', ''));
        $password = (string) $request->input('nextcloud_password', '');
        $hasConnectionValues = $webdavUrl !== ''
            || $browserUrl !== ''
            || $username !== ''
            || $password !== '';
        $configureNextcloudConnection = !$useGlobalNextcloudConnection
            && ($currentIntegration || $hasConnectionValues);
        $connectionIdentityChanged = !$currentIntegration
            || $webdavUrl !== $currentIntegration->webdav_url
            || $username !== $currentIntegration->username;

        $rules = [
            'utilization_effective_work_hours' => ['nullable', 'numeric', 'min:1', 'max:24'],
            'report_period_reminder_enabled' => ['nullable', 'boolean'],
            'report_period_reminder_time' => ['nullable', 'date_format:H:i'],
            'report_period_reminder_to' => ['nullable', 'string', 'max:2000'],
            'report_period_reminder_subject' => ['nullable', 'string', 'max:255'],
            'report_period_reminder_body' => ['nullable', 'string', 'max:5000'],
            'project_nextcloud_root' => [
                'nullable',
                'string',
                'max:1024',
                function ($attribute, $value, $fail) {
                    if (!Project::isValidNextcloudRoot($value)) {
                        $fail('Folder induk Nextcloud harus berupa path relatif dan tidak boleh mengandung segmen yang tidak valid.');
                    }
                },
            ],
            'project_nextcloud_subdirectories' => [
                'nullable',
                'string',
                'max:10000',
                function ($attribute, $value, $fail) {
                    $lines = preg_split('/\r\n|\r|\n/', (string) $value);
                    foreach ($lines as $line) {
                        $dir = trim($line);
                        if ($dir !== '' && !Project::isValidNextcloudFolderName($dir)) {
                            $fail('Nama subfolder "' . $dir . '" tidak valid (tidak boleh mengandung / atau \\).');
                            return;
                        }
                    }
                },
            ],
            'nextcloud_webdav_url' => [
                'nullable',
                'string',
                'max:2048',
                function ($attribute, $value, $fail) {
                    if ($value !== null && $value !== '' && !$this->isValidNextcloudHttpsUrl($value)) {
                        $fail('URL WebDAV harus menggunakan HTTPS dan tidak boleh berisi kredensial.');
                    }
                },
            ],
            'nextcloud_browser_url' => [
                'nullable',
                'string',
                'max:2048',
                function ($attribute, $value, $fail) {
                    if ($value !== null && $value !== '' && !$this->isValidNextcloudHttpsUrl($value)) {
                        $fail('URL browser Nextcloud harus menggunakan HTTPS dan tidak boleh berisi kredensial.');
                    }
                },
            ],
            'nextcloud_username' => ['nullable', 'string', 'max:255'],
            'nextcloud_password' => ['nullable', 'string', 'max:4096'],
            'use_global_nextcloud_connection' => ['nullable', 'boolean'],
        ];

        if ($configureNextcloudConnection) {
            $rules['nextcloud_webdav_url'][] = 'required';
            $rules['nextcloud_browser_url'][] = 'required';
            $rules['nextcloud_username'][] = 'required';
            if ($connectionIdentityChanged) {
                $rules['nextcloud_password'][] = 'required';
            }
        }

        $validated = $request->validate($rules);

        $data = $request->except([
            '_token',
            'project_nextcloud_root',
            'nextcloud_webdav_url',
            'nextcloud_browser_url',
            'nextcloud_username',
            'nextcloud_password',
            'use_global_nextcloud_connection',
            'company_name',
            'company_email',
            'company_phone',
            'company_address',
            'company_city',
            'company_logo',
        ]);
        
        foreach ($data as $key => $value) {
            if ($key == 'ticketing_url') {
                $settingValue = $this->normalizeTicketingUrl($value);
            } else {
                $settingValue = $value;
            }

            // Skip saving if value is null to avoid DB constraint violation
            if ($settingValue !== null) {
                Setting::set($key, $settingValue);
            }
        }

        Setting::save();

        DB::transaction(function () use (
            $request,
            $validated,
            $company,
            $currentIntegration,
            $useGlobalNextcloudConnection,
            $configureNextcloudConnection,
            $connectionIdentityChanged,
            $webdavUrl,
            $browserUrl,
            $username,
            $password
        ) {
            $companySettings = is_array($company->settings) ? $company->settings : [];
            if ($request->has('project_nextcloud_root')) {
                $projectNextcloudRoot = trim((string) ($validated['project_nextcloud_root'] ?? ''), '/');
                if ($projectNextcloudRoot === '') {
                    unset($companySettings['project_nextcloud_root']);
                } else {
                    $companySettings['project_nextcloud_root'] = $projectNextcloudRoot;
                }
            }
            if ($request->has('project_nextcloud_subdirectories')) {
                $lines = preg_split('/\r\n|\r|\n/', (string) ($validated['project_nextcloud_subdirectories'] ?? ''));
                $subdirectories = array_values(array_unique(array_filter(array_map('trim', $lines), function ($dir) {
                    return $dir !== '';
                })));
                if (empty($subdirectories)) {
                    unset($companySettings['project_nextcloud_subdirectories']);
                } else {
                    $companySettings['project_nextcloud_subdirectories'] = $subdirectories;
                }
            }

            $company->settings = $companySettings;
            if ($useGlobalNextcloudConnection) {
                $company->current_nextcloud_integration_id = null;
            } elseif ($configureNextcloudConnection) {
                if ($connectionIdentityChanged) {
                    $integration = CompanyNextcloudIntegration::create([
                        'company_id' => $company->id,
                        'webdav_url' => $webdavUrl,
                        'browser_url' => $browserUrl,
                        'username' => $username,
                        'password' => $password,
                    ]);
                    $company->current_nextcloud_integration_id = $integration->id;
                } else {
                    $currentIntegration->browser_url = $browserUrl;
                    if ($password !== '') {
                        $currentIntegration->password = $password;
                    }
                    $currentIntegration->save();
                }
            }

            if (!$company->save()) {
                throw new \RuntimeException('Pengaturan company gagal disimpan.');
            }
        });

        $data['company_id'] = $company->id;
        if ($request->has('project_nextcloud_root')) {
            $data['project_nextcloud_root'] = $company->settings['project_nextcloud_root'] ?? null;
        }
        if (
            $useGlobalNextcloudConnection
            || $configureNextcloudConnection
        ) {
            $data['current_nextcloud_integration_id'] = $company->current_nextcloud_integration_id;
        }

        activity('settings')
            ->causedBy(Auth::user())
            ->withProperties($data)
            ->log('updated');

        flash('Settings updated successfully!')->success();
        return back();
    }

    private function isValidNextcloudHttpsUrl($url)
    {
        $parts = parse_url(trim((string) $url));

        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && !empty($parts['host'])
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && !isset($parts['query'])
            && !isset($parts['fragment']);
    }

    private function normalizeTicketingUrl($value)
    {
        $url = trim((string) $value);

        if ($url === '') {
            return config('settings.defaults.ticketing_url');
        }

        if (!preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }

        return rtrim($url, '/');
    }

    public function activity(Request $request){
        $title= 'Activity Logs';
        activity('activity')
        ->causedBy(Auth::user())
        ->log('view');
        $activities = Activity::latest()->paginate(setting('record_per_page', 15));
        return view('settings.activity', compact('activities', 'title'));
    }
}
