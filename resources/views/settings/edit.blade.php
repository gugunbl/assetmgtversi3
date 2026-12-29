@extends('layouts.app')

@section('content')
    <div class="row">
        <div class="col-md-12">
            {{ Form::open(['route' => 'settings.update'])}}
            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">Display Settings</h4></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {{Form::label('record_per_page', 'Record Per Page', ['class' => 'form-control-label'])}}
                                {{ Form::text('record_per_page', setting('record_per_page'), ['class'=>"form-control"])}}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                {{Form::label('company_currency_symbol', 'Currency Symbol', ['class' => 'form-control-label'])}}
                                {{ Form::text('company_currency_symbol', setting('company_currency_symbol'), ['class'=>"form-control"])}}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('utilization_effective_work_hours', 'Jam Kerja Efektif Utilisasi', ['class' => 'form-control-label']) }}
                                <div class="input-group">
                                    {{ Form::number('utilization_effective_work_hours', setting('utilization_effective_work_hours', 8), ['class' => 'form-control', 'min' => 1, 'max' => 24, 'step' => '0.5']) }}
                                    <div class="input-group-append"><span class="input-group-text">jam/hari</span></div>
                                </div>
                                <small class="form-text text-muted">Digunakan sebagai dasar perhitungan persentase pada Dashboard Utilisasi.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if($currentCompany)
            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">Nextcloud Project Folder Settings</h4></div>
                <div class="card-body">
                    <div class="form-group">
                        {{ Form::label('project_nextcloud_root', 'Folder Induk Project Nextcloud', ['class' => 'form-control-label']) }}
                        {{ Form::text('project_nextcloud_root', $projectNextcloudRoot, [
                            'class' => 'form-control'.($errors->has('project_nextcloud_root') ? ' is-invalid' : ''),
                            'maxlength' => 1024,
                            'placeholder' => 'Contoh: IT PMO/Project',
                        ]) }}
                        @error('project_nextcloud_root')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">
                            Berlaku untuk project baru di company <strong>{{ $currentCompany->name }}</strong>.
                            Kosongkan untuk menggunakan konfigurasi global. Project yang sudah ada tetap menggunakan folder induk saat dibuat.
                            Isi path relatif tanpa awalan URL, misalnya <code>IT PMO/Project</code>.
                        </small>
                    </div>
                    <div class="form-group">
                        {{ Form::label('project_nextcloud_subdirectories', 'Subfolder Standar Project Nextcloud', ['class' => 'form-control-label']) }}
                        {{ Form::textarea('project_nextcloud_subdirectories', $projectNextcloudSubdirectoriesText ?? '', [
                            'class' => 'form-control'.($errors->has('project_nextcloud_subdirectories') ? ' is-invalid' : ''),
                            'rows' => 8,
                            'placeholder' => "01. DOKUMEN AWAL\n02. KOM\n...",
                        ]) }}
                        @error('project_nextcloud_subdirectories')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">
                            Daftar subfolder tambahan yang otomatis dibuat di dalam folder project untuk company <strong>{{ $currentCompany->name }}</strong> (satu nama folder per baris).
                            Kosongkan untuk kembali menggunakan daftar default global.
                        </small>
                    </div>
                    <div class="text-right">
                        {!! Form::submit('Update Settings', ['class'=> 'btn btn-primary']) !!}
                    </div>
                </div>
            </div>
            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">Nextcloud Connection for {{ $currentCompany->name }}</h4></div>
                <div class="card-body">
                    @if($nextcloudIntegration)
                        <div class="alert alert-info">
                            Company ini menggunakan koneksi Nextcloud khusus. Password tidak ditampilkan; kosongkan untuk mempertahankan password yang tersimpan.
                        </div>
                    @else
                        <div class="alert alert-secondary">
                            Company ini memakai konfigurasi global server aplikasi: <code>PROJECT_REPORT_NEXTCLOUD_WEBDAV_URL</code>, <code>PROJECT_REPORT_NEXTCLOUD_BROWSER_URL</code>, <code>PROJECT_REPORT_NEXTCLOUD_USERNAME</code>, dan <code>PROJECT_REPORT_NEXTCLOUD_APP_PASSWORD</code>. Konfigurasi ini bukan koneksi company lain.
                        </div>
                    @endif
                    <div class="form-group">
                        {{ Form::label('nextcloud_webdav_url', 'URL WebDAV', ['class' => 'form-control-label']) }}
                        {{ Form::text('nextcloud_webdav_url', $nextcloudIntegration ? $nextcloudIntegration->webdav_url : '', [
                            'class' => 'form-control'.($errors->has('nextcloud_webdav_url') ? ' is-invalid' : ''),
                            'maxlength' => 2048,
                            'placeholder' => 'https://cloud.example/remote.php/dav/files',
                        ]) }}
                        <small class="form-text text-muted">Gunakan base endpoint WebDAV; username akan ditambahkan oleh aplikasi.</small>
                        @error('nextcloud_webdav_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-group">
                        {{ Form::label('nextcloud_browser_url', 'URL Browser Nextcloud', ['class' => 'form-control-label']) }}
                        {{ Form::text('nextcloud_browser_url', $nextcloudIntegration ? $nextcloudIntegration->browser_url : '', [
                            'class' => 'form-control'.($errors->has('nextcloud_browser_url') ? ' is-invalid' : ''),
                            'maxlength' => 2048,
                            'placeholder' => 'https://cloud.example/apps/files',
                        ]) }}
                        <small class="form-text text-muted">Alamat web untuk membuka folder/file; harus sesuai dengan server Nextcloud company.</small>
                        @error('nextcloud_browser_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-group">
                        {{ Form::label('nextcloud_username', 'Username WebDAV', ['class' => 'form-control-label']) }}
                        {{ Form::text('nextcloud_username', $nextcloudIntegration ? $nextcloudIntegration->username : '', [
                            'class' => 'form-control'.($errors->has('nextcloud_username') ? ' is-invalid' : ''),
                            'maxlength' => 255,
                            'autocomplete' => 'off',
                        ]) }}
                        @error('nextcloud_username')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-group">
                        {{ Form::label('nextcloud_password', 'App Password Nextcloud', ['class' => 'form-control-label']) }}
                        <div class="input-group">
                            {{ Form::password('nextcloud_password', [
                                'id' => 'nextcloud_password',
                                'class' => 'form-control'.($errors->has('nextcloud_password') ? ' is-invalid' : ''),
                                'maxlength' => 4096,
                                'autocomplete' => 'new-password',
                            ]) }}
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary" data-nextcloud-password-toggle aria-label="Tampilkan password" title="Tampilkan password">
                                    <i class="far fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        @error('nextcloud_password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">Disimpan terenkripsi. Gunakan app password Nextcloud, bukan password login utama.</small>
                    </div>
                    <div class="custom-control custom-checkbox">
                        {!! Form::hidden('use_global_nextcloud_connection', 0) !!}
                        {{ Form::checkbox('use_global_nextcloud_connection', 1, (bool) old('use_global_nextcloud_connection', false), [
                            'class' => 'custom-control-input',
                            'id' => 'use_global_nextcloud_connection',
                        ]) }}
                        {{ Form::label('use_global_nextcloud_connection', 'Gunakan konfigurasi Nextcloud global server (.env)', ['class' => 'custom-control-label']) }}
                    </div>
                    <small class="form-text text-muted mt-2">
                        Jika dipilih, project baru company ini memakai URL WebDAV, URL browser, username, dan app password dari konfigurasi global server, bukan koneksi company lain. Ini tidak mengubah koneksi project yang sudah ada.
                        URL khusus harus HTTPS. Koneksi baru digunakan oleh project baru; project yang sudah ada tetap terikat ke koneksi saat dibuat.
                        Jika URL WebDAV atau username berubah, masukkan kembali app password untuk membuat profil koneksi baru.
                    </small>
                    <div class="text-right mt-3">
                        {!! Form::submit('Update Settings', ['class'=> 'btn btn-primary']) !!}
                    </div>
                </div>
            </div>
            @endif
            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">Other Settings</h4></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            {{ Form::label('default_role', 'User Registeration Admin Notification Email', ['class' => 'form-control-label']) }}
                            <div class="custom-control custom-checkbox">
                                {!! Form::hidden('register_notification_email', 0) !!}
                                <input type="checkbox" name="register_notification_email" value="1" {{ setting('register_notification_email') ? 'checked' : ''}} class="custom-control-input" id="register_notification_email">
                                {{ Form::label('register_notification_email', 'Activate', ['class' => 'custom-control-label form-control-label']) }}
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="form-group">
                                {{ Form::label('default_role', 'Select default register role', ['class' => 'form-control-label']) }}
                                {{ Form::select('default_role', $roles, setting('default_role', null), [ 'class'=> 'selectpicker form-control', 'placeholder' => 'Select role...']) }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                {{Form::label('max_login_attempts', 'Maximum invaild login attempts', ['class' => 'form-control-label'])}}
                                {{ Form::text('max_login_attempts', setting('max_login_attempts'), ['class'=>"form-control"])}}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                {{Form::label('lockout_delay', 'Lockout delay (minutes)', ['class' => 'form-control-label'])}}
                                {{ Form::text('lockout_delay', setting('lockout_delay'), ['class'=>"form-control"])}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">Maintenance Reminder Email Settings</h4></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                {{Form::label('maintenance_reminder_to', 'Recipient Email(s) (separate with comma)', ['class' => 'form-control-label'])}}
                                {{ Form::text('maintenance_reminder_to', setting('maintenance_reminder_to'), ['class'=>"form-control", 'placeholder' => 'example@gmail.com, admin@gmail.com'])}}
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                {{Form::label('maintenance_reminder_subject', 'Email Subject', ['class' => 'form-control-label'])}}
                                {{ Form::text('maintenance_reminder_subject', setting('maintenance_reminder_subject', 'Reminder Maintenance Project'), ['class'=>"form-control"])}}
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                {{Form::label('maintenance_reminder_body', 'Email Body Greeting/Message', ['class' => 'form-control-label'])}}
                                {{ Form::textarea('maintenance_reminder_body', setting('maintenance_reminder_body', "Dear Pak Wida dan Team,\n\nIzin reminder kembali untuk data project yang sudah berakhir dan akan berakhir dalam 5 bulan ke depan. Informasi ini untuk memastikan kelancaran project agar sesuai dengan timeline masing-masing project."), ['class'=>"form-control", 'rows' => 4])}}
                                <small class="text-muted">The project list table will be automatically appended after this message.</small>
                            </div>
                        </div>
                        <div class="col-md-12 mt-4 text-right">
                            {!! Form::submit('Update Settings', ['class'=> 'btn btn-primary']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">Report Period Reminder Settings</h4></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::hidden('report_period_reminder_enabled', 0) }}
                                <div class="custom-control custom-switch">
                                    {{ Form::checkbox('report_period_reminder_enabled', 1, (bool) setting('report_period_reminder_enabled', 1), ['class' => 'custom-control-input', 'id' => 'report_period_reminder_enabled']) }}
                                    {{ Form::label('report_period_reminder_enabled', 'Aktifkan reminder periode laporan', ['class' => 'custom-control-label']) }}
                                </div>
                                <small class="form-text text-muted">Dikirim ketika tanggal hari ini sama dengan periode selesai laporan.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('report_period_reminder_time', 'Jam Pengiriman', ['class' => 'form-control-label']) }}
                                {{ Form::time('report_period_reminder_time', setting('report_period_reminder_time', '08:00'), ['class' => 'form-control']) }}
                                <small class="form-text text-muted">Menggunakan zona waktu Asia/Jakarta.</small>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                {{ Form::label('report_period_reminder_to', 'Recipient Fallback / CC', ['class' => 'form-control-label']) }}
                                {{ Form::text('report_period_reminder_to', setting('report_period_reminder_to'), ['class' => 'form-control', 'placeholder' => 'pmo@example.com, admin@example.com']) }}
                                <small class="form-text text-muted">PM Maintenance menjadi penerima utama. Daftar ini menjadi CC, atau penerima utama jika email PM belum tersedia.</small>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                {{ Form::label('report_period_reminder_subject', 'Subject Email', ['class' => 'form-control-label']) }}
                                {{ Form::text('report_period_reminder_subject', setting('report_period_reminder_subject', '[PMO] Periode Laporan #{report_ke} Memasuki Tanggal Akhir - {project}'), ['class' => 'form-control']) }}
                                <small class="form-text text-muted">Variabel: <code>{report_ke}</code> dan <code>{project}</code>.</small>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                {{ Form::label('report_period_reminder_body', 'Pesan Pembuka', ['class' => 'form-control-label']) }}
                                {{ Form::textarea('report_period_reminder_body', setting('report_period_reminder_body', 'Periode laporan telah memasuki tanggal akhir hari ini. Mohon mengatur jadwal pembuatan laporan PM.'), ['class' => 'form-control', 'rows' => 4]) }}
                            </div>
                        </div>
                        <div class="col-md-12 mt-3 text-right">
                            {!! Form::submit('Update Settings', ['class' => 'btn btn-primary']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">Ticketing System Settings</h4></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                {{Form::label('ticketing_url', 'Ticketing System URL', ['class' => 'form-control-label'])}}
                                {{ Form::text('ticketing_url', setting('ticketing_url', config('settings.defaults.ticketing_url', config('app.url'))), ['class'=>"form-control", 'placeholder' => config('settings.defaults.ticketing_url', 'https://pmomaintenance.web.id')])}}
                                <small class="text-muted">This URL will be included in the access credentials email.</small>
                            </div>
                        </div>
                        <div class="col-md-12 mt-4 text-right">
                            {!! Form::submit('Update Settings', ['class'=> 'btn btn-primary']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-5">
                <div class="card-header bg-transparent"><h4 class="mb-0">WhatsApp Sharing Settings</h4></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                {{Form::label('wa_interference_template', 'Interference Ratio Narrative Template', ['class' => 'form-control-label'])}}
                                {{ Form::textarea('wa_interference_template', setting('wa_interference_template', "Selamat Siang,\n\nBerikut Report Adjust Channel Interference - Pukul [WAKTU]. Detail interference Ratio yang cukup tinggi sebagai berikut :\n\n• [AP_NAME] : [UTIL_BEFORE]% / Channel [CHANNEL_BEFORE]\n\nSetelah dilakukan penyesuaian, Rate interference nya menjadi berikut :\n\n• [AP_NAME] : [UTIL_AFTER]% / Channel [CHANNEL_AFTER]\n\nBerikut laporan interference Ratio kami sampaikan.\n\nTerimakasih"), ['class'=>"form-control", 'rows' => 12])}}
                                <small class="text-muted">
                                    Gunakan tag variabel berikut ini yang akan terganti secara otomatis: 
                                    <code>[WAKTU]</code>, <code>[AP_NAME]</code>, <code>[CHANNEL_BEFORE]</code>, <code>[CHANNEL_AFTER]</code>, <code>[UTIL_BEFORE]</code>, <code>[UTIL_AFTER]</code>
                                </small>
                            </div>
                        </div>
                        <div class="col-md-12 mt-4 text-right">
                            {!! Form::submit('Update Settings', ['class'=> 'btn btn-primary']) !!}
                        </div>
                    </div>
                </div>
            </div>
            {{Form::close()}}

        </div>
    </div>
    <script>
        (function () {
            var toggle = document.querySelector('[data-nextcloud-password-toggle]');
            var password = document.getElementById('nextcloud_password');

            if (!toggle || !password) {
                return;
            }

            toggle.addEventListener('click', function () {
                var isHidden = password.getAttribute('type') === 'password';
                var label = isHidden ? 'Sembunyikan password' : 'Tampilkan password';

                password.setAttribute('type', isHidden ? 'text' : 'password');
                toggle.setAttribute('aria-label', label);
                toggle.setAttribute('title', label);
                toggle.innerHTML = isHidden
                    ? '<i class="far fa-eye-slash" aria-hidden="true"></i>'
                    : '<i class="far fa-eye" aria-hidden="true"></i>';
            });
        })();
    </script>
@endsection
