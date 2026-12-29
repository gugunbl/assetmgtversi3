<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\ProjectRequest;
use App\Project;
use App\Category;
use App\Status;
use App\ProjectTopImplementasi;
use App\ProjectTopMaintenance;
use App\ProjectReport;
use App\ProjectReportTeamFile;
use App\ProjectReportComment;
use App\ProjectReportStatusLog;
use App\ProjectTopMaintenanceComment;
use App\ProjectTopMaintenanceStatusLog;
use App\ProjectComment;
use App\Mprojectmanager;
use App\MCustomer;
use App\MSales;
use App\TeamSupport;
use App\Http\Requests\CategoryRequest;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB; // Jika ingin transaction
use Illuminate\Support\Facades\Storage;
use App\Exports\MonitoringBAExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Services\CompanyContext;
use App\Services\NextcloudWebDav;
use App\Services\NextcloudWebDavException;
use App\Services\ProjectReportPeriodReminder;
use App\Services\ProjectReportTeamFiles as ProjectReportTeamFilesService;
use App\Services\ProjectReportPeriodGenerator;
use App\Services\MentionService;


class ProjectController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:send-maintenance-reminder', ['only' => ['previewMaintenanceReminder', 'sendMaintenanceReminder']]);
    }

    public function previewMaintenanceReminder()
    {
        $recipientEmails = setting('maintenance_reminder_to');
        if (empty($recipientEmails)) {
            flash('Error: Recipient email is not configured in Settings!')->error();
            return back();
        }

        $subject = setting('maintenance_reminder_subject', 'Reminder Maintenance Project');
        $bodyMessage = setting('maintenance_reminder_body', "Izin reminder kembali untuk data project yang sudah berakhir dan akan berakhir dalam 5 bulan ke depan.");

        $today = Carbon::today();
        $fiveMonthsFromNow = Carbon::today()->addMonthsNoOverflow(5)->endOfMonth();

        // 1. Expired Projects
        $expiredProjects = DB::table('m_project')
            ->where('status_maintenance', 1)
            ->whereNotNull('tanggal_akhir_maintenance')
            ->where('tanggal_akhir_maintenance', '<', $today->toDateString())
            ->orderBy('tanggal_akhir_maintenance', 'desc')
            ->get();

        // 2. Ending Soon (<= 5 Months)
        $endingSoonProjects = DB::table('m_project')
            ->where('status_maintenance', 1)
            ->whereNotNull('tanggal_akhir_maintenance')
            ->whereBetween('tanggal_akhir_maintenance', [$today->toDateString(), $fiveMonthsFromNow->toDateString()])
            ->orderBy('tanggal_akhir_maintenance', 'asc')
            ->get();

        if ($expiredProjects->isEmpty() && $endingSoonProjects->isEmpty()) {
            flash('No projects found ending soon or expired. Email not sent.')->info();
            return back();
        }

        $title = 'Preview Maintenance Reminder';
        return view('project.preview-reminder', compact(
            'expiredProjects', 'endingSoonProjects', 'bodyMessage', 'subject', 'recipientEmails', 'title'
        ));
    }

    public function sendMaintenanceReminder(Request $request)
    {
        $recipientEmails = setting('maintenance_reminder_to');
        if (empty($recipientEmails)) {
            flash('Error: Recipient email is not configured in Settings!')->error();
            return redirect()->route('home');
        }

        // Convert list to array
        $toArr = array_map('trim', explode(',', $recipientEmails));
        $subject = setting('maintenance_reminder_subject', 'Reminder Maintenance Project');
        $bodyMessage = setting('maintenance_reminder_body', "Izin reminder kembali untuk data project yang sudah berakhir dan akan berakhir dalam 5 bulan ke depan.");

        $today = Carbon::today();
        $fiveMonthsFromNow = Carbon::today()->addMonthsNoOverflow(5)->endOfMonth();

        // 1. Expired Projects
        $expiredProjects = DB::table('m_project')
            ->where('status_maintenance', 1)
            ->whereNotNull('tanggal_akhir_maintenance')
            ->where('tanggal_akhir_maintenance', '<', $today->toDateString())
            ->orderBy('tanggal_akhir_maintenance', 'desc')
            ->get();

        // 2. Ending Soon (<= 5 Months)
        $endingSoonProjects = DB::table('m_project')
            ->where('status_maintenance', 1)
            ->whereNotNull('tanggal_akhir_maintenance')
            ->whereBetween('tanggal_akhir_maintenance', [$today->toDateString(), $fiveMonthsFromNow->toDateString()])
            ->orderBy('tanggal_akhir_maintenance', 'asc')
            ->get();

        if ($expiredProjects->isEmpty() && $endingSoonProjects->isEmpty()) {
            flash('No projects found ending soon or expired. Email not sent.')->info();
            return redirect()->route('home');
        }

        try {
            $fromAddress = env('MAIL_FROM_ADDRESS', 'manage.service.isdu@gmail.com');
            $fromName = env('MAIL_FROM_NAME', 'PMO Maintenance');

            Mail::send('emails.maintenance-reminder', [
                'bodyMessage' => $bodyMessage,
                'expiredProjects' => $expiredProjects,
                'endingSoonProjects' => $endingSoonProjects,
            ], function ($message) use ($toArr, $subject, $fromAddress, $fromName) {
                $message->to($toArr)
                        ->subject($subject)
                        ->from($fromAddress, $fromName);
            });

            // LOG SUCCESS to Activity Log
            activity('email-reminder')
                ->causedBy(Auth::user())
                ->withProperties([
                    'recipients' => $recipientEmails,
                    'subject' => $subject,
                    'total_expired' => $expiredProjects->count(),
                    'total_ending_soon' => $endingSoonProjects->count(),
                    'status' => 'success'
                ])
                ->log('Maintenance reminder email sent successfully');

            flash('Maintenance reminder email sent successfully to: ' . $recipientEmails)->success();
        } catch (\Exception $e) {
            // LOG FAILURE to Activity Log
            activity('email-reminder')
                ->causedBy(Auth::user())
                ->withProperties([
                    'recipients' => $recipientEmails,
                    'subject' => $subject,
                    'error_message' => $e->getMessage(),
                    'status' => 'failed'
                ])
                ->log('Failed to send maintenance reminder email');

            flash('Error sending email: ' . $e->getMessage())->error();
        }

        return redirect()->route('home');
    }

public function maintenance(Request $request)
{
    $title = 'Project Maintenance';
    $companyId = app(CompanyContext::class)->getActiveCompanyId();
    abort_unless($companyId, 403, 'An active company is required.');

    $tahun = $request->tahun;
    $pm_maintenance = $request->pm_maintenance;
    $customer = $request->customer;

    $projects = DB::table('m_project as p')
        ->leftJoin('project_top_maintenance as ptm', function ($join) {
            $join->on('ptm.project_id', '=', 'p.id_project')
                ->on('ptm.company_id', '=', 'p.company_id');
        })
        ->leftJoin('m_project_manager as pm', 'pm.id_pm', '=', 'p.pm_maintenance')
        ->select(
    'p.id_project',
    'p.nomor_spk',
    'p.nama_project',
    'p.tanggal_mulai_maintenance',
    'p.tanggal_akhir_maintenance',
    'p.status_maintenance',
    'p.customer',
    'pm.nama_pm as pm_maintenance_nama',
    DB::raw('COUNT(ptm.id) as total_ba'),
    DB::raw("COUNT(CASE WHEN ptm.status = 'paid' THEN 1 END) as total_paid")
)

        ->whereIn('p.status_maintenance', [1, 2])
        ->where('p.company_id', $companyId)

        // filter tahun
        ->when($tahun, function ($query) use ($tahun) {
            $query->whereYear('p.tanggal_akhir_maintenance', $tahun);
        })

        // filter PM (pakai ID, bukan nama)
        ->when($pm_maintenance, function ($query) use ($pm_maintenance) {
            $query->where('p.pm_maintenance', $pm_maintenance);
        })

        // filter Customer
        ->when($customer, function ($query) use ($customer) {
            $query->where('p.customer', $customer);
        })

        ->groupBy(
            'p.id_project',
            'p.nomor_spk',
            'p.nama_project',
            'p.tanggal_mulai_maintenance',
            'p.tanggal_akhir_maintenance',
            'p.status_maintenance',
            'p.customer',
            'pm.nama_pm'
        )
        ->orderBy('p.status_maintenance', 'asc')
        ->orderBy('p.tanggal_akhir_maintenance', 'asc')
        ->paginate(10)
        ->appends($request->query());

    $listPM = DB::table('m_project_manager as pm')
        ->join('m_project as p', 'p.pm_maintenance', '=', 'pm.id_pm')
        ->where('p.company_id', $companyId)
        ->where('pm.status', 1)
        ->where('pm.user_id', 2)
        ->select('pm.id_pm', 'pm.nama_pm')
        ->distinct()
        ->orderBy('pm.nama_pm')
        ->get();

    // dropdown customer
    $listCustomer = DB::table('m_customers')
        ->where('company_id', $companyId)
        ->where('status', 1)
        ->orderBy('name')
        ->pluck('name', 'name');

    // dropdown tahun
$listTahun = DB::table('m_project')
    ->where('company_id', $companyId)
    ->whereNotNull('tanggal_akhir_maintenance')
    ->selectRaw('DISTINCT YEAR(tanggal_akhir_maintenance) as tahun')
    ->orderBy('tahun', 'desc')
    ->pluck('tahun');

    // Count active projects per PM Maintenance
    $pmProjectCounts = DB::table('m_project as p')
        ->join('m_project_manager as pm', 'pm.id_pm', '=', 'p.pm_maintenance')
        ->where('p.company_id', $companyId)
        ->where('p.status_maintenance', 1)
        ->where('pm.status', 1)
        ->select('pm.nama_pm', DB::raw('COUNT(p.id_project) as total_projects'))
        ->groupBy('pm.nama_pm')
        ->orderBy('pm.nama_pm')
        ->get();

    return view('project.maintenance', compact('title', 'projects', 'listTahun', 'tahun','listPM','pm_maintenance', 'listCustomer', 'customer', 'pmProjectCounts'));
}



public function store(Request $request)
{
    // ================= VALIDASI =================
    $validated = $request->validate([
        'tanggal_spk' => 'required|date_format:Y-m-d',
        'nama_project' => 'required|string|max:255',
        'nomor_spk' => 'required|string|max:255',
        'link_dokumen' => config('filesystems.project_report_disk') === 'nextcloud'
            ? Project::nextcloudFolderValidationRules()
            : 'nullable|string|max:255',
        'keterangan' => 'nullable|string',

        'category' => 'required|exists:categories,id',
        'customer' => 'nullable|string',
        'sales' => 'nullable|string',

        'status_implementation' => 'required|exists:m_status,id_status',
        'status_maintenance' => 'nullable|exists:m_status,id_status',

        'pm_implementasi' => 'required|exists:m_project_manager,id_pm',
        'pm_maintenance' => 'required|exists:m_project_manager,id_pm',

        'tanggal_kom'                => 'nullable|date_format:Y-m-d',
        'tanggal_akhir_implementasi' => 'nullable|date_format:Y-m-d',
        'tanggal_mulai_maintenance'  => 'nullable|date_format:Y-m-d',
        'tanggal_akhir_maintenance'  => 'nullable|date_format:Y-m-d',
        'tipe_maintenance'           => 'nullable|string|in:Manage Service,PM-CM',
        'team_support'               => 'nullable|array',
        'team_support.*'             => 'exists:m_team_supports,id',

        // TOP IMPLEMENTASI (MASTER)
        'top_impl_total' => 'nullable|integer|min:1|max:20',
    ]);

    try {
        DB::transaction(function () use ($validated, $request) {

        // ================= SIMPAN PROJECT =================
        $validated['tahun'] = Carbon::createFromFormat(
            'Y-m-d',
            $validated['tanggal_spk']
        )->year;

        $validated['user_id'] = Auth::id();

        // default jika kosong
        $validated['top_impl_total'] = $validated['top_impl_total'] ?? 0;

        // Remove team_support from validated before creating project (it's a pivot)
        $teamSupportIds = $validated['team_support'] ?? [];
        unset($validated['team_support']);

        $project = Project::create($validated);

        // Sync team supports pivot
        $project->teamSupports()->sync($teamSupportIds);

        // ================= SIMPAN TOP IMPLEMENTASI =================
        if ($project->top_impl_total > 0) {

            $topData = $request->top_impl ?? [];

            for ($i = 1; $i <= $project->top_impl_total; $i++) {

                ProjectTopImplementasi::create([
                    'project_id'   => $project->id_project,
                    'top_ke'       => $i,
                    'tanggal_top'  => $topData[$i]['tanggal'] ?? null,
                    'status'       => $topData[$i]['status'] ?? 'planned',
                    'berita_acara' => $topData[$i]['berita_acara'] ?? null,
                ]);
            }
        }

        // Provision the external folder last so any database failure above
        // happens before Nextcloud is changed. A WebDAV failure rolls back
        // this database transaction. Refuse to reuse an existing directory:
        // the folder must belong to this new project only.
        if (config('filesystems.project_report_disk') === 'nextcloud') {
            $nextcloud = app(NextcloudWebDav::class);

            if ($nextcloud->projectFolderExists($project)) {
                throw ValidationException::withMessages([
                    'link_dokumen' => 'Folder Project "' . trim((string) $project->link_dokumen) . '" sudah ada di Nextcloud. Silakan gunakan nama folder lain.',
                ]);
            }

            $nextcloud->ensureProjectFolders($project);
            $project->forceFill([
                'nextcloud_folder_created' => true,
                'nextcloud_folder_created_at' => now(),
            ])->save();
        }
        });
    } catch (NextcloudWebDavException $e) {
        Log::warning('Pembuatan folder project di Nextcloud gagal.', [
            'folder' => $validated['link_dokumen'] ?? null,
            'user_id' => Auth::id(),
            'message' => $e->getMessage(),
        ]);

        return back()
            ->withInput()
            ->withErrors(['link_dokumen' => 'Folder Nextcloud gagal dibuat: ' . $e->getMessage()]);
    }

    $successMessage = config('filesystems.project_report_disk') === 'nextcloud'
        ? 'Project berhasil disimpan dan folder Nextcloud telah disiapkan.'
        : 'Project & TOP Implementasi berhasil disimpan';

    flash($successMessage)->success();
    if (Auth::user()->canAny(['view-project', 'edit-project'])) {
        return redirect()->route('project.index');
    }
    if (Auth::user()->canAny(['maintenance-project', 'edit-maintenance-project'])) {
        return redirect()->route('project.maintenance');
    }

    return redirect()->route('home');
}






    //
    public function index(Request $request)
    {
    $tipepm = [
        'implementasi' => 'Implementasi',
        'maintenance' => 'Maintenance'
    ];

    $query = Project::leftjoin('m_status as s', 'm_project.status_maintenance', '=', 's.id_status')
        ->leftjoin('m_status as ss', 'm_project.status_implementation', '=', 'ss.id_status')
        ->leftjoin('m_project_manager as pmi', 'm_project.pm_implementasi', '=', 'pmi.id_pm')
        ->leftjoin('m_project_manager as pmm', 'm_project.pm_maintenance', '=', 'pmm.id_pm')
        ->select(
            'm_project.id_project',
            'm_project.tanggal_spk',
            'm_project.tahun',
            'm_project.nama_project',
            'm_project.nomor_spk',
            'm_project.customer',
            'm_project.status_maintenance',
            's.nama_status as sta_m',
            'pmm.nama_pm as pm_maintenance',
            'm_project.status_implementation',
            'ss.nama_status as sta_i',
            'pmi.nama_pm as pm_implementasi'
        );
    
    // Filter status yang is_type = 1 (sesuai dengan kode existing)
    $query->where('s.is_type', 1)
          ->where('ss.is_type', 1)
          ->where('pmi.status', 1)
          ->where('pmm.status', 1);
    
    // Filter berdasarkan tipe (Implementasi/Maintenance)
    if ($request->has('status_maintenance') && !empty($request->status_maintenance)) {
        if ($request->status_maintenance == 'implementasi') {
            // Filter hanya project dengan status_implementation = 1
            $query->where('m_project.status_implementation', 1);
        } elseif ($request->status_maintenance == 'maintenance') {
            // Filter hanya project dengan status_maintenance = 1
            $query->where('m_project.status_maintenance', 1);
        }
    }
    
    // Search dengan OR (pakai grouping untuk aman)
    if ($request->has('search') && !empty($request->search)) {
        $query->where(function($q) use ($request) {
            $q->where('m_project.nama_project', 'like', '%'.$request->search.'%')
              ->orWhere('m_project.tahun', 'like', '%'.$request->search.'%');
        });
    }
    
    // Order by
    $query->orderBy('m_project.tanggal_spk', 'desc');
    
    // Paginate
    $projects = $query->paginate(15);
    
    $title = 'Manage Project Infodata'; 
    $statusma = \App\Status::where('is_type', 1)->pluck('nama_status', 'id_status');
    
    return view('project.index', compact('projects', 'title', 'statusma', 'tipepm'));
    }


/*    public function edit(Project $project)
    {
        $title = "Informasi Project Details";
        $project->load(['statusImplementation','statusMaintenance','mcategory']);
        $categories = Category::pluck('category_name', 'id');
        $mstatus = Status::pluck('nama_status','id_status');
        $mprojectmanager = Mprojectmanager::pluck('nama_pm','id_pm');
        return view('project.edit', compact('mprojectmanager','title','categories', 'project','mstatus'));
    }
*/


public function edit(Project $project)
{
    if (!Auth::user()->canEditProject($project)) {
        abort(403, 'Akses ditolak: Anda bukan PM Implementasi atau PM Maintenance untuk project ini. Hanya Admin, PM Implementasi, atau PM Maintenance yang dapat mengedit project ini.');
    }

    $title = 'Edit Project';

    $project->load([
        'topImplementasi',
        'topMaintenance' => function ($query) {
            $query->withoutGlobalScope(\App\Scopes\CompanyScope::class);
        },
        'reports' => function ($query) {
            $query->withoutGlobalScope(\App\Scopes\CompanyScope::class);
        },
        'teamSupports'
    ]);
    $clients = MCustomer::where('status', 1)->pluck('name', 'name');
    $saless = MSales::where('status', 1)->pluck('name', 'name');

    $categories = Category::pluck('category_name', 'id');
    $statusim   = Status::where('is_type', 1)->pluck('nama_status', 'id_status');
    $statusma = \App\Status::where('is_type',1)->pluck('nama_status','id_status');
    $mprojectmanager = Mprojectmanager::pluck('nama_pm', 'id_pm');
    $teamSupports = TeamSupport::where('status', 1)->pluck('name', 'id');
    $selectedTeamSupports = $project->teamSupports->pluck('id')->toArray();

    $isNextcloudDisk = config('filesystems.project_report_disk') === 'nextcloud';
    $nextcloudFolderExists = false;
    $nextcloudCheckError = null;
    $isNextcloudFolderLocked = false;

    if ($isNextcloudDisk && Project::isValidNextcloudFolderName($project->link_dokumen)) {
        try {
            $nextcloudFolderExists = app(NextcloudWebDav::class)->projectFolderExists($project);
            $isNextcloudFolderLocked = $nextcloudFolderExists;
        } catch (NextcloudWebDavException $e) {
            Log::warning('Pengecekan folder project di Nextcloud saat membuka halaman edit gagal.', [
                'project_id' => $project->id_project,
                'folder' => $project->link_dokumen,
                'user_id' => Auth::id(),
                'message' => $e->getMessage(),
            ]);
            $nextcloudCheckError = $e->getMessage();
            $isNextcloudFolderLocked = (bool) $project->nextcloud_folder_created;
        }
    }

    return view('project.edit', compact(
        'project',
        'title',
        'categories',
        'statusim',
        'statusma',
        'clients',
        'saless',
        'mprojectmanager',
        'teamSupports',
        'selectedTeamSupports',
        'isNextcloudDisk',
        'nextcloudFolderExists',
        'nextcloudCheckError',
        'isNextcloudFolderLocked'
    ));
}


public function update(Request $request, Project $project)
{
    if (!Auth::user()->canEditProject($project)) {
        abort(403, 'Akses ditolak: Anda bukan PM Implementasi atau PM Maintenance untuk project ini. Hanya Admin, PM Implementasi, atau PM Maintenance yang dapat mengedit project ini.');
    }

    if (
        config('filesystems.project_report_disk') === 'nextcloud'
        && !$request->has('link_dokumen')
        && Project::isValidNextcloudFolderName($project->link_dokumen)
    ) {
        $request->merge(['link_dokumen' => $project->link_dokumen]);
    }

    $request->validate([
        'pm_implementasi'          => 'required|exists:m_project_manager,id_pm',
        'pm_maintenance'           => 'required|exists:m_project_manager,id_pm',
        'nama_project'             => 'required|string|max:255',
        'nomor_spk'                => 'required|string|max:255',
        'tanggal_spk'              => 'required|date_format:Y-m-d',
        'tanggal_mulai_maintenance' => 'required|date_format:Y-m-d',
        'tanggal_akhir_maintenance' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai_maintenance',
        'link_dokumen'             => config('filesystems.project_report_disk') === 'nextcloud'
            ? Project::nextcloudFolderValidationRules()
            : 'nullable|string|max:255',
        'tipe_maintenance'         => 'nullable|string|in:Manage Service,PM-CM',
        'top_maintenance_total'    => 'required|integer|min:1|max:60',
        'top_maintenance_signer_total' => 'nullable|integer|min:0|max:10',
        'top_maintenance_notes'    => 'nullable|string|max:1000',
        'top_maintenance_signers'  => 'nullable|array',
        'top_maintenance_signers.*'=> 'nullable|array',
        'top_maintenance_signers.*.*' => 'nullable|in:1',
        'top_maintenance.*.status' => 'nullable|in:planned,wait_reporting,submitted,revision,paid',
        'team_support'             => 'nullable|array',
        'team_support.*'           => 'exists:m_team_supports,id',
        'project_report_total'     => 'nullable|integer|min:0|max:60',
        'project_report_period_type' => 'nullable|in:' . implode(',', ProjectReportPeriodGenerator::patterns()),
        'project_report_generate'  => 'nullable|boolean',
        'project_report_dates_edited' => 'nullable|boolean',
        'project_reports'          => 'nullable|array',
        'project_reports.*.start'  => 'nullable|date_format:Y-m-d',
        'project_reports.*.end'    => 'nullable|date_format:Y-m-d',
        'project_reports.*.submission_date' => 'nullable|date_format:Y-m-d',
        'project_reports.*.status' => 'nullable|in:open,progress,submitted,signoff',
        'project_reports.*.keterangan' => 'nullable|string|max:1000',
    ]);

    $reportPeriodType = $request->input('project_report_period_type', ProjectReportPeriodGenerator::MANUAL);
    $requestedReportTotal = (int) $request->input('project_report_total', 0);
    $periodSettingsChanged = $reportPeriodType !== ($project->project_report_period_type ?: ProjectReportPeriodGenerator::MANUAL)
        || $requestedReportTotal !== (int) $project->project_report_total;
    $shouldGenerateReportPeriods = $reportPeriodType !== ProjectReportPeriodGenerator::MANUAL
        && !$request->boolean('project_report_dates_edited')
        && ($request->boolean('project_report_generate') || $periodSettingsChanged);
    $generatedReportPeriods = $shouldGenerateReportPeriods
        ? app(ProjectReportPeriodGenerator::class)->generate(
            $request->tanggal_mulai_maintenance,
            $requestedReportTotal,
            $reportPeriodType
        )
        : [];

    // Synchronize the external folder tree before changing project data. When the
    // existing project folder still exists in Nextcloud, its name is locked and
    // only missing standard subdirectories are ensured. When it does not exist
    // yet, verify that the newly inputted folder name is not already taken.
    $nextcloudFolderUpdatedAt = $project->nextcloud_folder_created_at;
    $targetFolder = trim((string) $request->link_dokumen);
    if (config('filesystems.project_report_disk') === 'nextcloud') {
        try {
            $nextcloud = app(NextcloudWebDav::class);
            $currentFolder = trim((string) $project->link_dokumen);
            $currentFolderExists = Project::isValidNextcloudFolderName($currentFolder)
                ? $nextcloud->projectFolderExists($project, $currentFolder)
                : false;

            if ($currentFolderExists) {
                if ($targetFolder !== $currentFolder) {
                    return back()
                        ->withInput()
                        ->withErrors(['link_dokumen' => 'Folder Project di Nextcloud sudah ada dan tidak dapat diubah.']);
                }

                $nextcloud->ensureProjectFolders($project, $currentFolder);
                $nextcloudFolderUpdatedAt = $nextcloudFolderUpdatedAt ?: now();
            } else {
                if (
                    !$project->nextcloud_folder_created
                    && $project->getAttribute('nextcloud_integration_id') === null
                    && $project->company
                    && $project->company->current_nextcloud_integration_id !== null
                ) {
                    if ($project->getAttribute('nextcloud_root') === null) {
                        $project->nextcloud_root = $project->company->projectNextcloudRoot();
                    }
                    $project->nextcloud_integration_id = $project->company->current_nextcloud_integration_id;
                    $project->setRelation('nextcloudIntegration', $project->company->currentNextcloudIntegration);
                }

                if ($nextcloud->projectFolderExists($project, $targetFolder)) {
                    return back()
                        ->withInput()
                        ->withErrors(['link_dokumen' => 'Folder Project "' . $targetFolder . '" sudah ada di Nextcloud. Silakan gunakan nama folder lain.']);
                }

                $nextcloud->ensureProjectFolders($project, $targetFolder);
                $nextcloudFolderUpdatedAt = now();
            }
        } catch (NextcloudWebDavException $e) {
            Log::warning('Sinkronisasi folder project di Nextcloud saat edit gagal.', [
                'project_id' => $project->id_project,
                'folder' => $request->link_dokumen,
                'user_id' => Auth::id(),
                'message' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->withErrors(['link_dokumen' => 'Folder Nextcloud gagal disiapkan: ' . $e->getMessage()]);
        }
    }

    DB::transaction(function () use ($request, $project, $reportPeriodType, $generatedReportPeriods, $targetFolder, $nextcloudFolderUpdatedAt) {

        /* ===============================
         * 1️⃣ UPDATE PROJECT INFO
         * =============================== */
        $updatePayload = [
            'nama_project'                  => $request->nama_project,
            'nomor_spk'                     => $request->nomor_spk,
            'tanggal_spk'                   => $request->tanggal_spk,
            'status_implementation'         => $request->status_implementation,
            'status_maintenance'            => $request->status_maintenance,
            'customer'                      => $request->customer,
            'category'                      => $request->category,
            'pm_implementasi'               => $request->pm_implementasi,
            'pm_maintenance'                => $request->pm_maintenance,
            'sales'                         => $request->sales,
            'link_dokumen'                  => config('filesystems.project_report_disk') === 'nextcloud' ? $targetFolder : $request->link_dokumen,
            'nextcloud_folder_created'      => config('filesystems.project_report_disk') === 'nextcloud' ? true : (bool) $project->nextcloud_folder_created,
            'nextcloud_folder_created_at'   => config('filesystems.project_report_disk') === 'nextcloud' ? $nextcloudFolderUpdatedAt : $project->nextcloud_folder_created_at,
            'keterangan'                    => $request->keterangan,
            'tanggal_kom'                   => $request->tanggal_kom,
            'tanggal_akhir_implementasi'    => $request->tanggal_akhir_implementasi,
            'tanggal_mulai_maintenance'     => $request->tanggal_mulai_maintenance,
            'tanggal_akhir_maintenance'     => $request->tanggal_akhir_maintenance,
            'tipe_maintenance'              => $request->tipe_maintenance,
            'top_maintenance_signer_total'  => $request->top_maintenance_signer_total ?? 0,
            'top_maintenance_notes'         => $request->top_maintenance_notes ?? null,
            'project_report_period_type'    => $reportPeriodType,
        ];

        if (config('filesystems.project_report_disk') === 'nextcloud') {
            $company = $project->company;
            if ($project->getAttribute('nextcloud_root') !== null) {
                $updatePayload['nextcloud_root'] = $project->getAttribute('nextcloud_root');
            } elseif ($company) {
                $updatePayload['nextcloud_root'] = $company->projectNextcloudRoot();
            }

            if ($project->getAttribute('nextcloud_integration_id') !== null) {
                $updatePayload['nextcloud_integration_id'] = $project->getAttribute('nextcloud_integration_id');
            } elseif ($company && $company->current_nextcloud_integration_id !== null) {
                $updatePayload['nextcloud_integration_id'] = $company->current_nextcloud_integration_id;
            }
        }

        $project->update($updatePayload);

        // Sync team supports (many-to-many)
        $project->teamSupports()->sync($request->team_support ?? []);

        /* ===============================
         * 2️⃣ UPDATE TOP IMPLEMENTASI
         * =============================== */
        if ($request->filled('top_impl_total')) {

            $project->update([
                'top_impl_total' => $request->top_impl_total
            ]);

            $rows = $request->top_impl ?? [];

            for ($i = 1; $i <= $request->top_impl_total; $i++) {

                if (!isset($rows[$i])) continue;

                ProjectTopImplementasi::updateOrCreate(
                    [
                        'project_id' => $project->id_project,
                        'top_ke'     => $i,
                    ],
                    [
                        'tanggal_top'  => $rows[$i]['tanggal'] ?? null,
                        'status'       => $rows[$i]['status'] ?? 'planned',
                        'berita_acara' => $rows[$i]['berita_acara'] ?? null,
                    ]
                );
            }

            // hapus TOP yg dikurangi
            ProjectTopImplementasi::where('project_id', $project->id_project)
                ->where('top_ke', '>', $request->top_impl_total)
                ->delete();
        }

        /* ===============================
         * 3️⃣ UPDATE TOP MAINTENANCE
         * =============================== */
        if ($request->filled('top_maintenance_total')) {

            $project->update([
                'top_maintenance_total' => $request->top_maintenance_total
            ]);

            $rows = $request->top_maintenance ?? [];

            $signerRows = $request->top_maintenance_signers ?? [];

            for ($i = 1; $i <= $request->top_maintenance_total; $i++) {

                if (!isset($rows[$i]['start'])) continue;

                $signers = isset($signerRows[$i]) ? array_keys(array_filter($signerRows[$i], function ($value) {
                    return $value == '1';
                })) : [];

                ProjectTopMaintenance::updateOrCreate(
                    [
                        'project_id' => $project->id_project,
                        'top_ke'     => $i,
                    ],
                    [
                        'periode_start' => $rows[$i]['start'],
                        'periode_end'   => $rows[$i]['end'] ?? null,
                        'status'        => $rows[$i]['status'] ?? 'planned',
                        'keterangan'    => $rows[$i]['keterangan'] ?? null,
                        'signers'       => !empty($signers) ? json_encode($signers) : null,
                    ]
                );
            }

            ProjectTopMaintenance::where('project_id', $project->id_project)
                ->where('top_ke', '>', $request->top_maintenance_total)
                ->delete();
        }

        /* ===============================
         * 4️⃣ UPDATE PROJECT REPORTS
         * =============================== */
        if ($request->filled('project_report_total')) {

            $project->update([
                'project_report_total' => $request->project_report_total
            ]);

            $rows = $request->project_reports ?? [];

            for ($i = 1; $i <= $request->project_report_total; $i++) {

                if (!isset($rows[$i]) && !isset($generatedReportPeriods[$i])) continue;

                $row = $rows[$i] ?? [];

                $existingReport = \App\ProjectReport::where('project_id', $project->id_project)
                    ->where('report_ke', $i)
                    ->first();

                $newStatus = $row['status'] ?? 'open';

                $updatedReport = \App\ProjectReport::updateOrCreate(
                    [
                        'project_id' => $project->id_project,
                        'report_ke'  => $i,
                    ],
                    [
                        'period_start'    => isset($generatedReportPeriods[$i])
                            ? $generatedReportPeriods[$i]['start']
                            : ($row['start'] ?? null),
                        'period_end'      => isset($generatedReportPeriods[$i])
                            ? $generatedReportPeriods[$i]['end']
                            : ($row['end'] ?? null),
                        'submission_date' => $row['submission_date'] ?? null,
                        'status'          => $newStatus,
                        'keterangan'      => $row['keterangan'] ?? null,
                    ]
                );

                if ($existingReport && $existingReport->status !== $newStatus) {
                    ProjectReportStatusLog::create([
                        'project_report_id' => $updatedReport->id,
                        'user_id' => Auth::id(),
                        'old_status' => $existingReport->status,
                        'new_status' => $newStatus,
                    ]);
                }

                app(ProjectReportTeamFilesService::class)->ensureSlots($updatedReport);
            }

            \App\ProjectReport::where('project_id', $project->id_project)
                ->where('report_ke', '>', $request->project_report_total)
                ->delete();
        }
    });

    $successMessage = config('filesystems.project_report_disk') === 'nextcloud'
        ? 'Project berhasil diperbarui dan struktur folder Nextcloud telah dilengkapi.'
        : 'Project berhasil diperbarui';

    flash($successMessage)->success();
    return redirect()->back();
}




    public function show(Project $project)
    {
        $title = "Informasi Detail Project";
        $project->load(['statusImplementation','statusMaintenance','mcategory','mPMImplementasi','mPMMaintenance','teamSupports','reports.comments.user','reports.statusLogs.user']);
        return view('project.show', compact('title', 'project'));
    }



    public function destroy($project)
    {
    // atau jika menggunakan route model binding
    // public function destroy(Project $project)
        $project = Project::findOrFail($project);
        $project->delete();
    
        return redirect()->route('project.index')
        ->with('success', 'Project deleted successfully');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $project = new Project();
        $project->tanggal_spk = '1900-01-01';
        $project->tanggal_kom = '1900-01-01';
        $project->tanggal_akhir_implementasi = '1900-01-01';
        $project->tanggal_mulai_maintenance = '1900-01-01';
        $project->tanggal_akhir_maintenance = '1900-01-01';
        
        $defaultValue = \App\Mprojectmanager::where('nama_pm', 'Belum ada PM')->first();
        if ($defaultValue) {
            $project->pm_maintenance = $defaultValue->id_pm;
        }

        $clients = MCustomer::where('status', 1)->pluck('name', 'name');
        $saless = MSales::where('status', 1)->pluck('name', 'name');

        $title = 'Tambah Project Baru';
        $categories = Category::pluck('category_name', 'id');
        $statusim = \App\Status::where('is_type',1)->pluck('nama_status','id_status');
        $statusma = \App\Status::where('is_type',1)->pluck('nama_status','id_status');
        $mprojectmanager = \App\Mprojectmanager::pluck('nama_pm','id_pm');
        $teamSupports = TeamSupport::where('status', 1)->pluck('name', 'id');
        $selectedTeamSupports = [];
        
        return view('project.create', compact('project','categories','statusim','statusma','title','mprojectmanager','clients','saless', 'teamSupports', 'selectedTeamSupports'));
       
    }


    public function reportMonitoring(Request $request)
    {
        $request->validate([
            'customer' => 'nullable|string|max:255',
            'project' => 'nullable|integer|min:1',
            'tab' => 'nullable|in:all,action',
            'scope' => 'nullable|in:active,all',
        ]);

        $activeTab = $request->query('tab', 'all');
        $projectScope = $request->query('scope') === 'active' ? 'active' : 'all';
        $selectedCustomer = trim((string) $request->query('customer', ''));
        $selectedCustomer = $selectedCustomer !== '' ? $selectedCustomer : null;
        $requestedProjectId = $request->filled('project')
            ? (int) $request->query('project')
            : null;

        $reportFilter = function ($query) use ($activeTab) {
            if ($activeTab === 'action') {
                $query->where('status', '<>', 'signoff')
                    ->where(function ($reportQuery) {
                        $reportQuery->whereNull('uploaded_file')
                            ->orWhere('uploaded_file', '');
                    });
            }

            return $query;
        };

        $baseProjectsQuery = Project::query()
            ->when($selectedCustomer !== null, function ($query) use ($selectedCustomer) {
                $query->where('customer', $selectedCustomer);
            });

        $activeProjectCount = (clone $baseProjectsQuery)
            ->where('status_maintenance', 1)
            ->count();
        $allProjectCount = (clone $baseProjectsQuery)->count();

        $projectOptions = (clone $baseProjectsQuery)
            ->when($projectScope === 'active', function ($query) {
                $query->where('status_maintenance', 1);
            })
            ->orderBy('nama_project')
            ->get(['id_project', 'nama_project', 'customer', 'nomor_spk', 'status_maintenance']);

        $projectTotal = $projectOptions->count();
        $selectedProject = null;

        if ($requestedProjectId !== null) {
            $selectedProject = $projectOptions->firstWhere('id_project', $requestedProjectId);
        }
        if (!$selectedProject) {
            $selectedProject = $projectOptions->first();
        }

        $selectedProjectId = $selectedProject ? $selectedProject->id_project : null;
        $selectedProjectIndex = 0;
        if ($selectedProject) {
            $foundIndex = $projectOptions->search(function ($project) use ($selectedProjectId) {
                return (int) $project->id_project === (int) $selectedProjectId;
            });
            $selectedProjectIndex = $foundIndex === false ? 0 : $foundIndex;
        }

        $previousProjectId = $selectedProject && $selectedProjectIndex > 0
            ? $projectOptions[$selectedProjectIndex - 1]->id_project
            : null;
        $nextProjectId = $selectedProject && $selectedProjectIndex < $projectTotal - 1
            ? $projectOptions[$selectedProjectIndex + 1]->id_project
            : null;

        $reports = collect();
        if ($selectedProjectId) {
            $selectedProject = Project::with([
                'comments.user',
                'teamSupports',
                'reports' => function ($query) use ($reportFilter) {
                    $reportFilter($query);
                    $query->with(['comments.user', 'teamFiles.teamSupport', 'notifications'])
                        ->orderByRaw('period_end IS NULL')
                        ->orderBy('period_end')
                        ->orderBy('report_ke');
                },
            ])->find($selectedProjectId);

            $reports = $selectedProject ? $selectedProject->reports : collect();
        }

        $reportCountBase = ProjectReport::query()
            ->whereHas('project', function ($query) use ($selectedCustomer, $projectScope) {
                $query->when($selectedCustomer !== null, function ($projectQuery) use ($selectedCustomer) {
                    $projectQuery->where('customer', $selectedCustomer);
                });

                if ($projectScope === 'active') {
                    $query->where('status_maintenance', 1);
                }
            });

        $allReportsCount = (clone $reportCountBase)->count();
        $actionReportsCount = (clone $reportCountBase)
            ->where('status', '<>', 'signoff')
            ->where(function ($query) {
                $query->whereNull('uploaded_file')
                    ->orWhere('uploaded_file', '');
            })
            ->count();

        $customerOptions = Project::query()
            ->whereNotNull('customer')
            ->where('customer', '<>', '')
            ->distinct()
            ->orderBy('customer')
            ->pluck('customer');

        $selectedProjectNumber = $selectedProject ? $selectedProjectIndex + 1 : 0;
        $title = 'Monitoring Laporan';
        $mentionUsers = app(MentionService::class)
            ->users(app(CompanyContext::class)->getActiveCompanyId());
        return view('project.monitoring-laporan', compact(
            'reports',
            'title',
            'customerOptions',
            'projectOptions',
            'projectTotal',
            'selectedProject',
            'selectedCustomer',
            'selectedProjectId',
            'selectedProjectNumber',
            'previousProjectId',
            'nextProjectId',
            'activeTab',
            'projectScope',
            'activeProjectCount',
            'allProjectCount',
            'allReportsCount',
            'actionReportsCount',
            'mentionUsers'
        ));
    }

    public function reportMonitoringUpdate(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:project_reports,id',
            'field' => 'required|in:status',
            'value' => 'nullable|string'
        ]);

        $report = ProjectReport::findOrFail($request->id);
        $oldStatus = $report->status;
        $newStatus = $request->value;

        if ($oldStatus !== $newStatus) {
            $report->status = $newStatus;
            $report->save();

            ProjectReportStatusLog::create([
                'project_report_id' => $report->id,
                'user_id' => Auth::id(),
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ]);

            $statusNote = sprintf(
                'Laporan %s: Status changed from %s to %s oleh %s',
                $report->report_ke,
                ucfirst($oldStatus),
                ucfirst($newStatus),
                Auth::user()->name ?? 'Unknown'
            );

            ProjectComment::create([
                'project_id' => $report->project_id,
                'user_id' => Auth::id(),
                'comment' => $statusNote,
            ]);

            return response()->json(['success' => true, 'reload' => true]);
        }

        return response()->json(['success' => true]);
    }

    public function reportReminderResend(ProjectReport $report, ProjectReportPeriodReminder $reminder)
    {
        abort_unless(
            Auth::user()->can('send-maintenance-reminder') || Auth::user()->can('monitoring-laporan-upload-laporan'),
            403
        );

        if ($report->status === 'signoff' || $report->uploaded_file) {
            flash('Reminder tidak diperlukan karena laporan sudah signoff atau file sudah tersedia.')->info();
            return back();
        }

        $notification = $reminder->send($report, true);

        if ($notification->status === 'sent') {
            flash('Reminder periode laporan berhasil dikirim ulang.')->success();
        } else {
            flash('Reminder belum berhasil dikirim: ' . $notification->error_message)->error();
        }

        return back();
    }

    public function reportCommentStore(Request $request, ProjectReport $report)
    {
        $request->validate([
            'comment' => 'required|string'
        ]);

        ProjectReportComment::create([
            'project_report_id' => $report->id,
            'user_id' => Auth::id(),
            'comment' => $request->comment,
        ]);

        flash('Komentar laporan berhasil disimpan!')->success();
        return back();
    }

    public function reportUploadForm(ProjectReport $report)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($report->status === 'signoff', 403);

        $teamFiles = app(ProjectReportTeamFilesService::class)->ensureSlots($report);
        if ($teamFiles->isNotEmpty()) {
            $report->loadMissing('project');
            return view('project.report-upload-teams', compact('report', 'teamFiles'));
        }

        $uploadFileName = $report->uploadFilename();

        return view('project.report-upload', compact('report', 'uploadFileName'));
    }

    public function reportUpload(Request $request, ProjectReport $report)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($report->status === 'signoff', 403);
        abort_if(app(ProjectReportTeamFilesService::class)->ensureSlots($report)->isNotEmpty(), 409, 'Gunakan slot upload team untuk laporan ini.');

        $maxUploadKb = intval(config('filesystems.project_report_max_upload_kb', 51200));
        $uploadFile = $request->file('upload_file');

        if ($uploadFile && !$uploadFile->isValid()) {
            $errorCode = $uploadFile->getError();
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi upload_max_filesize pada konfigurasi PHP.',
                UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas MAX_FILE_SIZE pada form.',
                UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Periksa koneksi lalu coba kembali.',
                UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diterima oleh server.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary upload PHP tidak tersedia.',
                UPLOAD_ERR_CANT_WRITE => 'PHP tidak dapat menulis file ke folder temporary.',
                UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP.',
            ];
            $errorMessage = $uploadErrors[$errorCode] ?? 'PHP menolak file karena kesalahan upload yang tidak dikenal.';

            Log::warning('Project report upload rejected by PHP.', [
                'report_id' => $report->id,
                'error_code' => $errorCode,
                'upload_tmp_dir' => ini_get('upload_tmp_dir'),
                'system_tmp_dir' => sys_get_temp_dir(),
                'temporary_directory_exists' => is_dir(sys_get_temp_dir()),
                'temporary_directory_writable' => is_writable(sys_get_temp_dir()),
            ]);

            return back()->withErrors([
                'upload_file' => $errorMessage . ' (kode upload PHP: ' . $errorCode . ')',
            ]);
        }

        $request->validate([
            'upload_file' => 'required|file|mimes:pdf|max:' . $maxUploadKb
        ], [
            'upload_file.uploaded' => 'File gagal diterima oleh PHP. Pastikan ukuran file tidak melebihi batas upload server dan coba kembali.',
            'upload_file.max' => 'Ukuran PDF tidak boleh melebihi ' . number_format($maxUploadKb / 1024) . ' MB.',
            'upload_file.mimes' => 'File laporan harus berformat PDF.',
        ]);

        $downloadFileName = $report->uploadFilename();
        if (!$downloadFileName) {
            return back()->withErrors([
                'upload_file' => 'Periode mulai dan periode selesai harus diisi sebelum laporan dapat diupload.',
            ]);
        }

        if ($request->hasFile('upload_file')) {
            $disk = config('filesystems.project_report_disk', 'public');
            $upload = $request->file('upload_file');
            $storageFileName = $report->storageFilename();
            $oldPath = $report->uploaded_file;
            $oldDisk = $report->uploaded_disk ?: 'public';

            if ($disk === 'nextcloud') {
                try {
                    $nextcloud = app(\App\Services\NextcloudWebDav::class);
                    $path = $nextcloud->reportPath($report, $storageFileName);
                    $nextcloud->upload($upload->getRealPath(), $path, $report->project);
                } catch (\App\Services\NextcloudWebDavException $e) {
                    flash('Upload ke Nextcloud gagal: ' . $e->getMessage())->error();
                    return back()->withInput();
                }
            } else {
                $directory = trim(config('filesystems.project_report_path', 'project_reports/files'), '/');
                $path = $upload->storeAs($directory, $storageFileName, $disk);
                if (!$path) {
                    flash('File laporan gagal disimpan ke storage.')->error();
                    return back()->withInput();
                }
            }

            $report->uploaded_file = $path;
            $report->uploaded_disk = $disk;
            $report->uploaded_original_name = $downloadFileName;

            try {
                $report->save();
            } catch (\Throwable $e) {
                $uploadedToNewPath = !$oldPath || $oldPath !== $path || $oldDisk !== $disk;
                if ($uploadedToNewPath) {
                    $this->deleteProjectReportFile($disk, $path, $report->id, 'rollback', $report->project);
                }

                Log::error('Project report metadata could not be saved after upload.', [
                    'report_id' => $report->id,
                    'disk' => $disk,
                    'path' => $path,
                    'exception' => $e,
                ]);

                $message = $uploadedToNewPath
                    ? 'File belum dapat disimpan karena terjadi kesalahan pada database. File baru sudah dibatalkan; silakan coba kembali.'
                    : 'Metadata laporan belum dapat diperbarui karena terjadi kesalahan pada database; silakan coba kembali.';
                flash($message)->error();
                return back()->withInput();
            }

            if ($oldPath && ($oldPath !== $path || $oldDisk !== $disk)) {
                $this->deleteProjectReportFile($oldDisk, $oldPath, $report->id, 'replacement', $report->project);
            }
        }

        flash('File laporan berhasil diupload!')->success();
        return redirect()->route('project.report.upload.form', $report->id);
    }

    public function reportRegisterNextcloud(Request $request, ProjectReport $report)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($report->status === 'signoff', 403);
        abort_if(app(ProjectReportTeamFilesService::class)->ensureSlots($report)->isNotEmpty(), 409, 'Gunakan slot Nextcloud per team untuk laporan ini.');

        $request->validate([
            'existing_file_name' => ['required', 'string', 'max:255', 'regex:/\.pdf$/i'],
        ], [
            'existing_file_name.required' => 'Nama file PDF di Nextcloud wajib diisi.',
            'existing_file_name.max' => 'Nama file maksimal 255 karakter.',
            'existing_file_name.regex' => 'File yang dapat dihubungkan harus berformat PDF.',
        ]);

        $fileName = trim($request->input('existing_file_name'));
        if ($fileName !== basename($fileName) || strpos($fileName, '/') !== false || strpos($fileName, '\\') !== false) {
            return back()->withErrors([
                'existing_file_name' => 'Masukkan nama file saja, tanpa folder, path, atau shared link.',
            ])->withInput();
        }

        $report->loadMissing('project');

        try {
            $nextcloud = app(NextcloudWebDav::class);
            $path = $nextcloud->reportPath($report, $fileName);
            $metadata = $nextcloud->fileMetadata($path, $report->project);
        } catch (NextcloudWebDavException $e) {
            return back()->withErrors([
                'existing_file_name' => 'Pemeriksaan Nextcloud gagal: ' . $e->getMessage(),
            ])->withInput();
        }

        if (!$metadata['exists']) {
            return back()->withErrors([
                'existing_file_name' => 'File tidak ditemukan pada folder 30_Preventive_Maintenance project ini.',
            ])->withInput();
        }

        if ($metadata['is_collection']) {
            return back()->withErrors([
                'existing_file_name' => 'Objek yang ditemukan adalah folder, bukan file PDF.',
            ])->withInput();
        }

        if ($metadata['size'] === 0) {
            return back()->withErrors([
                'existing_file_name' => 'File ditemukan, tetapi ukurannya 0 byte.',
            ])->withInput();
        }

        $contentType = strtolower((string) $metadata['content_type']);
        if ($contentType !== '' && strpos($contentType, 'application/pdf') === false && strpos($contentType, 'application/octet-stream') === false) {
            return back()->withErrors([
                'existing_file_name' => 'Objek ditemukan, tetapi tipe file dari Nextcloud bukan PDF.',
            ])->withInput();
        }

        $usedByReport = ProjectReport::query()
            ->where('id', '<>', $report->id)
            ->where('uploaded_disk', 'nextcloud')
            ->where('uploaded_file', $path)
            ->first();

        if ($usedByReport) {
            return back()->withErrors([
                'existing_file_name' => 'File ini sudah terhubung ke laporan #' . $usedByReport->report_ke . ' pada data lain.',
            ])->withInput();
        }

        DB::transaction(function () use ($report, $path, $fileName) {
            $report->uploaded_file = $path;
            $report->uploaded_disk = 'nextcloud';
            $report->uploaded_original_name = $fileName;
            $report->save();

            ProjectReportComment::create([
                'project_report_id' => $report->id,
                'user_id' => Auth::id(),
                'comment' => 'File Nextcloud dihubungkan ke laporan: ' . $fileName,
            ]);
        });

        $sizeLabel = $metadata['size'] !== null
            ? ' (' . number_format($metadata['size'] / 1024 / 1024, 2) . ' MB)'
            : '';
        flash('File Nextcloud berhasil diverifikasi dan dihubungkan' . $sizeLabel . '.')->success();

        return redirect()->route('project.report.upload.form', $report->id);
    }

    public function reportTeamFileUpload(Request $request, ProjectReport $report, ProjectReportTeamFile $teamFile)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($report->status === 'signoff', 403);
        $this->guardTeamFile($report, $teamFile);

        $maxUploadKb = intval(config('filesystems.project_report_max_upload_kb', 51200));
        $request->validate([
            'upload_file' => 'required|file|mimes:pdf|max:' . $maxUploadKb,
        ], [
            'upload_file.uploaded' => 'File gagal diterima oleh PHP. Periksa batas ukuran upload server lalu coba kembali.',
            'upload_file.max' => 'Ukuran PDF tidak boleh melebihi ' . number_format($maxUploadKb / 1024) . ' MB.',
            'upload_file.mimes' => 'File laporan team harus berformat PDF.',
        ]);

        $teamFile->loadMissing(['report.project', 'teamSupport']);
        $upload = $request->file('upload_file');
        $fileName = $teamFile->uploadFilename();
        if (!$fileName) {
            return back()->withErrors(['upload_file' => 'Periode laporan harus lengkap sebelum file dapat diupload.'])
                ->with('team_file_error', $teamFile->id);
        }

        $disk = config('filesystems.project_report_disk', 'public');
        $oldPath = $teamFile->uploaded_file;
        $oldDisk = $teamFile->uploaded_disk ?: 'public';

        try {
            if ($disk === 'nextcloud') {
                $nextcloud = app(NextcloudWebDav::class);
                $path = $nextcloud->reportTeamPath($teamFile, $fileName);
                $nextcloud->upload($upload->getRealPath(), $path, $teamFile->report->project);
            } else {
                $directory = trim(config('filesystems.project_report_path', 'project_reports/files'), '/');
                $path = $upload->storeAs($directory, $fileName, $disk);
                if (!$path) {
                    throw new \RuntimeException('File laporan team gagal disimpan ke storage.');
                }
            }
        } catch (NextcloudWebDavException $e) {
            return back()->withErrors(['upload_file' => 'Upload ke Nextcloud gagal: ' . $e->getMessage()])
                ->with('team_file_error', $teamFile->id);
        } catch (\Throwable $e) {
            Log::error('Project team report upload failed.', ['team_file_id' => $teamFile->id, 'exception' => $e]);
            return back()->withErrors(['upload_file' => 'File laporan team gagal disimpan. Silakan coba kembali.'])
                ->with('team_file_error', $teamFile->id);
        }

        $teamFile->uploaded_file = $path;
        $teamFile->uploaded_disk = $disk;
        $teamFile->uploaded_original_name = $fileName;
        $teamFile->file_size = $upload->getSize();
        $teamFile->uploaded_by = Auth::id();
        $teamFile->uploaded_at = now();

        try {
            DB::transaction(function () use ($teamFile, $fileName) {
                $teamFile->save();
                ProjectReportComment::create([
                    'project_report_id' => $teamFile->project_report_id,
                    'user_id' => Auth::id(),
                    'comment' => 'File team ' . optional($teamFile->teamSupport)->name . ' diupload: ' . $fileName,
                ]);
            });
        } catch (\Throwable $e) {
            $uploadedToNewPath = !$oldPath || $oldPath !== $path || $oldDisk !== $disk;
            if ($uploadedToNewPath) {
                $this->deleteProjectReportFile($disk, $path, $report->id, 'team-file-rollback', $teamFile->report->project);
            }
            Log::error('Project team report metadata could not be saved.', ['team_file_id' => $teamFile->id, 'exception' => $e]);
            return back()->withErrors(['upload_file' => 'Metadata file team gagal disimpan. Silakan coba kembali.'])
                ->with('team_file_error', $teamFile->id);
        }

        if ($oldPath && ($oldPath !== $path || $oldDisk !== $disk)) {
            $this->deleteProjectReportFile($oldDisk, $oldPath, $report->id, 'team-file-replacement', $teamFile->report->project);
        }

        flash('Laporan ' . optional($teamFile->teamSupport)->name . ' berhasil diupload.')->success();
        return redirect()->route('project.report.upload.form', $report->id);
    }

    public function reportTeamFileRegisterNextcloud(Request $request, ProjectReport $report, ProjectReportTeamFile $teamFile)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($report->status === 'signoff', 403);
        $this->guardTeamFile($report, $teamFile);

        $request->validate([
            'existing_file_name' => ['required', 'string', 'max:255', 'regex:/\.pdf$/i'],
        ], [
            'existing_file_name.required' => 'Nama file PDF di Nextcloud wajib diisi.',
            'existing_file_name.max' => 'Nama file maksimal 255 karakter.',
            'existing_file_name.regex' => 'File yang dapat dihubungkan harus berformat PDF.',
        ]);

        $fileName = trim($request->input('existing_file_name'));
        if ($fileName !== basename($fileName) || strpos($fileName, '/') !== false || strpos($fileName, '\\') !== false) {
            return back()->withErrors(['existing_file_name' => 'Masukkan nama file saja, tanpa folder, path, atau shared link.'])
                ->withInput()->with('team_file_error', $teamFile->id);
        }

        $teamFile->loadMissing(['report.project', 'teamSupport']);
        try {
            $nextcloud = app(NextcloudWebDav::class);
            $path = $nextcloud->reportTeamPath($teamFile, $fileName);
            $metadata = $nextcloud->fileMetadata($path, $teamFile->report->project);
        } catch (NextcloudWebDavException $e) {
            return back()->withErrors(['existing_file_name' => 'Pemeriksaan Nextcloud gagal: ' . $e->getMessage()])
                ->withInput()->with('team_file_error', $teamFile->id);
        }

        $metadataError = $this->nextcloudPdfMetadataError($metadata);
        if ($metadataError) {
            return back()->withErrors(['existing_file_name' => $metadataError])
                ->withInput()->with('team_file_error', $teamFile->id);
        }

        $usedByTeam = ProjectReportTeamFile::query()
            ->where('id', '<>', $teamFile->id)
            ->where('uploaded_disk', 'nextcloud')
            ->where('uploaded_file', $path)
            ->first();
        $usedByLegacy = ProjectReport::query()
            ->where('uploaded_disk', 'nextcloud')
            ->where('uploaded_file', $path)
            ->first();
        if ($usedByTeam || $usedByLegacy) {
            return back()->withErrors(['existing_file_name' => 'File Nextcloud ini sudah terhubung ke laporan lain.'])
                ->withInput()->with('team_file_error', $teamFile->id);
        }

        DB::transaction(function () use ($teamFile, $path, $fileName, $metadata) {
            $teamFile->uploaded_file = $path;
            $teamFile->uploaded_disk = 'nextcloud';
            $teamFile->uploaded_original_name = $fileName;
            $teamFile->file_size = $metadata['size'];
            $teamFile->uploaded_by = Auth::id();
            $teamFile->uploaded_at = now();
            $teamFile->save();

            ProjectReportComment::create([
                'project_report_id' => $teamFile->project_report_id,
                'user_id' => Auth::id(),
                'comment' => 'File Nextcloud team ' . optional($teamFile->teamSupport)->name . ' dihubungkan: ' . $fileName,
            ]);
        });

        flash('File Nextcloud untuk team ' . optional($teamFile->teamSupport)->name . ' berhasil dihubungkan.')->success();
        return redirect()->route('project.report.upload.form', $report->id);
    }

    public function reportTeamFileDownload(ProjectReport $report, ProjectReportTeamFile $teamFile)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        $this->guardTeamFile($report, $teamFile);
        abort_unless($teamFile->uploaded_file, 404);
        $teamFile->loadMissing('report.project');

        return $this->streamInlinePdf(
            $teamFile->uploaded_disk ?: 'public',
            $teamFile->uploaded_file,
            $teamFile->uploaded_original_name ?: basename($teamFile->uploaded_file),
            $teamFile->report->project
        );
    }

    public function reportTeamFileAssignLegacy(ProjectReport $report, ProjectReportTeamFile $teamFile)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($report->status === 'signoff', 403);
        $this->guardTeamFile($report, $teamFile);
        abort_unless($report->uploaded_file, 422, 'Tidak ada file existing yang dapat dipetakan.');
        abort_if($teamFile->uploaded_file, 422, 'Team ini sudah memiliki file.');

        $teamFile->loadMissing('teamSupport');
        DB::transaction(function () use ($report, $teamFile) {
            $teamFile->uploaded_file = $report->uploaded_file;
            $teamFile->uploaded_disk = $report->uploaded_disk;
            $teamFile->uploaded_original_name = $report->uploaded_original_name;
            $teamFile->uploaded_by = Auth::id();
            $teamFile->uploaded_at = now();
            $teamFile->save();

            $report->uploaded_file = null;
            $report->uploaded_disk = null;
            $report->uploaded_original_name = null;
            $report->save();

            ProjectReportComment::create([
                'project_report_id' => $report->id,
                'user_id' => Auth::id(),
                'comment' => 'File existing dipetakan ke team ' . optional($teamFile->teamSupport)->name . '.',
            ]);
        });

        flash('File existing berhasil dipetakan ke team ' . optional($teamFile->teamSupport)->name . '.')->success();
        return redirect()->route('project.report.upload.form', $report->id);
    }

    private function guardTeamFile(ProjectReport $report, ProjectReportTeamFile $teamFile)
    {
        abort_unless((int) $teamFile->project_report_id === (int) $report->id, 404);
    }

    private function nextcloudPdfMetadataError(array $metadata)
    {
        if (!$metadata['exists']) {
            return 'File tidak ditemukan pada folder 30_Preventive_Maintenance project ini.';
        }
        if ($metadata['is_collection']) {
            return 'Objek yang ditemukan adalah folder, bukan file PDF.';
        }
        if ($metadata['size'] === 0) {
            return 'File ditemukan, tetapi ukurannya 0 byte.';
        }

        $contentType = strtolower((string) $metadata['content_type']);
        if ($contentType !== '' && strpos($contentType, 'application/pdf') === false && strpos($contentType, 'application/octet-stream') === false) {
            return 'Objek ditemukan, tetapi tipe file dari Nextcloud bukan PDF.';
        }

        return null;
    }

    private function deleteProjectReportFile($disk, $path, $reportId, $reason, Project $project)
    {
        try {
            if ($disk === 'nextcloud') {
                app(\App\Services\NextcloudWebDav::class)->delete($path, $project);
            } else {
                Storage::disk($disk)->delete($path);
            }
        } catch (\Throwable $e) {
            Log::warning('Project report file cleanup failed.', [
                'report_id' => $reportId,
                'disk' => $disk,
                'path' => $path,
                'reason' => $reason,
                'exception' => $e,
            ]);
        }
    }

    public function reportDownload(ProjectReport $report)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($report->uploaded_file, 404);
        $report->loadMissing('project');

        return $this->streamInlinePdf(
            $report->uploaded_disk ?: 'public',
            $report->uploaded_file,
            $report->uploaded_original_name ?: basename($report->uploaded_file),
            $report->project
        );
    }

    public function monitoringBA(Request $request)
    {
        $data = $this->buildMonitoringBADashboardData($request);

        return view('project.monitoring-ba', $data);
    }

    private function buildMonitoringBADashboardData(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $pm_maintenance = $request->query('pm_maintenance');
        $activeTab = in_array($request->query('tab'), ['progress', 'open', 'paid'], true) ? $request->query('tab') : 'progress';
        $healthFilter = in_array($request->query('health'), ['all', 'attention', 'overdue'], true) ? $request->query('health') : 'all';
        $sortBy = in_array($request->query('sort'), ['priority', 'name', 'progress_asc', 'progress_desc'], true) ? $request->query('sort') : 'priority';
        $selectedProjectId = $request->filled('project_id') ? (int) $request->query('project_id') : null;

        $projectsQuery = Project::with([
            'mPMMaintenance',
            'topMaintenance' => function ($q) {
                $q->orderBy('top_ke', 'asc');
            },
            'topMaintenance.comments.user',
            'topMaintenance.statusLogs.user',
            'comments.user',
        ])->where('status_maintenance', 1);

        if ($pm_maintenance) {
            $projectsQuery->where('pm_maintenance', $pm_maintenance);
        }

        if ($search !== '') {
            $projectsQuery->where('nama_project', 'like', "%{$search}%");
        }

        $allMatchingProjects = $projectsQuery->get();

        $today = \Carbon\Carbon::today();
        $threeMonthsAgo = $today->copy()->subMonths(3);
        $canUploadBA = Auth::user()->can('monitoring-laporan-upload-laporan')
            && Auth::user()->can('edit-monitoring-ba');

        $globalCounts = [
            'total_projects' => $allMatchingProjects->count(),
            'total_ba' => 0,
            'total_registered_ba' => 0,
            'selesai' => 0,
            'berjalan' => 0,
            'overdue' => 0,
        ];

        $filterCounts = [
            'all' => $allMatchingProjects->count(),
            'attention' => 0,
            'overdue' => 0,
        ];

        $blockerKeywords = ['kendala', 'hambatan', 'revisi', 'revision', 'overdue', 'terlambat', 'belum', 'tunggu', 'menunggu', 'reject', 'gagal', 'pending', 'masalah', 'issue', 'blokir', 'hold'];
        $latestTimestamp = null;
        $trackLatest = function ($dt) use (&$latestTimestamp) {
            if (!$dt) {
                return;
            }
            $carbon = $dt instanceof \Carbon\Carbon ? $dt : \Carbon\Carbon::parse($dt);
            if ($latestTimestamp === null || $carbon->gt($latestTimestamp)) {
                $latestTimestamp = $carbon;
            }
        };

        $projectItems = $allMatchingProjects->map(function ($project) use ($today, $threeMonthsAgo, $canUploadBA, $blockerKeywords, &$globalCounts, &$filterCounts, $trackLatest) {
            $bas = $project->topMaintenance->sortBy('top_ke')->values();
            $signerTotal = (int) ($project->top_maintenance_signer_total ?? 0);
            $signerLabels = !empty($project->top_maintenance_notes)
                ? array_values(array_filter(array_map('trim', explode(';', $project->top_maintenance_notes)), function ($v) { return $v !== ''; }))
                : [];

            $selesaiCount = 0;
            $berjalanCount = 0;
            $overdueCount = 0;
            $overdueSevereCount = 0;
            $berjalanSevereCount = 0;
            $revisionCount = 0;
            $waitReportingCount = 0;
            $unpaidCount = 0;
            $statusCounts = [
                'planned' => 0,
                'wait_reporting' => 0,
                'submitted' => 0,
                'revision' => 0,
                'paid' => 0,
            ];
            $minPendingEnd = null;

            $baPayloads = [];
            $timelineEvents = [];
            $allComments = [];

            foreach ($bas as $ba) {
                $trackLatest($ba->updated_at);

                $selectedSigners = json_decode($ba->signers ?? '[]', true);
                if (!is_array($selectedSigners)) {
                    $selectedSigners = [];
                }
                $selectedSigners = array_values(array_unique(array_map('intval', $selectedSigners)));
                $signedCount = count($selectedSigners);

                $endDate = $ba->periode_end ? \Carbon\Carbon::parse($ba->periode_end)->startOfDay() : null;
                $startDate = $ba->periode_start ? \Carbon\Carbon::parse($ba->periode_start)->startOfDay() : null;

                $isPaid = $ba->status === 'paid';
                $isPastDue = !$isPaid && $endDate !== null && $endDate->lte($today);
                $isSevereOverdue = $isPastDue && $endDate->lt($threeMonthsAgo);
                $isBerjalan = $isPastDue && in_array($ba->status, ['submitted', 'revision'], true);
                $isOverdue = $isPastDue && in_array($ba->status, ['planned', 'wait_reporting'], true);

                if ($ba->status === 'revision') {
                    $revisionCount++;
                }
                if ($ba->status === 'wait_reporting') {
                    $waitReportingCount++;
                }
                if (array_key_exists($ba->status, $statusCounts)) {
                    $statusCounts[$ba->status]++;
                }

                if ($isPaid) {
                    $selesaiCount++;
                    $conditionKey = 'completed';
                    $conditionLabel = 'Completed';
                    $conditionTone = 'success';
                } else {
                    $unpaidCount++;

                    if ($isBerjalan) {
                        $berjalanCount++;
                        if ($isSevereOverdue) {
                            $berjalanSevereCount++;
                        }
                    }

                    if ($isOverdue) {
                        $overdueCount++;
                        if ($isSevereOverdue) {
                            $overdueSevereCount++;
                        }
                    }

                    if ($isPastDue) {
                        if ($isSevereOverdue) {
                            $conditionKey = 'overdue_severe';
                            $conditionLabel = 'Overdue > 3 bulan';
                            $conditionTone = 'danger';
                        } else {
                            $conditionKey = 'overdue';
                            $conditionLabel = 'Jatuh tempo';
                            $conditionTone = 'warning';
                        }
                    } else {
                        $conditionKey = 'on_schedule';
                        $conditionLabel = 'On Schedule';
                        $conditionTone = 'info';
                    }
                }

                if (!$isPaid && $endDate !== null && ($minPendingEnd === null || $endDate->lt($minPendingEnd))) {
                    $minPendingEnd = $endDate;
                }

                $signersList = [];
                for ($idx = 1; $idx <= $signerTotal; $idx++) {
                    $signersList[] = [
                        'index' => $idx,
                        'label' => $signerLabels[$idx - 1] ?? ('User ' . $idx),
                        'checked' => in_array($idx, $selectedSigners, true),
                    ];
                }

                $baPayloads[] = [
                    'id' => $ba->id,
                    'top_ke' => $ba->top_ke,
                    'periode_start' => $startDate ? $startDate->format('d M Y') : '-',
                    'periode_end' => $endDate ? $endDate->format('d M Y') : '-',
                    'status' => $ba->status,
                    'status_label' => $this->baStatusLabel($ba->status),
                    'signer_total' => $signerTotal,
                    'signer_done' => $signedCount,
                    'signers' => $signersList,
                    'condition_key' => $conditionKey,
                    'condition_label' => $conditionLabel,
                    'condition_tone' => $conditionTone,
                    'uploaded_file' => (bool) $ba->uploaded_file,
                    'uploaded_original_name' => $ba->uploaded_original_name ?: ($ba->uploaded_file ? basename($ba->uploaded_file) : null),
                    'uploaded_at' => $ba->uploaded_at ? $ba->uploaded_at->format('d M Y H:i') : null,
                    'download_url' => ($ba->uploaded_file && $canUploadBA) ? route('project.ba.download', $ba->id) : null,
                    'upload_url' => ($isPaid && $canUploadBA) ? route('project.ba.upload.form', $ba->id) : null,
                    'can_upload' => $canUploadBA,
                ];

                // Status logs -> Timeline
                foreach ($ba->statusLogs as $log) {
                    $trackLatest($log->created_at);
                    $timelineEvents[] = [
                        'timestamp' => $log->created_at ? $log->created_at->timestamp : 0,
                        'date_label' => $log->created_at ? $log->created_at->format('d M Y, H:i') : '-',
                        'top_label' => 'TOP ' . $ba->top_ke,
                        'type' => 'status',
                        'title' => sprintf('Status %s → %s', $this->baStatusLabel($log->old_status ?: '-'), $this->baStatusLabel($log->new_status ?: '-')),
                        'actor' => $log->user->name ?? 'Sistem',
                        'is_priority' => in_array($log->new_status, ['revision', 'paid'], true),
                    ];
                }

                // File upload event -> Timeline
                if ($ba->uploaded_at) {
                    $trackLatest($ba->uploaded_at);
                    $timelineEvents[] = [
                        'timestamp' => $ba->uploaded_at->timestamp,
                        'date_label' => $ba->uploaded_at->format('d M Y, H:i'),
                        'top_label' => 'TOP ' . $ba->top_ke,
                        'type' => 'document',
                        'title' => 'Dokumen BA diunggah (' . ($ba->uploaded_original_name ?: basename($ba->uploaded_file)) . ')',
                        'actor' => '-',
                        'is_priority' => false,
                    ];
                }

                // BA-specific comments
                foreach ($ba->comments as $baComment) {
                    $trackLatest($baComment->created_at);
                    $lower = mb_strtolower($baComment->comment ?? '');
                    $isBlocker = false;
                    foreach ($blockerKeywords as $kw) {
                        if (mb_strpos($lower, $kw) !== false) {
                            $isBlocker = true;
                            break;
                        }
                    }
                    $allComments[] = [
                        'timestamp' => $baComment->created_at ? $baComment->created_at->timestamp : 0,
                        'date_label' => $baComment->created_at ? $baComment->created_at->format('d M Y, H:i') : '-',
                        'top_label' => 'TOP ' . $ba->top_ke,
                        'user_name' => $baComment->user->name ?? 'Unknown',
                        'comment' => $baComment->comment,
                        'source' => 'ba',
                        'is_blocker' => $isBlocker,
                    ];
                }
            }

            // Project-level comments
            foreach ($project->comments as $pComment) {
                $trackLatest($pComment->created_at);
                $text = (string) ($pComment->comment ?? '');
                $topLabel = null;
                if (preg_match('/\bTOP\s+(\d+)\b/i', $text, $m)) {
                    $topLabel = 'TOP ' . $m[1];
                }
                $lower = mb_strtolower($text);
                $isBlocker = false;
                foreach ($blockerKeywords as $kw) {
                    if (mb_strpos($lower, $kw) !== false) {
                        $isBlocker = true;
                        break;
                    }
                }
                $allComments[] = [
                    'timestamp' => $pComment->created_at ? $pComment->created_at->timestamp : 0,
                    'date_label' => $pComment->created_at ? $pComment->created_at->format('d M Y, H:i') : '-',
                    'top_label' => $topLabel,
                    'user_name' => $pComment->user->name ?? 'Unknown',
                    'comment' => $text,
                    'source' => 'project',
                    'is_blocker' => $isBlocker,
                ];
            }

            usort($allComments, function ($a, $b) {
                return $b['timestamp'] <=> $a['timestamp'];
            });

            // Deduplicate identical comment text+timestamp+user if logged in both tables
            $uniqueComments = [];
            $seenCommentKeys = [];
            foreach ($allComments as $item) {
                $key = $item['timestamp'] . '|' . $item['user_name'] . '|' . $item['comment'];
                if (isset($seenCommentKeys[$key])) {
                    continue;
                }
                $seenCommentKeys[$key] = true;
                $uniqueComments[] = $item;
            }

            // Merge comments into timeline if not already represented
            foreach (array_slice($uniqueComments, 0, 15) as $cItem) {
                $timelineEvents[] = [
                    'timestamp' => $cItem['timestamp'],
                    'date_label' => $cItem['date_label'],
                    'top_label' => $cItem['top_label'] ?: 'Project',
                    'type' => $cItem['is_blocker'] ? 'issue' : 'comment',
                    'title' => $cItem['comment'],
                    'actor' => $cItem['user_name'],
                    'is_priority' => $cItem['is_blocker'],
                ];
            }

            usort($timelineEvents, function ($a, $b) {
                return $b['timestamp'] <=> $a['timestamp'];
            });

            $latestBlocker = null;
            foreach ($uniqueComments as $cItem) {
                if ($cItem['is_blocker']) {
                    $latestBlocker = $cItem;
                    break;
                }
            }
            if ($latestBlocker === null && !empty($uniqueComments)) {
                $latestBlocker = $uniqueComments[0];
            }

            $totalProjectBA = $bas->count();
            $progressPercent = $totalProjectBA > 0 ? (int) round(($selesaiCount / $totalProjectBA) * 100) : 0;

            // Project Health
            $reasons = [];
            $severeOverdueTotal = $overdueSevereCount + $berjalanSevereCount;
            if ($severeOverdueTotal > 0) {
                $reasons[] = $severeOverdueTotal . ' BA overdue (> 3 bulan)';
            }
            $regularOverdue = ($overdueCount - $overdueSevereCount)
                + ($berjalanCount - $berjalanSevereCount);
            if ($regularOverdue > 0) {
                $reasons[] = $regularOverdue . ' BA jatuh tempo';
            }
            if ($revisionCount > 0) {
                $reasons[] = $revisionCount . ' BA berstatus Revision';
            }
            if ($waitReportingCount > 0) {
                $reasons[] = $waitReportingCount . ' BA menunggu laporan ditandatangani';
            }

            if ($severeOverdueTotal > 0) {
                $healthKey = 'critical';
                $healthLabel = 'Overdue';
                $healthTone = 'danger';
                $priorityRank = 1;
                $healthReason = 'Terdapat ' . implode(' dan ', $reasons) . '.';
            } elseif ($overdueCount > 0 || $berjalanCount > 0 || $revisionCount > 0 || $waitReportingCount > 0) {
                $healthKey = 'attention';
                $healthLabel = 'Perlu Atensi';
                $healthTone = 'warning';
                $priorityRank = 2;
                $healthReason = 'Terdapat ' . implode(', ', $reasons) . '.';
            } elseif ($selesaiCount === $totalProjectBA && $totalProjectBA > 0) {
                $healthKey = 'normal';
                $healthLabel = 'Normal';
                $healthTone = 'success';
                $priorityRank = 4;
                $healthReason = 'Seluruh BA (' . $totalProjectBA . ') telah berstatus Paid.';
            } else {
                $healthKey = 'in_progress';
                $healthLabel = 'Berjalan';
                $healthTone = 'info';
                $priorityRank = 3;
                $healthReason = $totalProjectBA === 0
                    ? 'Belum ada BA/TOP maintenance pada project ini.'
                    : 'Seluruh BA aktif berjalan sesuai jadwal.';
            }

            $globalCounts['total_ba'] += $unpaidCount;
            $globalCounts['total_registered_ba'] += $totalProjectBA;
            $globalCounts['selesai'] += $selesaiCount;
            $globalCounts['berjalan'] += $berjalanCount;
            $globalCounts['overdue'] += $overdueCount;

            $hasOverdue = $overdueCount > 0 || $berjalanCount > 0;
            if (in_array($healthKey, ['critical', 'attention'], true)) {
                $filterCounts['attention']++;
            }
            if ($hasOverdue) {
                $filterCounts['overdue']++;
            }

            $periodeStartProject = $project->tanggal_mulai_maintenance
                ? \Carbon\Carbon::parse($project->tanggal_mulai_maintenance)->format('d M Y')
                : ($bas->first() && $bas->first()->periode_start ? \Carbon\Carbon::parse($bas->first()->periode_start)->format('d M Y') : null);
            $periodeEndProject = $project->tanggal_akhir_maintenance
                ? \Carbon\Carbon::parse($project->tanggal_akhir_maintenance)->format('d M Y')
                : ($bas->last() && $bas->last()->periode_end ? \Carbon\Carbon::parse($bas->last()->periode_end)->format('d M Y') : null);

            $periodeProjectLabel = ($periodeStartProject || $periodeEndProject)
                ? (($periodeStartProject ?: '-') . ' – ' . ($periodeEndProject ?: '-'))
                : 'Belum tersedia';

            return [
                'id' => $project->id_project,
                'nama_project' => $project->nama_project ?? '-',
                'customer' => $project->customer ?: '-',
                'nomor_spk' => $project->nomor_spk ?: 'SPK belum tersedia',
                'pm_name' => $project->mPMMaintenance->nama_pm ?? 'PM belum ditentukan',
                'periode_project' => $periodeProjectLabel,
                'edit_url' => Auth::user()->can('edit-maintenance-project')
                    ? route('project.maintenance.edit', $project->id_project)
                    : (Auth::user()->can('edit-project') ? route('project.edit', $project->id_project) : null),
                'comment_store_url' => route('project.comments.store', $project->id_project),
                'total_ba' => $totalProjectBA,
                'unpaid_ba_count' => $unpaidCount,
                'selesai_count' => $selesaiCount,
                'berjalan_count' => $berjalanCount,
                'wait_reporting_count' => $waitReportingCount,
                'overdue_count' => $overdueCount,
                'has_overdue' => $hasOverdue,
                'overdue_severe_count' => $overdueSevereCount,
                'status_counts' => $statusCounts,
                'progress_percent' => $progressPercent,
                'health_key' => $healthKey,
                'health_label' => $healthLabel,
                'health_tone' => $healthTone,
                'health_reason' => $healthReason,
                'priority_rank' => $priorityRank,
                'min_pending_end_ts' => $minPendingEnd ? $minPendingEnd->timestamp : PHP_INT_MAX,
                'latest_blocker' => $latestBlocker,
                'comments_count' => count($uniqueComments),
                'comments' => $uniqueComments,
                'timeline' => array_slice($timelineEvents, 0, 20),
                'bas' => $baPayloads,
            ];
        });

        // Apply Health Filter
        $filteredProjects = $projectItems->filter(function ($item) use ($healthFilter) {
            if ($healthFilter === 'attention') {
                return in_array($item['health_key'], ['critical', 'attention'], true);
            }
            if ($healthFilter === 'overdue') {
                return $item['has_overdue'];
            }
            return true;
        })->values();

        // Apply Sorting
        $sortedProjects = $filteredProjects->sort(function ($a, $b) use ($sortBy) {
            if ($sortBy === 'name') {
                return strcasecmp($a['nama_project'], $b['nama_project']);
            }
            if ($sortBy === 'progress_asc') {
                return $a['progress_percent'] <=> $b['progress_percent'] ?: strcasecmp($a['nama_project'], $b['nama_project']);
            }
            if ($sortBy === 'progress_desc') {
                return $b['progress_percent'] <=> $a['progress_percent'] ?: strcasecmp($a['nama_project'], $b['nama_project']);
            }
            // Default: priority
            if ($a['priority_rank'] !== $b['priority_rank']) {
                return $a['priority_rank'] <=> $b['priority_rank'];
            }
            if ($a['min_pending_end_ts'] !== $b['min_pending_end_ts']) {
                return $a['min_pending_end_ts'] <=> $b['min_pending_end_ts'];
            }
            return strcasecmp($a['nama_project'], $b['nama_project']);
        })->values();

        // Assign sequential display numbers (01, 02, ...)
        $numberedProjects = $sortedProjects->map(function ($item, $index) {
            $item['display_number'] = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
            return $item;
        })->values();

        // Paginate project list for Monitoring Mode (10 projects per page)
        $perPage = 10;
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $pagedItems = $numberedProjects->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $paginatedProjects = new \Illuminate\Pagination\LengthAwarePaginator(
            $pagedItems,
            $numberedProjects->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $listPM = DB::table('m_project_manager')
            ->where('status', 1)
            ->where('user_id', 2)
            ->orderBy('nama_pm')
            ->get();

        $totalBA = $globalCounts['total_ba'];
        $totalRegisteredBA = $globalCounts['total_registered_ba'];
        $kpi = [
            'total_projects' => $globalCounts['total_projects'],
            'total_ba' => $totalBA,
            'total_registered_ba' => $totalRegisteredBA,
            'selesai' => $globalCounts['selesai'],
            'selesai_pct' => $totalRegisteredBA > 0 ? (int) round(($globalCounts['selesai'] / $totalRegisteredBA) * 100) : 0,
            'berjalan' => $globalCounts['berjalan'],
            'berjalan_pct' => $totalRegisteredBA > 0 ? (int) round(($globalCounts['berjalan'] / $totalRegisteredBA) * 100) : 0,
            'overdue' => $globalCounts['overdue'],
            'overdue_pct' => $totalRegisteredBA > 0 ? (int) round(($globalCounts['overdue'] / $totalRegisteredBA) * 100) : 0,
        ];

        $lastUpdatedLabel = $latestTimestamp ? $latestTimestamp->format('d M Y, H:i') : 'Belum tersedia';
        $title = 'Monitoring BA (TOP Maintenance)';
        $mentionUsers = app(MentionService::class)
            ->users(app(CompanyContext::class)->getActiveCompanyId());

        return compact(
            'paginatedProjects',
            'numberedProjects',
            'listPM',
            'search',
            'pm_maintenance',
            'activeTab',
            'healthFilter',
            'sortBy',
            'selectedProjectId',
            'kpi',
            'filterCounts',
            'lastUpdatedLabel',
            'title',
            'mentionUsers'
        );
    }

    private function baStatusLabel($status): string
    {
        $labels = [
            'planned' => 'Planned',
            'wait_reporting' => 'Wait Reporting',
            'submitted' => 'Submitted',
            'revision' => 'Revision',
            'paid' => 'Paid',
        ];

        return $labels[$status] ?? ucfirst((string) $status);
    }

    public function exportBAPdf(Request $request)
    {
        $data = $this->buildMonitoringBADashboardData($request);
        $projects = $data['numberedProjects'];

        if ($request->filled('project_id') && $request->query('scope') === 'single') {
            $targetId = (int) $request->query('project_id');
            $projects = $projects->where('id', $targetId)->values();
        }

        $projects = $projects->map(function ($project) {
            $summaryRows = [];
            $paidRun = [];

            $flushPaidRun = function () use (&$paidRun, &$summaryRows) {
                if (empty($paidRun)) {
                    return;
                }
                if (count($paidRun) === 1) {
                    $single = $paidRun[0];
                    $summaryRows[] = [
                        'is_recap' => false,
                        'top_label' => 'TOP ' . $single['top_ke'],
                        'periode_label' => $single['periode_start'] . ' – ' . $single['periode_end'],
                        'status' => $single['status'],
                        'status_label' => $single['status_label'],
                        'signer_label' => $single['signer_done'] . '/' . $single['signer_total'],
                        'condition_tone' => $single['condition_tone'],
                        'condition_label' => $single['condition_label'],
                    ];
                } else {
                    $first = $paidRun[0];
                    $last = $paidRun[count($paidRun) - 1];
                    $summaryRows[] = [
                        'is_recap' => true,
                        'top_label' => 'TOP ' . $first['top_ke'] . ' – ' . $last['top_ke'],
                        'periode_label' => $first['periode_start'] . ' s/d ' . $last['periode_end'],
                        'status' => 'paid',
                        'status_label' => 'Paid (' . count($paidRun) . ' TOP)',
                        'signer_label' => 'Sudah Paid',
                        'condition_tone' => 'success',
                        'condition_label' => 'Completed',
                    ];
                }
                $paidRun = [];
            };

            foreach ($project['bas'] as $ba) {
                if ($ba['status'] === 'paid') {
                    $paidRun[] = $ba;
                } else {
                    $flushPaidRun();
                    $summaryRows[] = [
                        'is_recap' => false,
                        'top_label' => 'TOP ' . $ba['top_ke'],
                        'periode_label' => $ba['periode_start'] . ' – ' . $ba['periode_end'],
                        'status' => $ba['status'],
                        'status_label' => $ba['status_label'],
                        'signer_label' => $ba['signer_done'] . '/' . $ba['signer_total'],
                        'condition_tone' => $ba['condition_tone'],
                        'condition_label' => $ba['condition_label'],
                    ];
                }
            }
            $flushPaidRun();

            $project['ba_summary_rows'] = $summaryRows;
            return $project;
        });

        $title = 'Monitoring BA (TOP Maintenance)';
        $kpi = $data['kpi'];
        $lastUpdatedLabel = $data['lastUpdatedLabel'];
        $totalCount = $projects->count();

        $pdf = Pdf::loadView('project.monitoring-ba-pdf', compact('projects', 'kpi', 'lastUpdatedLabel', 'totalCount', 'title'))
                  ->setPaper('A4', 'landscape');

        return $pdf->download('Monitoring-BA-Dashboard-' . date('Ymd') . '.pdf');
    }

    public function exportBAExcel(Request $request)
    {
        $search = $request->search;
        $pm_maintenance = $request->pm_maintenance;
        $activeTab = in_array($request->tab, ['progress', 'open', 'paid'], true) ? $request->tab : 'progress';

        $query = \App\ProjectTopMaintenance::with(['project.mPMMaintenance'])
            ->whereHas('project', function ($q) {
                $q->where('status_maintenance', 1);
            });

        $today = \Carbon\Carbon::today()->format('Y-m-d');
        $this->applyMonitoringBATab($query, $activeTab, $today);

        if ($pm_maintenance) {
            $query->whereHas('project', function ($q) use ($pm_maintenance) {
                $q->where('pm_maintenance', $pm_maintenance);
            });
        }

        if ($search) {
            $query->whereHas('project', function ($q) use ($search) {
                $q->where('nama_project', 'like', "%{$search}%");
            });
        }

        $minPeriodStatus = $activeTab === 'paid' ? 'ptm2.status = "paid"' : 'ptm2.status != "paid"';
        $listBA = $query->join('m_project', 'project_top_maintenance.project_id', '=', 'm_project.id_project')
            ->select('project_top_maintenance.*')
            ->selectRaw('(SELECT MIN(periode_end) FROM project_top_maintenance as ptm2 WHERE ptm2.project_id = project_top_maintenance.project_id AND ' . $minPeriodStatus . ') as min_periode_end')
            ->orderBy('min_periode_end', 'asc')
            ->orderBy('m_project.nama_project', 'asc')
            ->orderBy('project_top_maintenance.periode_end', 'asc')
            ->get();

        $filename = 'Monitoring-BA-'.$activeTab.'-'.date('Ymd').'.xlsx';
        return Excel::download(new MonitoringBAExport($listBA), $filename);
    }

    public function monitoringBAUpdate(Request $request, ProjectTopMaintenance $ba)
    {
        $request->validate([
            'status' => 'required|string|in:planned,wait_reporting,submitted,revision,paid',
            'comment' => 'nullable|string',
        ]);

        $oldStatus = $ba->status;
        $newStatus = $request->status;
        $commentText = trim($request->comment ?? '');

        if ($oldStatus !== $newStatus) {
            ProjectTopMaintenanceStatusLog::create([
                'project_top_maintenance_id' => $ba->id,
                'user_id' => Auth::id(),
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ]);

            $ba->status = $newStatus;
        }

        if ($commentText) {
            ProjectTopMaintenanceComment::create([
                'project_top_maintenance_id' => $ba->id,
                'user_id' => Auth::id(),
                'comment' => $commentText,
            ]);
            $ba->keterangan = $commentText;
        } elseif ($oldStatus !== $newStatus) {
            $statusNote = sprintf(
                'TOP %s: Status changed from %s to %s oleh %s',
                $ba->top_ke,
                ucfirst($oldStatus),
                ucfirst($newStatus),
                Auth::user()->name ?? 'Unknown'
            );
            ProjectTopMaintenanceComment::create([
                'project_top_maintenance_id' => $ba->id,
                'user_id' => Auth::id(),
                'comment' => $statusNote,
            ]);
            ProjectComment::create([
                'project_id' => $ba->project_id,
                'user_id' => Auth::id(),
                'comment' => $statusNote,
            ]);
            $ba->keterangan = $statusNote;
        }

        if ($ba->isDirty()) {
            $ba->save();
        }

        flash('Perubahan BA berhasil disimpan!')->success();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'reload' => $newStatus !== 'paid',
                'redirect' => $newStatus === 'paid' ? route('project.ba.monitoring', ['tab' => 'paid']) : null,
            ]);
        }

        return redirect()->route('project.ba.monitoring', array_merge(request()->query(), ['tab' => $newStatus === 'paid' ? 'paid' : ($request->tab ?: 'progress')]));
    }

    private function applyMonitoringBATab($query, $activeTab, $today)
    {
        if ($activeTab === 'paid') {
            $query->where('status', 'paid');
        } elseif ($activeTab === 'open') {
            $query->where('status', '!=', 'paid')->where('periode_end', '>', $today);
        } else {
            $query->where('status', '!=', 'paid')->where('periode_end', '<=', $today);
        }

        return $query;
    }

    public function monitoringBAUploadForm(ProjectTopMaintenance $ba)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($ba->status === 'paid', 403);

        $ba->loadMissing('project');
        $uploadFileName = $ba->uploadFilename();

        return view('project.ba-upload', compact('ba', 'uploadFileName'));
    }

    public function monitoringBAUpload(Request $request, ProjectTopMaintenance $ba)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($ba->status === 'paid', 403);

        $maxUploadKb = intval(config('filesystems.project_report_max_upload_kb', 51200));
        $request->validate([
            'upload_file' => 'required|file|mimes:pdf|max:' . $maxUploadKb,
        ], [
            'upload_file.uploaded' => 'File gagal diterima oleh PHP. Periksa batas ukuran upload server lalu coba kembali.',
            'upload_file.max' => 'Ukuran PDF tidak boleh melebihi ' . number_format($maxUploadKb / 1024) . ' MB.',
            'upload_file.mimes' => 'Dokumen BA harus berformat PDF.',
        ]);

        $ba->loadMissing('project');
        $upload = $request->file('upload_file');
        $fileName = $ba->uploadFilename();
        $disk = config('filesystems.project_ba_disk', 'nextcloud');
        $oldPath = $ba->uploaded_file;
        $oldDisk = $ba->uploaded_disk ?: 'nextcloud';

        try {
            if ($disk === 'nextcloud') {
                $nextcloud = app(NextcloudWebDav::class);
                $path = $nextcloud->maintenanceDocumentPath($ba->project, $fileName);
                $nextcloud->upload($upload->getRealPath(), $path, $ba->project);
            } else {
                $directory = trim(config('filesystems.project_ba_path', 'project_ba/files'), '/');
                $path = $upload->storeAs($directory, $fileName, $disk);
                if (!$path) {
                    throw new \RuntimeException('File BA gagal disimpan ke storage.');
                }
            }
        } catch (NextcloudWebDavException $e) {
            flash('Upload BA ke Nextcloud gagal: ' . $e->getMessage())->error();
            return back()->withInput();
        } catch (\Throwable $e) {
            Log::error('BA upload failed.', ['ba_id' => $ba->id, 'exception' => $e]);
            flash('File BA gagal disimpan. Silakan coba kembali.')->error();
            return back()->withInput();
        }

        $ba->uploaded_file = $path;
        $ba->uploaded_disk = $disk;
        $ba->uploaded_original_name = $fileName;
        $ba->uploaded_at = now();
        $ba->uploaded_by = Auth::id();

        try {
            $ba->save();
        } catch (\Throwable $e) {
            $uploadedToNewPath = !$oldPath || $oldPath !== $path || $oldDisk !== $disk;
            if ($uploadedToNewPath) {
                $this->deleteProjectBAFile($disk, $path, $ba->id, 'rollback', $ba->project);
            }
            Log::error('BA upload metadata could not be saved.', ['ba_id' => $ba->id, 'exception' => $e]);
            flash($uploadedToNewPath
                ? 'Metadata BA gagal disimpan; file baru sudah dibatalkan. Silakan coba kembali.'
                : 'Metadata BA gagal diperbarui. File pada lokasi sebelumnya tetap tersedia; silakan coba kembali.'
            )->error();
            return back()->withInput();
        }

        if ($oldPath && ($oldPath !== $path || $oldDisk !== $disk)) {
            $this->deleteProjectBAFile($oldDisk, $oldPath, $ba->id, 'replacement', $ba->project);
        }

        flash('Dokumen BA berhasil diupload ke Nextcloud!')->success();
        return redirect()->route('project.ba.upload.form', $ba->id);
    }

    public function monitoringBADownload(ProjectTopMaintenance $ba)
    {
        abort_unless(Auth::user()->can('monitoring-laporan-upload-laporan'), 403);
        abort_unless($ba->uploaded_file, 404);
        $ba->loadMissing('project');

        return $this->streamInlinePdf(
            $ba->uploaded_disk ?: 'nextcloud',
            $ba->uploaded_file,
            $ba->uploaded_original_name ?: basename($ba->uploaded_file),
            $ba->project
        );
    }

    /**
     * Stream a stored PDF file inline so the browser displays it in a new tab.
     */
    private function streamInlinePdf($disk, $path, $fileName, ?Project $project = null)
    {
        $safeFileName = str_replace(['"', "\r", "\n"], '', $fileName);
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $safeFileName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($disk === 'nextcloud') {
            try {
                $response = app(NextcloudWebDav::class)->download($path, $project);
            } catch (NextcloudWebDavException $e) {
                abort($e->getStatusCode() === 404 ? 404 : 502, $e->getMessage());
            }

            $stream = $response->getBody();
            return response()->stream(function () use ($stream) {
                while (!$stream->eof()) {
                    echo $stream->read(8192);
                }
            }, 200, $headers);
        }

        abort_unless(Storage::disk($disk)->exists($path), 404);
        $stream = Storage::disk($disk)->readStream($path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }

    private function deleteProjectBAFile($disk, $path, $baId, $reason, Project $project)
    {
        try {
            if ($disk === 'nextcloud') {
                app(NextcloudWebDav::class)->delete($path, $project);
            } else {
                Storage::disk($disk)->delete($path);
            }
        } catch (\Throwable $e) {
            Log::warning('BA file cleanup failed.', [
                'ba_id' => $baId,
                'disk' => $disk,
                'path' => $path,
                'reason' => $reason,
                'exception' => $e,
            ]);
        }
    }

    public function monitoringBASignersUpdate(Request $request, ProjectTopMaintenance $ba)
    {
        $request->validate([
            'signers' => 'nullable|array',
            'signers.*' => 'nullable|integer|min:1',
        ]);

        $oldSigners = json_decode($ba->signers ?? '[]', true) ?: [];
        $oldSigners = array_map('intval', $oldSigners);

        $signers = array_values(array_filter($request->input('signers', []), function ($value) {
            return is_numeric($value) && intval($value) > 0;
        }));
        $signers = array_map('intval', $signers);

        $addedSigners = array_values(array_diff($signers, $oldSigners));
        $removedSigners = array_values(array_diff($oldSigners, $signers));

        $ba->signers = !empty($signers) ? json_encode($signers) : null;
        $ba->save();

        if (!empty($addedSigners) || !empty($removedSigners)) {
            $signerLabels = [];
            if (!empty($ba->project->top_maintenance_notes)) {
                $signerLabels = array_map('trim', explode(';', $ba->project->top_maintenance_notes));
            }

            foreach ($addedSigners as $signerIndex) {
                $label = $signerLabels[$signerIndex - 1] ?? 'User ' . $signerIndex;
                ProjectComment::create([
                    'project_id' => $ba->project_id,
                    'user_id' => Auth::id(),
                    'comment' => sprintf('TOP %s: %s dicentang oleh %s', $ba->top_ke, $label, Auth::user()->name ?? 'Unknown'),
                ]);
            }

            foreach ($removedSigners as $signerIndex) {
                $label = $signerLabels[$signerIndex - 1] ?? 'User ' . $signerIndex;
                ProjectComment::create([
                    'project_id' => $ba->project_id,
                    'user_id' => Auth::id(),
                    'comment' => sprintf('TOP %s: %s di-uncheck oleh %s', $ba->top_ke, $label, Auth::user()->name ?? 'Unknown'),
                ]);
            }
        }

        return response()->json(['success' => true, 'reload' => true]);
    }

    public function monitoringBACommentStore(Request $request, ProjectTopMaintenance $ba)
    {
        $request->validate([
            'comment' => 'required|string',
        ]);

        ProjectTopMaintenanceComment::create([
            'project_top_maintenance_id' => $ba->id,
            'user_id' => Auth::id(),
            'comment' => $request->comment,
        ]);

        $ba->keterangan = $request->comment;
        $ba->save();

        flash('Komentar BA berhasil disimpan!')->success();
        return back();
    }

    public function projectCommentStore(Request $request, $projectId)
    {
        $request->validate([
            'comment' => 'required|string',
            'source' => 'nullable|in:monitoring-ba,monitoring-laporan',
        ]);

        $project = Project::findOrFail($projectId);

        $comment = ProjectComment::create([
            'project_id' => $project->id_project,
            'user_id' => Auth::id(),
            'comment' => $request->comment,
        ]);

        $projectUrl = route('project.show', $project->id_project);
        if ($request->input('source') === 'monitoring-ba') {
            $projectUrl = route('project.ba.monitoring', [
                'project_id' => $project->id_project,
            ]);
        } elseif ($request->input('source') === 'monitoring-laporan') {
            $params = ['project' => $project->id_project];
            if (!empty($project->customer)) {
                $params['customer'] = $project->customer;
            }
            $projectUrl = route('project.report.monitoring', $params);
        }

        app(MentionService::class)->notifyProjectComment(
            $project,
            $comment->comment,
            Auth::user()->name ?? 'User',
            $projectUrl
        );

        flash('Komentar Project berhasil disimpan!')->success();
        return back();
    }

    public function getTeamSupports(Request $request)
    {
        $projectIds = $request->project_ids;

        if (empty($projectIds)) {
            // If no projects selected, return all active team supports
            $teamSupports = TeamSupport::where('status', 1)->orderBy('name')->get(['id', 'name']);
        } else {
            // Get team supports linked to the selected projects
            $teamSupports = TeamSupport::where('status', 1)
                ->whereHas('projects', function ($q) use ($projectIds) {
                    $q->whereIn('id_project', $projectIds);
                })
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        return response()->json($teamSupports);
    }

    /**
     * Get projects filtered by company IDs for dynamic user assignment.
     */
    public function getProjectsByCompany(Request $request)
    {
        $companyIds = $request->input('company_ids', []);

        $query = Project::withoutGlobalScopes()
            ->where('status_maintenance', '<', 2)
            ->orderBy('nama_project');

        if (!empty($companyIds) && is_array($companyIds)) {
            $query->whereIn('company_id', $companyIds);
        }

        $projects = $query->get(['id_project', 'nama_project', 'company_id']);

        return response()->json($projects);
    }
}
