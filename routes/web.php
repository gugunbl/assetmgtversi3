<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (Auth::check()) {
        if (!session()->has('active_company_id')) {
            return redirect()->route('companies.select');
        }
        return Auth::user()->can('menu-dashboard') 
            ? redirect()->route('home') 
            : redirect()->route('home_user');
    }
    return redirect()->route('login');
});

Auth::routes(['verify' => true]);

/*
|--------------------------------------------------------------------------
| Authenticated Select Company Route (No company.context required)
|--------------------------------------------------------------------------
*/
Route::get('/select-company', 'CompanyController@selectScreen')
    ->middleware(['auth', 'verified'])
    ->name('companies.select');

/*
|--------------------------------------------------------------------------
| Authenticated & Verified Routes
|--------------------------------------------------------------------------
*/
Route::group(['middleware' => ['auth', 'verified', 'company.context']], function () {

    /*
    |------------------------------------------------------------------
    | MULTI-COMPANY
    |------------------------------------------------------------------
    */
    Route::post('/companies/switch', 'CompanyController@switchCompany')->name('companies.switch');
    Route::resource('companies', 'CompanyController')->except(['show', 'destroy']);

    /*
    |------------------------------------------------------------------
    | PETTY CASH
    |------------------------------------------------------------------
    */
    Route::resource('entertainment', 'EntertainmentController');


    /*
    | Dashboard
    */
    Route::get('/home', 'HomeController@index')->name('home');
    Route::get('/home_user', 'HomeController@homeUser')
        ->name('home_user')
        ->middleware('permission:menu-dashboard-user');

    /*
    | UI Components
    */
    Route::view('/components', 'components')->name('components');

    /*
    | User & Access Management
    */
    Route::resource('users', 'UserController');
    Route::post('/users/{user}/send-credentials', 'UserController@sendAccessCredentials')->name('users.send-credentials');
    Route::get('/profile/{user}', 'UserController@profile')->name('profile.edit');
    Route::post('/profile/{user}', 'UserController@profileUpdate')->name('profile.update');
    Route::get('/dashboard-utilisasi', 'UtilizationDashboardController@index')->name('dashboard.utilisasi');
    Route::get('/dashboard-utilisasi/manual', 'UtilizationDashboardController@createManual')->name('dashboard.utilisasi.manual');
    Route::post('/dashboard-utilisasi/import', 'UtilizationDashboardController@import')->name('dashboard.utilisasi.import');
    Route::get('/dashboard-utilisasi/import-status', 'UtilizationDashboardController@importStatuses')->name('dashboard.utilisasi.import-status');
    Route::post('/dashboard-utilisasi/import-status/{id}/read', 'UtilizationDashboardController@markImportStatusRead')->name('dashboard.utilisasi.import-status.read');
    Route::post('/dashboard-utilisasi/import-excel', 'UtilizationDashboardController@importExcel')->name('dashboard.utilisasi.import.excel');

    Route::resource('roles', 'RoleController')->except('show');
    Route::resource('permissions', 'PermissionController')->except(['show','destroy','update']);

    /*
    | Master Data
    */
    Route::get('/project/maintenance', 'ProjectController@maintenance')
        ->middleware('permission:maintenance-project|edit-maintenance-project')
        ->name('project.maintenance');

    Route::get('/project/maintenance/{project}/edit', 'ProjectController@edit')
        ->middleware('permission:edit-maintenance-project')
        ->name('project.maintenance.edit');

    Route::get('/project/maintenance/preview-reminder', 'ProjectController@previewMaintenanceReminder')
        ->name('project.maintenance.preview-reminder');

    Route::post('/project/maintenance/send-reminder', 'ProjectController@sendMaintenanceReminder')
        ->name('project.maintenance.send-reminder');

    Route::get('/project/report-monitoring', 'ProjectController@reportMonitoring')
        ->middleware('permission:view-monitoring-laporan|edit-monitoring-laporan')
        ->name('project.report.monitoring');

    Route::post('/project/report-monitoring/update', 'ProjectController@reportMonitoringUpdate')
        ->middleware('permission:edit-monitoring-laporan')
        ->name('project.report.monitoring.update');

    Route::post('/project/report-monitoring/{report}/comments', 'ProjectController@reportCommentStore')
        ->middleware('permission:view-monitoring-laporan|edit-monitoring-laporan')
        ->name('project.report.comments.store');

    Route::get('/project/report-monitoring/{report}/upload', 'ProjectController@reportUploadForm')
        ->middleware([
            'permission:edit-monitoring-laporan',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.report.upload.form');

    Route::post('/project/report-monitoring/{report}/upload', 'ProjectController@reportUpload')
        ->middleware([
            'permission:edit-monitoring-laporan',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.report.upload');

    Route::post('/project/report-monitoring/{report}/register-nextcloud', 'ProjectController@reportRegisterNextcloud')
        ->middleware([
            'permission:edit-monitoring-laporan',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.report.register-nextcloud');

    Route::post('/project/report-monitoring/{report}/team-files/{teamFile}/upload', 'ProjectController@reportTeamFileUpload')
        ->middleware([
            'permission:edit-monitoring-laporan',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.report.team-file.upload');
    Route::post('/project/report-monitoring/{report}/team-files/{teamFile}/register-nextcloud', 'ProjectController@reportTeamFileRegisterNextcloud')
        ->middleware([
            'permission:edit-monitoring-laporan',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.report.team-file.register-nextcloud');
    Route::get('/project/report-monitoring/{report}/team-files/{teamFile}/download', 'ProjectController@reportTeamFileDownload')
        ->middleware('permission:monitoring-laporan-upload-laporan')
        ->name('project.report.team-file.download');
    Route::post('/project/report-monitoring/{report}/team-files/{teamFile}/assign-legacy', 'ProjectController@reportTeamFileAssignLegacy')
        ->middleware([
            'permission:edit-monitoring-laporan',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.report.team-file.assign-legacy');

    Route::post('/project/report-monitoring/{report}/resend-reminder', 'ProjectController@reportReminderResend')
        ->name('project.report.reminder.resend');

    Route::get('/project/report-monitoring/{report}/download', 'ProjectController@reportDownload')
        ->middleware('permission:monitoring-laporan-upload-laporan')
        ->name('project.report.download');

    Route::get('/project/monitoring-ba', 'ProjectController@monitoringBA')
        ->middleware('permission:view-monitoring-ba|edit-monitoring-ba')
        ->name('project.ba.monitoring');
    Route::post('/project/monitoring-ba/{ba}/update', 'ProjectController@monitoringBAUpdate')
        ->middleware('permission:edit-monitoring-ba')
        ->name('project.ba.monitoring.update');
    Route::post('/project/monitoring-ba/{ba}/signers', 'ProjectController@monitoringBASignersUpdate')
        ->middleware('permission:edit-monitoring-ba')
        ->name('project.ba.monitoring.signers.update');
    Route::post('/project/monitoring-ba/{ba}/comments', 'ProjectController@monitoringBACommentStore')
        ->middleware('permission:view-monitoring-ba|edit-monitoring-ba')
        ->name('project.ba.comments.store');
    Route::get('/project/monitoring-ba/{ba}/upload', 'ProjectController@monitoringBAUploadForm')
        ->middleware([
            'permission:edit-monitoring-ba',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.ba.upload.form');
    Route::post('/project/monitoring-ba/{ba}/upload', 'ProjectController@monitoringBAUpload')
        ->middleware([
            'permission:edit-monitoring-ba',
            'permission:monitoring-laporan-upload-laporan',
        ])
        ->name('project.ba.upload');
    Route::get('/project/monitoring-ba/{ba}/download', 'ProjectController@monitoringBADownload')
        ->middleware('permission:monitoring-laporan-upload-laporan')
        ->name('project.ba.download');
    Route::post('/project/{project}/comments', 'ProjectController@projectCommentStore')
        ->middleware('permission:view-project|edit-project|maintenance-project|edit-maintenance-project|view-monitoring-laporan|edit-monitoring-laporan|view-monitoring-ba|edit-monitoring-ba')
        ->name('project.comments.store');
    Route::get('/project/monitoring-ba/export/pdf', 'ProjectController@exportBAPdf')
        ->middleware('permission:view-monitoring-ba|edit-monitoring-ba')
        ->name('project.ba.export.pdf');
    Route::get('/project/monitoring-ba/export/excel', 'ProjectController@exportBAExcel')
        ->middleware('permission:view-monitoring-ba|edit-monitoring-ba')
        ->name('project.ba.export.excel');

    Route::resource('category', 'CategoryController')->except('show');
    Route::resource('customer', 'MCustomerController')->except('show');
    Route::resource('sales', 'MSalesController')->except('show');
    Route::resource('team-support', 'TeamSupportController')->except('show');
    Route::resource('post', 'PostController');
    Route::get('/project', 'ProjectController@index')
        ->middleware('permission:view-project|edit-project')
        ->name('project.index');
    Route::get('/project/create', 'ProjectController@create')
        ->middleware('permission:create-project')
        ->name('project.create');
    Route::post('/project', 'ProjectController@store')
        ->middleware('permission:create-project')
        ->name('project.store');
    Route::get('/project/{project}', 'ProjectController@show')
        ->middleware('permission:view-project|edit-project|maintenance-project|edit-maintenance-project')
        ->name('project.show');
    Route::get('/project/{project}/edit', 'ProjectController@edit')
        ->middleware('permission:edit-project')
        ->name('project.edit');
    Route::match(['put', 'patch'], '/project/{project}', 'ProjectController@update')
        ->middleware('permission:edit-project|edit-maintenance-project')
        ->name('project.update');
    Route::delete('/project/{project}', 'ProjectController@destroy')
        ->middleware('permission:edit-project')
        ->name('project.destroy');
    Route::get('/projects/get-team-supports', 'ProjectController@getTeamSupports')->name('projects.get-team-supports');
    Route::get('/projects/by-companies', 'ProjectController@getProjectsByCompany')->name('projects.by-companies');
    /*
    | Settings & Logs
    */
    Route::get('/activity-log', 'SettingController@activity')
        ->name('activity-log.index');

    Route::get('/settings', 'SettingController@index')
        ->name('settings.index');
    Route::post('/settings', 'SettingController@update')
        ->name('settings.update');




    /*
    |--------------------------------------------------------------------------
    | PERANGKAT
    |--------------------------------------------------------------------------
    */

    // summary HARUS di atas resource
    Route::get('/perangkat/summary', 'PerangkatController@summary')
        ->name('perangkat.summary');

    Route::get('/perangkat/view-detail-summary', 'PerangkatController@viewDetailSummary')
        ->name('perangkat.view-detail-summary');

    Route::post('/perangkat/view-detail-summary-update', 'PerangkatController@viewDetailSummaryUpdate')
        ->name('perangkat.view-detail-summary-update');

    Route::get('/perangkat/template', 'PerangkatController@templateExport')
        ->name('perangkat.template');

    Route::post('/perangkat/import', 'PerangkatController@importExcel')
        ->name('perangkat.import');

    Route::get('/perangkat/export', 'PerangkatController@export')
        ->name('perangkat.export');

    Route::get('/daily-monitoring/{daily_monitoring}/images/{imageIndex}', 'DailyMonitoringController@image')
        ->where('imageIndex', '[0-9]+')
        ->name('daily-monitoring.image');
    Route::get('/daily-monitoring/project/{project}/cases', 'DailyMonitoringController@projectCases')
        ->name('daily-monitoring.project-cases');
    Route::resource('daily-monitoring', 'DailyMonitoringController')->except('destroy');
    Route::get('/cases/get-sn/{id_project}', 'CaseController@getSerialNumbers')->name('cases.get-sn');
    Route::post('/cases/{case}/comments', 'CaseController@storeComment')->name('cases.comments.store');
    Route::get('/cases/{case}/relocation-ba', 'CaseController@downloadRelocationBa')->name('cases.relocation-ba.download');
    Route::get('/cases/{case}/documents/{document}', 'CaseController@document')->name('cases.documents.show');
    Route::resource('cases', 'CaseController');
    Route::resource('interference-ratio', 'InterferenceRatioController');

    /*
    |--------------------------------------------------------------------------
    | MONITORING TRAFFIC AP
    |--------------------------------------------------------------------------
    */
    Route::group(['prefix' => 'traffic-ap'], function () {
        // Sub Menu 1: Mapping Lantai & AP
        Route::get('/mapping', 'ApTrafficController@mappingIndex')->name('traffic-ap.mapping.index');
        Route::post('/mapping', 'ApTrafficController@mappingStore')->name('traffic-ap.mapping.store');
        Route::put('/mapping/{id}', 'ApTrafficController@mappingUpdate')->name('traffic-ap.mapping.update');
        Route::delete('/mapping/{id}', 'ApTrafficController@mappingDestroy')->name('traffic-ap.mapping.destroy');
        Route::post('/mapping/auto-generate', 'ApTrafficController@mappingAutoGenerate')->name('traffic-ap.mapping.auto-generate');
        Route::get('/ajax/devices', 'ApTrafficController@getApPerangkats')->name('traffic-ap.ajax.devices');
        Route::get('/ajax/project-locations', 'ApTrafficController@getProjectLocations')->name('traffic-ap.ajax.project-locations');
        Route::get('/ajax/auto-detect-devices', 'ApTrafficController@autoDetectDevices')->name('traffic-ap.ajax.auto-detect-devices');

        // Sub Menu 2: Traffic AP (Input Data)
        Route::get('/input', 'ApTrafficController@inputForm')->name('traffic-ap.input');
        Route::get('/input/get-floors', 'ApTrafficController@getFloorsForInput')->name('traffic-ap.input.get-floors');
        Route::post('/input', 'ApTrafficController@inputStore')->name('traffic-ap.input.store');

        // Sub Menu 3: Monitor
        Route::get('/monitor', 'ApTrafficController@monitor')->name('traffic-ap.monitor');
        Route::get('/monitor/export', 'ApTrafficController@exportExcel')->name('traffic-ap.monitor.export');
    });

    Route::resource('perangkat', 'PerangkatController');
    
    Route::get('/perangkat/{perangkat}', 'PerangkatController@show')
        ->name('perangkat.show');
    /*
    |--------------------------------------------------------------------------
    | PERGANTIAN PERANGKAT
    |--------------------------------------------------------------------------
    */
Route::group(['prefix' => 'pergantian-perangkat'], function () {

    Route::get('/', 'PergantianPerangkatController@index')
        ->name('pergantian.index');

    Route::get('/create/{id_perangkat}', 'PergantianPerangkatController@create')
        ->name('pergantian.create');

    Route::post('/store', 'PergantianPerangkatController@store')
        ->name('pergantian.store');

    Route::post('/approve/{id}', 'PergantianPerangkatController@approve')
        ->name('pergantian.approve');

    Route::get('/{id}/pdf', 'PergantianPerangkatController@pdf')
        ->name('pergantian.pdf');
});


    Route::resource('lokasi', 'LokasiController');

    /*
    |--------------------------------------------------------------------------
    | WAREHOUSE
    |--------------------------------------------------------------------------
    */

    Route::get('/warehouse', 'WarehouseController@index')
        ->name('warehouse.index');
    Route::get('/warehouse/tambah', 'WarehouseController@create')
        ->name('warehouse.tambah');
    Route::post('/warehouse/tambah', 'WarehouseController@store')
        ->name('warehouse.simpan');


    // route statis WAJIB di atas parameter
    Route::get('/warehouse/perangkat', 'WarehouseController@perangkatWarehouse')
        ->name('warehouse.perangkat');

    Route::get('/warehouse/{no_dokumen}', 'WarehouseController@show')
        ->name('warehouse.show');

    Route::get('/warehouse/{no_dokumen}/edit', 'WarehouseController@edit')
        ->name('warehouse.edit');

    Route::put('/warehouse/{no_dokumen}', 'WarehouseController@update')
        ->name('warehouse.update');

    Route::get('/warehouse/{no_dokumen}/pdf', 'WarehouseController@exportPdf')
        ->name('warehouse.pdf');
    






});

/*
|--------------------------------------------------------------------------
| Utilities / Testing
|--------------------------------------------------------------------------
*/
Route::get('/test-pdf', function () {
    return \Barryvdh\DomPDF\Facade\Pdf::loadHTML('<h1>PDF OK</h1>')
        ->download('test.pdf');
});

Route::view('/media', 'media.index')->name('media.index');
