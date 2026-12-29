@extends('layouts.app')

@section('hide_page_header', true)

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/monitoring-ba.css') }}?v={{ @filemtime(public_path('assets/css/monitoring-ba.css')) ?: '1' }}">
<link rel="stylesheet" href="{{ asset('assets/css/mentions.css') }}?v={{ @filemtime(public_path('assets/css/mentions.css')) ?: '1' }}">
@endpush

@section('content')
<div class="ba-dashboard-wrap">
    <header class="ba-dash-header">
        <div class="ba-dash-title-group">
            <h2>Monitoring Laporan Project</h2>
            <p>Pantau periode laporan, perbarui status, kelola komentar, dan akses dokumen signoff.</p>
        </div>
    </header>

    <div class="ba-toolbar-card">
        <div class="ba-toolbar-pills">
            <a href="{{ route('project.report.monitoring', array_merge(request()->except(['project', 'page']), ['scope' => 'all'])) }}"
               class="ba-health-pill {{ $projectScope === 'all' ? 'is-active' : '' }}">
                All Project ({{ $allProjectCount }})
            </a>
            <a href="{{ route('project.report.monitoring', array_merge(request()->except(['project', 'page']), ['scope' => 'active'])) }}"
               class="ba-health-pill {{ $projectScope === 'active' ? 'is-active' : '' }}">
                Project Maintenance Aktif ({{ $activeProjectCount }})
            </a>
            <span aria-hidden="true" style="width:1px; height:22px; background:var(--ba-border); display:inline-block; margin:0 4px;"></span>
            <a href="{{ route('project.report.monitoring', array_merge(request()->except(['project', 'page']), ['tab' => 'all'])) }}"
               class="ba-health-pill {{ $activeTab === 'all' ? 'is-active' : '' }}">
                Semua Laporan ({{ $allReportsCount }})
            </a>
            <a href="{{ route('project.report.monitoring', array_merge(request()->except(['project', 'page']), ['tab' => 'action'])) }}"
               class="ba-health-pill {{ $activeTab === 'action' ? 'is-active' : '' }}">
                Perlu Ditindaklanjuti ({{ $actionReportsCount }})
            </a>
        </div>

        <form id="report-monitoring-filters" method="GET" action="{{ route('project.report.monitoring') }}" class="ba-toolbar-filters">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <input type="hidden" name="scope" value="{{ $projectScope }}">

            <select id="report-monitoring-customer" name="customer" class="form-control ba-toolbar-select" aria-label="Filter customer">
                <option value="">Semua customer</option>
                @foreach($customerOptions as $customerOption)
                    <option value="{{ $customerOption }}" {{ $selectedCustomer === $customerOption ? 'selected' : '' }}>{{ $customerOption }}</option>
                @endforeach
            </select>

            <select id="report-monitoring-project" name="project" class="form-control ba-toolbar-select" aria-label="Pilih project">
                <option value="">Project pertama</option>
                @foreach($projectOptions as $projectOption)
                    <option value="{{ $projectOption->id_project }}" {{ (string) $selectedProjectId === (string) $projectOption->id_project ? 'selected' : '' }}>{{ $projectOption->nama_project }}</option>
                @endforeach
            </select>

            <button id="report-monitoring-apply" type="submit" class="btn btn-sm btn-primary" style="height:36px; border-radius:9px; font-weight:700;">
                <i class="fas fa-filter mr-1"></i> Terapkan
            </button>
            <a id="report-monitoring-reset" href="{{ route('project.report.monitoring') }}" class="btn btn-sm btn-light" style="height:36px; border-radius:9px; display:inline-flex; align-items:center;" title="Reset semua filter">
                <i class="fas fa-undo-alt"></i>
            </a>
        </form>
    </div>

    @if(!$selectedProject)
        <div class="ba-detail-panel text-center py-5 text-muted">
            <i class="far fa-folder-open fa-3x mb-3"></i>
            @if($activeTab === 'action' && $selectedCustomer === null)
                <h4>Semua laporan sudah tertangani</h4>
                <p class="mb-0">Tidak ada laporan yang sekaligus menunggu signoff dan upload.</p>
            @elseif($selectedCustomer !== null)
                <h4>Laporan tidak ditemukan</h4>
                <p class="mb-0">Tidak ada laporan pada filter project yang dipilih.</p>
            @else
                <h4>Belum ada laporan</h4>
                <p class="mb-0">Data laporan project belum tersedia.</p>
            @endif
        </div>
    @else
        @php
            $projectEditUrl = null;
            if (auth()->user()->can('edit-project')) {
                $projectEditUrl = route('project.edit', $selectedProject->id_project);
            } elseif (auth()->user()->can('edit-maintenance-project')) {
                $projectEditUrl = route('project.maintenance.edit', $selectedProject->id_project);
            }

            $latestComment = $selectedProject->comments->first();
            $pagerQuery = request()->except(['project', 'page']);
            $prevProjectUrl = $previousProjectId
                ? route('project.report.monitoring', array_merge($pagerQuery, ['project' => $previousProjectId]))
                : null;
            $nextProjectUrl = $nextProjectId
                ? route('project.report.monitoring', array_merge($pagerQuery, ['project' => $nextProjectId]))
                : null;
        @endphp

        <section class="ba-detail-panel">
            <div class="ba-detail-header">
                <div class="ba-detail-title-wrap">
                    <span class="ba-detail-num">{{ str_pad($selectedProjectNumber, 2, '0', STR_PAD_LEFT) }}</span>
                    <div>
                        <h3>
                            @if($projectEditUrl)
                                <a href="{{ $projectEditUrl }}">{{ $selectedProject->nama_project ?? '-' }}</a>
                            @else
                                <span>{{ $selectedProject->nama_project ?? '-' }}</span>
                            @endif
                        </h3>
                        <div class="ba-detail-meta-bar">
                            <span><i class="far fa-file-alt"></i>SPK: <strong>{{ $selectedProject->nomor_spk ?: 'Belum tersedia' }}</strong></span>
                            <span><i class="fas fa-layer-group"></i>Laporan: <strong>{{ $reports->count() }}</strong></span>
                            @if($selectedProject->customer)
                                <span><i class="far fa-building"></i>Customer: <strong>{{ $selectedProject->customer }}</strong></span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="ba-detail-nav-controls" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:flex-end; gap:8px;">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#projectReportCommentsModal">
                        <i class="far fa-comments"></i> Komentar ({{ $selectedProject->comments->count() }})
                    </button>

                    <div class="ba-prev-next-box">
                        <button type="button" @if($prevProjectUrl) onclick="window.location.href='{{ $prevProjectUrl }}'" @else disabled @endif title="Project sebelumnya">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <span class="ba-prev-next-label">Project {{ $selectedProjectNumber }} / {{ $projectTotal }}</span>
                        <button type="button" @if($nextProjectUrl) onclick="window.location.href='{{ $nextProjectUrl }}'" @else disabled @endif title="Project berikutnya">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>

            @if($latestComment)
                <div class="small text-muted mt-2">
                    <i class="far fa-comment-dots"></i>
                    {{ \Illuminate\Support\Str::limit($latestComment->comment, 100) }}
                    <span>· {{ $latestComment->user->name ?? 'Unknown' }} · {{ optional($latestComment->created_at)->format('d M Y H:i') }}</span>
                </div>
            @endif

            <div class="ba-table-wrap" style="margin-top:14px;">
                <table class="ba-table">
                    <thead>
                        <tr>
                            <th>Report</th>
                            <th>Periode mulai</th>
                            <th>Periode selesai</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $report)
                            @php
                                $periodEnd = $report->period_end ? \Carbon\Carbon::parse($report->period_end)->startOfDay() : null;
                                $daysToPeriodEnd = $periodEnd ? now()->startOfDay()->diffInDays($periodEnd, false) : null;
                                $teamSlotCount = $report->teamFiles->count();
                                $expectedTeamCount = $teamSlotCount > 0 ? $teamSlotCount : $selectedProject->teamSupports->count();
                                $uploadedTeamCount = $report->teamFiles->whereNotNull('uploaded_file')->count();
                                $periodReminder = $report->latestPeriodEndNotification();
                                $statusTone = $report->status === 'signoff'
                                    ? 'success'
                                    : (in_array($report->status, ['submitted', 'progress'], true) ? 'info' : 'warning');
                            @endphp
                            <tr>
                                <td><strong>#{{ $report->report_ke }}</strong></td>
                                <td>{{ $report->period_start ? \Carbon\Carbon::parse($report->period_start)->format('d M Y') : '-' }}</td>
                                <td>
                                    <div>{{ $report->period_end ? \Carbon\Carbon::parse($report->period_end)->format('d M Y') : '-' }}</div>
                                    @if($activeTab === 'action' && $daysToPeriodEnd !== null)
                                        @if($daysToPeriodEnd < 0)
                                            <small class="report-deadline-state is-overdue"><i class="fas fa-exclamation-circle"></i> Lewat {{ abs($daysToPeriodEnd) }} hari</small>
                                        @elseif($daysToPeriodEnd === 0)
                                            <small class="report-deadline-state is-today"><i class="fas fa-bell"></i> Berakhir hari ini</small>
                                        @else
                                            <small class="report-deadline-state is-upcoming"><i class="far fa-clock"></i> {{ $daysToPeriodEnd }} hari lagi</small>
                                        @endif
                                    @endif
                                    @if($periodReminder && $periodReminder->status === 'sent')
                                        <small class="report-reminder-state is-sent" title="{{ optional($periodReminder->sent_at)->format('d M Y H:i') }}"><i class="fas fa-envelope"></i> Reminder terkirim</small>
                                    @elseif($periodReminder && $periodReminder->status === 'failed')
                                        <div class="report-reminder-failed">
                                            <small class="report-reminder-state is-failed" title="{{ $periodReminder->error_message }}"><i class="fas fa-exclamation-circle"></i> Reminder gagal</small>
                                            @canany(['send-maintenance-reminder', 'monitoring-laporan-upload-laporan'])
                                                <form method="POST" action="{{ route('project.report.reminder.resend', $report->id) }}">
                                                    @csrf
                                                    <button type="submit" class="report-reminder-retry"><i class="fas fa-redo"></i> Kirim ulang</button>
                                                </form>
                                            @endcanany
                                        </div>
                                    @elseif($report->period_end && \Carbon\Carbon::parse($report->period_end)->isToday() && $report->status !== 'signoff')
                                        <small class="report-reminder-state is-pending"><i class="far fa-clock"></i> Menunggu scheduler</small>
                                    @endif
                                </td>
                                <td>
                                    @can('edit-monitoring-laporan')
                                        <select class="form-control editable monitor-status-select ba-status-select status-{{ $report->status }}" data-id="{{ $report->id }}" data-field="status" aria-label="Status report {{ $report->report_ke }}">
                                            <option value="open" @selected($report->status === 'open')>Open</option>
                                            <option value="progress" @selected($report->status === 'progress')>Progress</option>
                                            <option value="submitted" @selected($report->status === 'submitted')>Submitted</option>
                                            <option value="signoff" @selected($report->status === 'signoff')>Signoff</option>
                                        </select>
                                    @else
                                        <span class="ba-badge tone-{{ $statusTone }}">{{ ucfirst($report->status) }}</span>
                                    @endcan
                                </td>
                                <td class="text-nowrap">
                                    @if(auth()->user()->can('edit-monitoring-laporan') && auth()->user()->can('monitoring-laporan-upload-laporan'))
                                        @if($report->status === 'signoff')
                                            @if($expectedTeamCount > 0)
                                                <a href="{{ route('project.report.upload.form', $report->id) }}" class="btn btn-sm {{ $uploadedTeamCount === $expectedTeamCount ? 'btn-success' : 'btn-primary' }}"><i class="fas fa-users"></i><span>Kelola {{ $uploadedTeamCount }}/{{ $expectedTeamCount }}</span></a>
                                            @elseif($report->uploaded_file)
                                                <a href="{{ route('project.report.download', $report->id) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary" data-loading-ignore><i class="fas fa-eye"></i><span>Lihat file</span></a>
                                                <a href="{{ route('project.report.upload.form', $report->id) }}" class="btn btn-sm btn-success"><i class="fas fa-sync-alt"></i><span>Ganti</span></a>
                                            @else
                                                <a href="{{ route('project.report.upload.form', $report->id) }}" class="btn btn-sm btn-success"><i class="fas fa-upload"></i><span>Upload</span></a>
                                            @endif
                                        @else
                                            <span class="text-muted small"><i class="fas fa-lock"></i> Setelah signoff</span>
                                        @endif
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada laporan pada tab ini untuk project yang dipilih.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="modal fade monitor-modal" id="projectReportCommentsModal" tabindex="-1" role="dialog" aria-labelledby="projectReportCommentsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <div><span class="monitor-eyebrow">Diskusi project</span><h5 class="modal-title" id="projectReportCommentsModalLabel">{{ \Illuminate\Support\Str::limit($selectedProject->nama_project ?? '-', 60) }}</h5></div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="monitor-modal-project-meta">
                            <div><span>Nama project</span><strong>{{ $selectedProject->nama_project ?? '-' }}</strong></div>
                            <div><span>Nomor SPK</span><strong>{{ $selectedProject->nomor_spk ?? '-' }}</strong></div>
                        </div>
                        <div class="table-responsive monitor-modal-table">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Report</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr></thead>
                                <tbody>
                                    @foreach($reports as $pendingReport)
                                        <tr><td>#{{ $pendingReport->report_ke }}</td><td>{{ $pendingReport->period_start ? \Carbon\Carbon::parse($pendingReport->period_start)->format('d M Y') : '-' }}</td><td>{{ $pendingReport->period_end ? \Carbon\Carbon::parse($pendingReport->period_end)->format('d M Y') : '-' }}</td><td><span class="monitor-status-badge status-{{ $pendingReport->status }}">{{ ucfirst($pendingReport->status) }}</span></td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="monitor-comment-history">
                            <h6>Riwayat komentar</h6>
                            @forelse($selectedProject->comments as $comment)
                                <div class="monitor-comment-item">
                                    <div class="monitor-avatar">{{ strtoupper(substr($comment->user->name ?? 'U', 0, 1)) }}</div>
                                    <div><div class="monitor-comment-author"><strong>{{ $comment->user->name ?? 'Unknown' }}</strong><time>{{ optional($comment->created_at)->format('d M Y H:i') }}</time></div><p>{!! nl2br(e($comment->comment)) !!}</p></div>
                                </div>
                            @empty
                                <div class="monitor-empty"><i class="far fa-comments"></i><span>Belum ada komentar untuk project ini.</span></div>
                            @endforelse
                        </div>
                        <form action="{{ route('project.comments.store', $selectedProject->id_project) }}" method="POST" class="monitor-comment-form">
                            @csrf
                            <input type="hidden" name="source" value="monitoring-laporan">
                            <label for="comment_project">Tambahkan komentar</label>
                            <div class="mention-box">
                                <textarea id="comment_project" name="comment" class="form-control mention-input" rows="3" placeholder="Tulis komentar atau alasan perubahan status... Ketik @ untuk mention user" required></textarea>
                                <div class="mention-suggestions d-none"></div>
                            </div>
                            <div class="text-right mt-3"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan komentar</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<div id="save-notification" class="save-toast"><i class="fas fa-check-circle mr-2"></i> Data berhasil disimpan</div>
@endsection

@push('scripts')
<script>
    window.pmoMentionUsers = @json($mentionUsers ?? []);
</script>
<script src="{{ asset('assets/js/mentions.js') }}?v={{ @filemtime(public_path('assets/js/mentions.js')) ?: '1' }}"></script>
<script>
$(function () {
    var filterSubmitting = false;
    var filterLoadingMessage = 'Sedang memuat laporan...';
    var filterForm = $('#report-monitoring-filters');

    function showFilterLoading(message) {
        filterSubmitting = true;
        $('#report-monitoring-apply')
            .prop('disabled', true)
            .html('<i class="fas fa-spinner fa-spin mr-1"></i> Memuat...');

        Swal.fire({
            title: 'Memuat data',
            text: message,
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            onBeforeOpen: function () {
                Swal.showLoading();
            }
        });
    }

    filterForm.on('submit', function (event) {
        if (filterSubmitting) {
            event.preventDefault();
            return;
        }

        showFilterLoading(filterLoadingMessage);
    });

    $('#report-monitoring-customer').on('change', function () {
        $('#report-monitoring-project').val('');
        filterLoadingMessage = 'Memuat project untuk customer yang dipilih...';
        if (typeof this.form.requestSubmit === 'function') {
            this.form.requestSubmit();
        } else {
            filterForm.trigger('submit');
        }
    });

    $('#report-monitoring-project').on('change', function () {
        filterLoadingMessage = 'Memuat laporan untuk project yang dipilih...';
        if (typeof this.form.requestSubmit === 'function') {
            this.form.requestSubmit();
        } else {
            filterForm.trigger('submit');
        }
    });

    $('#report-monitoring-reset').on('click', function (event) {
        if (filterSubmitting) {
            event.preventDefault();
            return;
        }

        showFilterLoading('Menampilkan kembali semua laporan...');
    });

    // Bootstrap menambahkan backdrop langsung ke <body>. Modal yang tetap berada
    // di dalam .app-content akan terjebak stacking context dan tertutup backdrop.
    $('.monitor-modal').appendTo(document.body);

    function showNotification() {
        var toast = $('#save-notification');
        toast.addClass('show');
        setTimeout(function () { toast.removeClass('show'); }, 3000);
    }

    $('.editable').on('change', function () {
        var element = $(this);
        element.addClass('is-loading');
        $.ajax({
            url: "{{ route('project.report.monitoring.update') }}",
            method: 'POST',
            data: { _token: "{{ csrf_token() }}", id: element.data('id'), field: element.data('field'), value: element.val() },
            success: function (response) { if (response.success) { showNotification(); if (response.reload) location.reload(); } },
            error: function (xhr) { alert('Error updating data'); console.error(xhr); },
            complete: function () { element.removeClass('is-loading'); }
        });
    });
});
</script>
@endpush
