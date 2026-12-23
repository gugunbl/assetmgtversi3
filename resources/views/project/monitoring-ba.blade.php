@extends('layouts.app')

@section('hide_page_header', true)

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/monitoring-ba.css') }}?v={{ @filemtime(public_path('assets/css/monitoring-ba.css')) ?: '1' }}">
<link rel="stylesheet" href="{{ asset('assets/css/mentions.css') }}?v={{ @filemtime(public_path('assets/css/mentions.css')) ?: '1' }}">
@endpush

@section('content')
@php
    $companyName = $currentCompany->name ?? config('app.name', 'ISDU');
    $companyLogo = $currentCompany->logo ?? null;
@endphp

<div class="ba-dashboard-wrap" id="ba-monitoring-root">
    {{-- MODE 1 HEADER --}}
    <header class="ba-dash-header">
        <div class="ba-dash-title-group">
            <h2>Monitoring BA (TOP Maintenance)</h2>
            <p>Monitoring progress Berita Acara (BA) / TOP setiap project, status, dan hambatan.</p>
        </div>

        <div class="ba-dash-header-actions">
            <div class="ba-last-update" title="Pembaruan data terakhir dari database">
                <i class="far fa-clock"></i>
                <span>Update terakhir: <strong>{{ $lastUpdatedLabel }}</strong></span>
            </div>

            <div class="ba-export-group">
                <a href="{{ route('project.ba.export.pdf', array_merge(request()->query(), ['tab' => $activeTab])) }}" class="btn btn-outline-danger bg-white" data-loading-ignore>
                    <i class="far fa-file-pdf mr-1"></i> PDF
                </a>
                <a href="{{ route('project.ba.export.excel', array_merge(request()->query(), ['tab' => $activeTab])) }}" class="btn btn-outline-success bg-white" data-loading-ignore>
                    <i class="far fa-file-excel mr-1"></i> Excel
                </a>
            </div>

            <div class="ba-mode-switch" role="group" aria-label="Pilih mode tampilan">
                <button type="button" class="ba-mode-btn is-active" id="btn-mode-monitoring">
                    <i class="fas fa-desktop"></i> Monitoring
                </button>
                <button type="button" class="ba-mode-btn" id="btn-mode-presentation" {{ $numberedProjects->isEmpty() ? 'disabled' : '' }}>
                    <i class="fas fa-tv"></i> Presentasi
                </button>
            </div>

            <button type="button" class="ba-icon-btn" id="btn-dashboard-fullscreen" title="Layar penuh" aria-label="Layar penuh">
                <i class="fas fa-expand"></i>
            </button>
        </div>
    </header>

    {{-- 5 KPI CARDS --}}
    <section class="ba-kpi-grid" aria-label="Ringkasan KPI BA">
        <div class="ba-kpi-card tone-navy" title="Project dengan status maintenance aktif">
            <span class="ba-kpi-icon"><i class="far fa-folder-open"></i></span>
            <div class="ba-kpi-body">
                <span class="ba-kpi-label">Total Project</span>
                <div class="ba-kpi-value-row">
                    <strong class="ba-kpi-value">{{ $kpi['total_projects'] }}</strong>
                </div>
            </div>
        </div>

        <div class="ba-kpi-card tone-purple" title="BA berstatus belum paid pada project maintenance aktif">
            <span class="ba-kpi-icon"><i class="far fa-file-alt"></i></span>
            <div class="ba-kpi-body">
                <span class="ba-kpi-label">Total BA</span>
                <div class="ba-kpi-value-row">
                    <strong class="ba-kpi-value">{{ $kpi['total_ba'] }}</strong>
                </div>
            </div>
        </div>

        <div class="ba-kpi-card tone-green" title="BA berstatus paid; persentase memakai total seluruh BA terdaftar">
            <span class="ba-kpi-icon"><i class="fas fa-check-circle"></i></span>
            <div class="ba-kpi-body">
                <span class="ba-kpi-label">BA Selesai</span>
                <div class="ba-kpi-value-row">
                    <strong class="ba-kpi-value">{{ $kpi['selesai'] }}</strong>
                    <span class="ba-kpi-pct">({{ $kpi['selesai_pct'] }}%)</span>
                </div>
            </div>
        </div>

        <div class="ba-kpi-card tone-blue" title="BA Submitted/Revision yang sudah lewat periode (overdue)">
            <span class="ba-kpi-icon"><i class="fas fa-sync-alt"></i></span>
            <div class="ba-kpi-body">
                <span class="ba-kpi-label">BA Berjalan</span>
                <div class="ba-kpi-value-row">
                    <strong class="ba-kpi-value">{{ $kpi['berjalan'] }}</strong>
                    <span class="ba-kpi-pct">({{ $kpi['berjalan_pct'] }}%)</span>
                </div>
            </div>
        </div>

        <div class="ba-kpi-card tone-red" title="BA belum paid yang sudah lewat periode dengan status Planned atau Wait Reporting">
            <span class="ba-kpi-icon"><i class="fas fa-exclamation-triangle"></i></span>
            <div class="ba-kpi-body">
                <span class="ba-kpi-label">Overdue</span>
                <div class="ba-kpi-value-row">
                    <strong class="ba-kpi-value">{{ $kpi['overdue'] }}</strong>
                    <span class="ba-kpi-pct">({{ $kpi['overdue_pct'] }}%)</span>
                </div>
            </div>
        </div>
    </section>

    {{-- FILTER & PROJECT SELECTOR TOOLBAR --}}
    <div class="ba-toolbar-card" aria-label="Filter dan pilih project">
        <div class="ba-toolbar-pills">
            <a href="{{ route('project.ba.monitoring', array_merge(request()->query(), ['health' => 'all', 'page' => null])) }}"
               class="ba-health-pill {{ $healthFilter === 'all' ? 'is-active' : '' }}">
                Semua ({{ $filterCounts['all'] }})
            </a>
            <a href="{{ route('project.ba.monitoring', array_merge(request()->query(), ['health' => 'attention', 'page' => null])) }}"
               class="ba-health-pill {{ $healthFilter === 'attention' ? 'is-active' : '' }}">
                Perlu Atensi ({{ $filterCounts['attention'] }})
            </a>
            <a href="{{ route('project.ba.monitoring', array_merge(request()->query(), ['health' => 'overdue', 'page' => null])) }}"
               class="ba-health-pill {{ $healthFilter === 'overdue' ? 'is-active' : '' }}">
                Overdue ({{ $filterCounts['overdue'] }})
            </a>
        </div>

        <form action="{{ route('project.ba.monitoring') }}" method="GET" class="ba-toolbar-filters">
            <input type="hidden" name="health" value="{{ $healthFilter }}">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <select id="ba-project-jump" class="form-control ba-toolbar-select ba-project-jump-select" aria-label="Pilih project">
                @foreach($numberedProjects as $proj)
                    <option value="{{ $proj['id'] }}">
                        {{ $proj['display_number'] }} · {{ \Illuminate\Support\Str::limit($proj['nama_project'], 48) }} ({{ $proj['health_label'] }})
                    </option>
                @endforeach
            </select>

            <div class="ba-search-box">
                <i class="fas fa-search"></i>
                <input type="search" name="search" class="form-control" placeholder="Cari nama project..." value="{{ $search }}">
            </div>

            <select name="pm_maintenance" class="form-control ba-toolbar-select" aria-label="Filter PM Maintenance">
                <option value="">Semua PM</option>
                @foreach($listPM as $pm)
                    <option value="{{ $pm->id_pm }}" @selected((string) $pm_maintenance === (string) $pm->id_pm)>{{ $pm->nama_pm }}</option>
                @endforeach
            </select>

            <select name="sort" class="form-control ba-toolbar-select" aria-label="Urutkan project">
                <option value="priority" @selected($sortBy === 'priority')>Urut: Prioritas</option>
                <option value="name" @selected($sortBy === 'name')>Urut: Nama A–Z</option>
                <option value="progress_asc" @selected($sortBy === 'progress_asc')>Progress Terendah</option>
                <option value="progress_desc" @selected($sortBy === 'progress_desc')>Progress Tertinggi</option>
            </select>

            <button type="submit" class="btn btn-sm btn-primary" style="height:36px; border-radius:9px; font-weight:700;">
                <i class="fas fa-filter mr-1"></i> Terapkan
            </button>
            <a href="{{ route('project.ba.monitoring') }}" class="btn btn-sm btn-light" style="height:36px; border-radius:9px; display:inline-flex; align-items:center;" title="Reset semua filter">
                <i class="fas fa-undo-alt"></i>
            </a>
        </form>
    </div>

    {{-- FULL-WIDTH SELECTED PROJECT DETAIL --}}
    <section class="ba-detail-panel" id="ba-detail-panel" aria-live="polite">
        @if($numberedProjects->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="far fa-folder-open fa-3x mb-3"></i>
                <h4>Tidak ada data BA untuk ditampilkan</h4>
                <p class="mb-0">Ubah kata kunci pencarian atau filter di atas.</p>
            </div>
        @else
            <div id="ba-detail-content"></div>
        @endif
    </section>
</div>

{{-- MODE 2: PRESENTATION MODE OVERLAY --}}
<div class="ba-presentation-overlay" id="ba-presentation-overlay" role="dialog" aria-modal="true" aria-label="Mode Presentasi Monitoring BA">
    <header class="ba-pres-header">
        <div class="ba-pres-brand">
            <div class="ba-pres-logo-pill">
                @if($companyLogo)
                    <img src="{{ asset($companyLogo) }}" alt="{{ $companyName }}">
                @endif
                <span>ISDU</span>
            </div>
            <div>
                <div class="ba-pres-title">Monitoring BA (TOP Maintenance)</div>
            </div>
            <span class="ba-badge tone-info" style="background: rgba(37,131,216,.22); color: #fff; border-color: rgba(37,131,216,.5);">
                <i class="fas fa-tv"></i> Mode Presentasi
            </span>
        </div>

        <div class="ba-pres-controls">
            <select id="pres-project-selector" class="ba-pres-select" aria-label="Pilih project presentasi"></select>

            <select id="pres-autoplay-interval" class="ba-pres-select" style="max-width: 96px;" aria-label="Interval Auto Play">
                <option value="10000">10 detik</option>
                <option value="20000" selected>20 detik</option>
                <option value="30000">30 detik</option>
            </select>

            <button type="button" class="ba-pres-btn" id="pres-autoplay-play" title="Putar otomatis">
                <i class="fas fa-play"></i> Play
            </button>
            <button type="button" class="ba-pres-btn" id="pres-autoplay-pause" title="Jeda" style="display:none;">
                <i class="fas fa-pause"></i> Pause
            </button>
            <button type="button" class="ba-pres-btn" id="pres-autoplay-stop" title="Hentikan" style="display:none;">
                <i class="fas fa-stop"></i> Stop
            </button>

            <button type="button" class="ba-pres-btn" id="pres-fullscreen-btn" title="Fullscreen">
                <i class="fas fa-expand"></i>
            </button>
            <button type="button" class="ba-pres-btn" id="pres-exit-btn" style="border-color: rgba(215,25,32,.6); background: rgba(215,25,32,.25);">
                <i class="fas fa-times"></i> Keluar Presentasi
            </button>
        </div>
    </header>

    <div id="ba-pres-body" style="flex: 1; display: flex; flex-direction: column;"></div>

    <footer class="ba-pres-footer">
        <button type="button" class="ba-pres-nav-btn" id="pres-prev-btn">
            <i class="fas fa-arrow-left"></i> Project Sebelumnya
        </button>

        <div style="display: flex; align-items: center; gap: 14px;">
            <div class="ba-pres-dots" id="pres-dots"></div>
            <span id="pres-footer-counter" style="font-weight: 800; font-size: .95rem;"></span>
        </div>

        <button type="button" class="ba-pres-nav-btn is-primary" id="pres-next-btn">
            Project Berikutnya <i class="fas fa-arrow-right"></i>
        </button>
    </footer>
</div>

<div id="save-notification" class="save-toast"><i class="fas fa-check-circle mr-2"></i> Data berhasil disimpan</div>
@endsection

@push('scripts')
<script>
    window.pmoMentionUsers = @json($mentionUsers ?? []);
</script>
<script src="{{ asset('assets/js/mentions.js') }}?v={{ @filemtime(public_path('assets/js/mentions.js')) ?: '1' }}"></script>
<script src="{{ asset('assets/vendor/chart.js/dist/Chart.min.js') }}"></script>
<script>
(function () {
    var allProjects = @json($numberedProjects->values());
    var pagedProjects = @json($paginatedProjects->getCollection()->values());
    var initialProjectId = @json($selectedProjectId);
    var csrfToken = @json(csrf_token());
    var currentTab = 'overview';
    var currentProjectId = null;
    var canEditBA = @json(auth()->user()->can('edit-monitoring-ba'));
    var monitoringChart = null;
    var presentationChart = null;
    var autoPlayTimer = null;
    var isPresentationOpen = false;

    if (!allProjects.length) {
        return;
    }

    // Pastikan overlay berada di root body agar bebas dari stacking context .main-content
    $('#ba-presentation-overlay').appendTo(document.body);

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function findProjectById(id) {
        for (var i = 0; i < allProjects.length; i++) {
            if (Number(allProjects[i].id) === Number(id)) {
                return allProjects[i];
            }
        }
        return pagedProjects[0] || allProjects[0];
    }

    function getProjectIndex(id) {
        for (var i = 0; i < allProjects.length; i++) {
            if (Number(allProjects[i].id) === Number(id)) {
                return i;
            }
        }
        return 0;
    }

    function showToast() {
        var toast = $('#save-notification');
        toast.addClass('show');
        setTimeout(function () { toast.removeClass('show'); }, 2800);
    }

    function pct(count, total) {
        if (!total) return 0;
        return Math.round((count / total) * 100);
    }

    function statusBadgeClass(status) {
        if (status === 'paid') return 'tone-success';
        if (status === 'revision') return 'tone-danger';
        if (status === 'submitted') return 'tone-info';
        if (status === 'wait_reporting') return 'tone-warning';
        return 'tone-warning';
    }

    function statusLegendHtml(project) {
        var t = project.total_ba || 0;
        var rows = [
            ['Planned', project.status_counts.planned, '#94A3B8'],
            ['Wait Reporting', project.status_counts.wait_reporting, '#E6A323'],
            ['Submitted', project.status_counts.submitted, '#2583D8'],
            ['Revision', project.status_counts.revision, '#DC3545'],
            ['Paid', project.status_counts.paid, '#16A36A']
        ];

        return rows.map(function (r) {
            return '<div class="ba-legend-row"><span class="ba-legend-left"><span class="ba-legend-dot" style="background:' + r[2] + ';"></span>' + r[0] + '</span><span class="ba-legend-val">' + r[1] + ' (' + pct(r[1], t) + '%)</span></div>';
        }).join('');
    }

    function buildBaSummaryRows(bas) {
        var rows = [];
        var paidRun = [];

        function flushPaidRun() {
            if (!paidRun.length) return;
            if (paidRun.length === 1) {
                var single = paidRun[0];
                rows.push({
                    is_recap: false,
                    top_label: 'TOP ' + single.top_ke,
                    periode_label: escapeHtml(single.periode_start) + ' – ' + escapeHtml(single.periode_end),
                    status: single.status,
                    status_label: single.status_label,
                    signer_label: single.signer_done + '/' + single.signer_total,
                    condition_tone: single.condition_tone,
                    condition_label: single.condition_label
                });
            } else {
                var first = paidRun[0];
                var last = paidRun[paidRun.length - 1];
                rows.push({
                    is_recap: true,
                    top_label: 'TOP ' + first.top_ke + ' – ' + last.top_ke,
                    periode_label: escapeHtml(first.periode_start) + ' s/d ' + escapeHtml(last.periode_end),
                    status: 'paid',
                    status_label: 'Paid (' + paidRun.length + ' TOP)',
                    signer_label: 'Sudah Paid',
                    condition_tone: 'success',
                    condition_label: 'Completed'
                });
            }
            paidRun = [];
        }

        for (var i = 0; i < bas.length; i++) {
            var ba = bas[i];
            if (ba.status === 'paid') {
                paidRun.push(ba);
            } else {
                flushPaidRun();
                rows.push({
                    is_recap: false,
                    top_label: 'TOP ' + ba.top_ke,
                    periode_label: escapeHtml(ba.periode_start) + ' – ' + escapeHtml(ba.periode_end),
                    status: ba.status,
                    status_label: ba.status_label,
                    signer_label: ba.signer_done + '/' + ba.signer_total,
                    condition_tone: ba.condition_tone,
                    condition_label: ba.condition_label
                });
            }
        }
        flushPaidRun();
        return rows;
    }

    function renderDonut(canvasId, project, isDark) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || typeof Chart === 'undefined') return null;

        var dataValues = [
            project.status_counts.planned,
            project.status_counts.wait_reporting,
            project.status_counts.submitted,
            project.status_counts.revision,
            project.status_counts.paid
        ];
        var hasAny = dataValues.some(function (v) { return v > 0; });

        return new Chart(canvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Planned', 'Wait Reporting', 'Submitted', 'Revision', 'Paid'],
                datasets: [{
                    data: hasAny ? dataValues : [1],
                    backgroundColor: hasAny
                        ? ['#94A3B8', '#E6A323', '#2583D8', '#DC3545', '#16A36A']
                        : [isDark ? 'rgba(255,255,255,0.15)' : '#e2e8f0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutoutPercentage: 70,
                legend: { display: false },
                tooltips: { enabled: hasAny }
            }
        });
    }

    function renderMonitoringDetail(project) {
        currentProjectId = project.id;
        $('#ba-project-jump').val(String(project.id));
        var idx = getProjectIndex(project.id);
        var total = allProjects.length;
        var prevDisabled = idx <= 0 ? 'disabled' : '';
        var nextDisabled = idx >= total - 1 ? 'disabled' : '';

        $('.ba-project-card-btn').removeClass('is-selected');
        $('.ba-project-card-btn[data-project-id="' + project.id + '"]').addClass('is-selected');

        var t = project.total_ba;
        var blocker = project.latest_blocker;
        var blockerHtml = blocker
            ? '<div class="ba-blocker-box">' +
                '<div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:6px;">' +
                    (blocker.top_label ? '<span class="ba-badge tone-danger">' + escapeHtml(blocker.top_label) + '</span>' : '<span class="ba-badge tone-warning">Catatan Project</span>') +
                    '<small class="text-muted">' + escapeHtml(blocker.user_name) + '</small>' +
                '</div>' +
                '<p class="ba-blocker-text">' + escapeHtml(blocker.comment) + '</p>' +
                '<div class="ba-blocker-foot"><span>Update: ' + escapeHtml(blocker.date_label) + '</span></div>' +
              '</div>'
            : '<div class="ba-blocker-box is-empty"><p class="mb-0 small">Belum ada catatan hambatan atau komentar pada project ini.</p></div>';

        var summaryRows = buildBaSummaryRows(project.bas);
        var overviewPreviewRows = summaryRows.slice(0, 6).map(function (r) {
            return '<tr>' +
                '<td><strong>' + escapeHtml(r.top_label) + '</strong></td>' +
                '<td>' + r.periode_label + '</td>' +
                '<td><span class="ba-badge ' + statusBadgeClass(r.status) + '">' + escapeHtml(r.status_label) + '</span></td>' +
                '<td>' + (r.is_recap ? '<span class="text-success font-weight-bold"><i class="fas fa-check-double mr-1"></i>' + escapeHtml(r.signer_label) + '</span>' : '<i class="far fa-user mr-1"></i>' + escapeHtml(r.signer_label)) + '</td>' +
                '<td><span class="ba-badge tone-' + escapeHtml(r.condition_tone) + '">' + escapeHtml(r.condition_label) + '</span></td>' +
            '</tr>';
        }).join('');

        var recentActivityHtml = project.comments.slice(0, 3).map(function (c) {
            return '<div class="ba-timeline-item ' + (c.is_blocker ? 'is-priority' : '') + '">' +
                '<div class="ba-timeline-head"><span>' + escapeHtml(c.date_label) + '</span>' +
                (c.top_label ? '<span class="ba-badge tone-danger">' + escapeHtml(c.top_label) + '</span>' : '') + '</div>' +
                '<div class="ba-timeline-body">' + escapeHtml(c.comment) + '</div>' +
            '</div>';
        }).join('');

        if (!recentActivityHtml) {
            recentActivityHtml = '<p class="text-muted small mb-0">Belum ada komentar atau aktivitas tercatat.</p>';
        }

        // Detail BA Tab Rows (interactive status + signer + actions)
        var detailBaRows = project.bas.map(function (ba) {
            var signersHtml = ba.signers.length
                ? ba.signers.map(function (s) {
                    var cls = s.checked ? 'is-complete' : 'is-pending';
                    var dis = (ba.status === 'paid' || !canEditBA) ? 'disabled' : '';
                    return '<label class="ba-signer-chip ' + cls + '">' +
                        '<input type="checkbox" class="ba-signer-checkbox" data-ba-id="' + ba.id + '" data-signer-index="' + s.index + '" ' + (s.checked ? 'checked' : '') + ' ' + dis + '>' +
                        '<span>' + escapeHtml(s.label) + '</span>' +
                    '</label>';
                }).join('')
                : '<span class="text-muted small">Signer belum diatur</span>';

            var actionHtml = '';
            if (ba.can_upload) {
                if (ba.status === 'paid') {
                    if (ba.uploaded_file && ba.download_url) {
                        actionHtml += '<a href="' + escapeHtml(ba.download_url) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary mr-1" data-loading-ignore><i class="fas fa-eye"></i> Lihat File</a>';
                    }
                    if (ba.upload_url) {
                        actionHtml += '<a href="' + escapeHtml(ba.upload_url) + '" class="btn btn-sm ' + (ba.uploaded_file ? 'btn-success' : 'btn-primary') + '">' +
                            '<i class="fas ' + (ba.uploaded_file ? 'fa-sync-alt' : 'fa-cloud-upload-alt') + '"></i> ' + (ba.uploaded_file ? 'Ganti' : 'Upload BA') + '</a>';
                    }
                } else {
                    actionHtml = '<span class="text-muted small"><i class="fas fa-lock mr-1"></i>Setelah paid</span>';
                }
            } else {
                actionHtml = '<span class="text-muted small">Tidak ada akses</span>';
            }

            return '<tr data-ba-row="' + ba.id + '">' +
                '<td><strong>TOP ' + ba.top_ke + '</strong></td>' +
                '<td class="text-nowrap">' + escapeHtml(ba.periode_start) + ' – ' + escapeHtml(ba.periode_end) + '</td>' +
                '<td>' +
                    (canEditBA
                        ? '<select class="form-control ba-status-select" data-id="' + ba.id + '" data-field="status" aria-label="Status TOP ' + ba.top_ke + '">' +
                            '<option value="planned"' + (ba.status === 'planned' ? ' selected' : '') + '>Planned</option>' +
                            '<option value="wait_reporting"' + (ba.status === 'wait_reporting' ? ' selected' : '') + '>Wait Reporting</option>' +
                            '<option value="submitted"' + (ba.status === 'submitted' ? ' selected' : '') + '>Submitted</option>' +
                            '<option value="revision"' + (ba.status === 'revision' ? ' selected' : '') + '>Revision</option>' +
                            '<option value="paid"' + (ba.status === 'paid' ? ' selected' : '') + '>Paid</option>' +
                          '</select>'
                        : '<span class="ba-badge ' + statusBadgeClass(ba.status) + '">' + escapeHtml(ba.status_label) + '</span>') +
                '</td>' +
                '<td><div class="ba-signer-list">' + signersHtml + '</div></td>' +
                '<td><span class="ba-badge tone-' + escapeHtml(ba.condition_tone) + '">' + escapeHtml(ba.condition_label) + '</span></td>' +
                '<td class="text-nowrap">' + actionHtml + '</td>' +
            '</tr>';
        }).join('');

        // Comments Tab
        var commentsHtml = project.comments.map(function (c) {
            return '<div class="ba-comment-card ' + (c.is_blocker ? 'is-blocker' : '') + '">' +
                '<div class="d-flex align-items-center justify-content-between flex-wrap mb-1" style="gap:6px;">' +
                    '<div><strong>' + escapeHtml(c.user_name) + '</strong> ' +
                        (c.top_label ? '<span class="ba-badge tone-info ml-1">' + escapeHtml(c.top_label) + '</span>' : '') +
                        (c.is_blocker ? '<span class="ba-badge tone-danger ml-1"><i class="fas fa-flag"></i> Perlu Perhatian</span>' : '') +
                    '</div>' +
                    '<small class="text-muted">' + escapeHtml(c.date_label) + '</small>' +
                '</div>' +
                '<p class="mb-0" style="font-size:.84rem; white-space:pre-line;">' + escapeHtml(c.comment) + '</p>' +
            '</div>';
        }).join('');
        if (!commentsHtml) {
            commentsHtml = '<div class="text-center text-muted py-4">Belum ada komentar untuk project ini.</div>';
        }

        // Timeline Tab
        var timelineHtml = project.timeline.map(function (ev) {
            return '<div class="ba-timeline-item ' + (ev.is_priority ? 'is-priority' : '') + '">' +
                '<div class="ba-timeline-head">' +
                    '<span><strong>' + escapeHtml(ev.top_label) + '</strong> · ' + escapeHtml(ev.actor) + '</span>' +
                    '<span>' + escapeHtml(ev.date_label) + '</span>' +
                '</div>' +
                '<div class="ba-timeline-body">' + escapeHtml(ev.title) + '</div>' +
            '</div>';
        }).join('');
        if (!timelineHtml) {
            timelineHtml = '<div class="text-center text-muted py-4">Belum ada histori aktivitas tercatat di database.</div>';
        }

        // Dokumen Tab
        var docsRows = project.bas.map(function (ba) {
            var docInfo = ba.uploaded_file
                ? '<span class="ba-badge tone-success"><i class="fas fa-check"></i> Tersedia</span> <small class="text-muted ml-1">' + escapeHtml(ba.uploaded_original_name) + '</small>'
                : '<span class="ba-badge tone-warning">Belum diunggah</span>';
            var docAction = '';
            if (ba.can_upload) {
                if (ba.uploaded_file && ba.download_url) {
                    docAction += '<a href="' + escapeHtml(ba.download_url) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary mr-1" data-loading-ignore><i class="fas fa-eye"></i> Lihat File</a>';
                }
                if (ba.status === 'paid' && ba.upload_url) {
                    docAction += '<a href="' + escapeHtml(ba.upload_url) + '" class="btn btn-sm btn-success"><i class="fas fa-cloud-upload-alt"></i> ' + (ba.uploaded_file ? 'Ganti' : 'Upload BA') + '</a>';
                }
            }
            return '<tr>' +
                '<td><strong>TOP ' + ba.top_ke + '</strong></td>' +
                '<td>' + escapeHtml(ba.periode_start) + ' – ' + escapeHtml(ba.periode_end) + '</td>' +
                '<td><span class="ba-badge ' + statusBadgeClass(ba.status) + '">' + escapeHtml(ba.status_label) + '</span></td>' +
                '<td>' + docInfo + (ba.uploaded_at ? '<div class="small text-muted">Upload: ' + escapeHtml(ba.uploaded_at) + '</div>' : '') + '</td>' +
                '<td class="text-nowrap">' + (docAction || '<span class="text-muted small">-</span>') + '</td>' +
            '</tr>';
        }).join('');

        var html =
            '<div class="ba-detail-header">' +
                '<div class="ba-detail-title-wrap">' +
                    '<span class="ba-detail-num">' + escapeHtml(project.display_number) + '</span>' +
                    '<div>' +
                        '<h3>' + (project.edit_url ? '<a href="' + escapeHtml(project.edit_url) + '">' + escapeHtml(project.nama_project) + '</a>' : '<span>' + escapeHtml(project.nama_project) + '</span>') + '</h3>' +
                        '<div class="ba-detail-meta-bar">' +
                            '<span><i class="far fa-building"></i> Customer: <strong>' + escapeHtml(project.customer) + '</strong></span>' +
                            '<span><i class="far fa-user"></i> PM: <strong>' + escapeHtml(project.pm_name) + '</strong></span>' +
                            '<span><i class="far fa-file-alt"></i> Total BA: <strong>' + project.total_ba + '</strong></span>' +
                            '<span><i class="far fa-clock"></i> Belum Paid: <strong>' + project.unpaid_ba_count + '</strong></span>' +
                            '<span><i class="far fa-calendar-alt"></i> Periode: <strong>' + escapeHtml(project.periode_project) + '</strong></span>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="ba-detail-nav-controls">' +
                    '<a href="' + escapeHtml('{{ route('project.ba.export.pdf', array_merge(request()->query(), ['scope' => 'single'])) }}&project_id=' + project.id) + '" class="btn btn-sm btn-outline-danger" style="border-radius:9px; font-weight:700;" data-loading-ignore title="Export PDF project ini saja"><i class="far fa-file-pdf mr-1"></i> PDF Project</a>' +
                    '<span class="ba-badge ba-health-pill-lg tone-' + escapeHtml(project.health_tone) + '">' + escapeHtml(project.health_label) + '</span>' +
                    '<div class="ba-prev-next-box">' +
                        '<button type="button" id="ba-detail-prev" ' + prevDisabled + ' title="Project sebelumnya"><i class="fas fa-chevron-left"></i></button>' +
                        '<span class="ba-prev-next-label">Project ' + (idx + 1) + ' / ' + total + '</span>' +
                        '<button type="button" id="ba-detail-next" ' + nextDisabled + ' title="Project berikutnya"><i class="fas fa-chevron-right"></i></button>' +
                    '</div>' +
                '</div>' +
            '</div>' +

            '<div class="ba-detail-tabs" role="tablist">' +
                '<button type="button" class="ba-detail-tab-btn ' + (currentTab === 'overview' ? 'is-active' : '') + '" data-ba-tab="overview"><i class="fas fa-th-large"></i> Overview</button>' +
                '<button type="button" class="ba-detail-tab-btn ' + (currentTab === 'detail' ? 'is-active' : '') + '" data-ba-tab="detail"><i class="far fa-list-alt"></i> Detail BA (' + project.total_ba + ')</button>' +
                '<button type="button" class="ba-detail-tab-btn ' + (currentTab === 'comments' ? 'is-active' : '') + '" data-ba-tab="comments"><i class="far fa-comments"></i> Komentar & Issue (' + project.comments_count + ')</button>' +
                '<button type="button" class="ba-detail-tab-btn ' + (currentTab === 'timeline' ? 'is-active' : '') + '" data-ba-tab="timeline"><i class="fas fa-history"></i> Timeline</button>' +
                '<button type="button" class="ba-detail-tab-btn ' + (currentTab === 'documents' ? 'is-active' : '') + '" data-ba-tab="documents"><i class="far fa-folder-open"></i> Dokumen</button>' +
            '</div>' +

            {{-- TAB 1: OVERVIEW --}}
            '<div class="ba-tab-pane ' + (currentTab === 'overview' ? 'is-active' : '') + '" data-ba-pane="overview">' +
                '<div class="ba-overview-top-grid">' +
                    '<div class="ba-panel-card">' +
                        '<h4 class="ba-panel-card-title"><span>Progress BA</span></h4>' +
                        '<div class="ba-donut-wrap">' +
                            '<div class="ba-donut-canvas-box">' +
                                '<canvas id="ba-overview-donut" width="120" height="120"></canvas>' +
                                '<div class="ba-donut-center"><strong>' + t + '</strong><span>Total BA</span></div>' +
                            '</div>' +
                            '<div class="ba-donut-legend">' +
                                statusLegendHtml(project) +
                            '</div>' +
                        '</div>' +
                    '</div>' +

                    '<div class="ba-panel-card">' +
                        '<h4 class="ba-panel-card-title"><span>Status Project</span></h4>' +
                        '<div class="ba-health-box tone-' + escapeHtml(project.health_tone) + '">' +
                            '<span class="ba-badge tone-' + escapeHtml(project.health_tone) + '">' + escapeHtml(project.health_label) + '</span>' +
                            '<p>' + escapeHtml(project.health_reason) + '</p>' +
                        '</div>' +
                    '</div>' +

                    '<div class="ba-panel-card">' +
                        '<h4 class="ba-panel-card-title"><span><i class="fas fa-flag text-danger mr-1"></i> Hambatan Terakhir</span></h4>' +
                        blockerHtml +
                    '</div>' +
                '</div>' +

                '<div class="ba-overview-bottom-grid">' +
                    '<div class="ba-panel-card">' +
                        '<h4 class="ba-panel-card-title"><span>Daftar BA (TOP)</span><button type="button" class="btn btn-sm btn-link p-0 js-jump-tab" data-target-tab="detail">Kelola semua →</button></h4>' +
                        '<div class="ba-table-wrap"><table class="ba-table"><thead><tr><th>TOP</th><th>Periode BA</th><th>Status</th><th>Signer</th><th>Kondisi</th></tr></thead><tbody>' + overviewPreviewRows + '</tbody></table></div>' +
                    '</div>' +
                    '<div class="ba-panel-card">' +
                        '<h4 class="ba-panel-card-title"><span>Aktivitas / Komentar Terakhir</span><button type="button" class="btn btn-sm btn-link p-0 js-jump-tab" data-target-tab="comments">Lihat semua (' + project.comments_count + ') →</button></h4>' +
                        '<div class="ba-timeline">' + recentActivityHtml + '</div>' +
                    '</div>' +
                '</div>' +
            '</div>' +

            {{-- TAB 2: DETAIL BA --}}
            '<div class="ba-tab-pane ' + (currentTab === 'detail' ? 'is-active' : '') + '" data-ba-pane="detail">' +
                '<div class="ba-table-wrap">' +
                    '<table class="ba-table">' +
                        '<thead><tr><th>TOP</th><th>Periode BA</th><th>Status</th><th>Progress Signer</th><th>Kondisi</th><th>Action</th></tr></thead>' +
                        '<tbody>' + detailBaRows + '</tbody>' +
                    '</table>' +
                '</div>' +
            '</div>' +

            {{-- TAB 3: KOMENTAR & ISSUE --}}
            '<div class="ba-tab-pane ' + (currentTab === 'comments' ? 'is-active' : '') + '" data-ba-pane="comments">' +
                '<form action="' + escapeHtml(project.comment_store_url) + '" method="POST" class="ba-comment-form">' +
                    '<input type="hidden" name="_token" value="' + escapeHtml(csrfToken) + '">' +
                    '<label class="font-weight-bold small mb-2">Tambahkan Komentar / Catatan Hambatan</label>' +
                    '<div class="mention-box mb-2">' +
                        '<textarea name="comment" class="form-control mention-input" rows="2" required placeholder="Tulis perkembangan, kendala, atau tindak lanjut BA... Ketik @ untuk mention user"></textarea>' +
                        '<div class="mention-suggestions d-none"></div>' +
                    '</div>' +
                    '<input type="hidden" name="source" value="monitoring-ba">' +
                    '<div class="text-right"><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane mr-1"></i> Simpan Komentar</button></div>' +
                '</form>' +
                commentsHtml +
            '</div>' +

            {{-- TAB 4: TIMELINE --}}
            '<div class="ba-tab-pane ' + (currentTab === 'timeline' ? 'is-active' : '') + '" data-ba-pane="timeline">' +
                '<div class="ba-timeline">' + timelineHtml + '</div>' +
            '</div>' +

            {{-- TAB 5: DOKUMEN --}}
            '<div class="ba-tab-pane ' + (currentTab === 'documents' ? 'is-active' : '') + '" data-ba-pane="documents">' +
                '<div class="ba-table-wrap">' +
                    '<table class="ba-table">' +
                        '<thead><tr><th>TOP</th><th>Periode BA</th><th>Status</th><th>Dokumen BA</th><th>Aksi</th></tr></thead>' +
                        '<tbody>' + docsRows + '</tbody>' +
                    '</table>' +
                '</div>' +
            '</div>';

        $('#ba-detail-content').html(html);

        if (monitoringChart) {
            monitoringChart.destroy();
            monitoringChart = null;
        }
        monitoringChart = renderDonut('ba-overview-donut', project, false);
    }

    function renderPresentation(project) {
        currentProjectId = project.id;
        $('#ba-project-jump').val(String(project.id));
        var idx = getProjectIndex(project.id);
        var total = allProjects.length;
        var t = project.total_ba;

        $('#pres-project-selector').val(String(project.id));
        $('#pres-prev-btn').prop('disabled', idx <= 0);
        $('#pres-next-btn').prop('disabled', idx >= total - 1);
        $('#pres-footer-counter').text(project.display_number + ' / ' + String(total).padStart(2, '0'));

        var dotsHtml = '';
        if (total <= 20) {
            for (var d = 0; d < total; d++) {
                dotsHtml += '<button type="button" class="ba-pres-dot ' + (d === idx ? 'is-active' : '') + '" data-pres-index="' + d + '" aria-label="Project ' + (d + 1) + '"></button>';
            }
        }
        $('#pres-dots').html(dotsHtml);

        var blocker = project.latest_blocker;
        var blockerHtml = blocker
            ? '<div class="ba-pres-blocker-panel">' +
                '<div class="d-flex align-items-center justify-content-between mb-2">' +
                    (blocker.top_label ? '<span class="ba-badge tone-danger">' + escapeHtml(blocker.top_label) + '</span>' : '<span class="ba-badge tone-warning">Catatan Utama</span>') +
                    '<small class="text-muted">Update: ' + escapeHtml(blocker.date_label) + '</small>' +
                '</div>' +
                '<div style="font-weight: 600;">' + escapeHtml(blocker.comment) + '</div>' +
              '</div>'
            : '<div class="text-muted">Belum ada catatan hambatan pada project ini.</div>';

        var presSummaryRows = buildBaSummaryRows(project.bas);
        var baRowsHtml = presSummaryRows.map(function (r) {
            return '<tr>' +
                '<td><strong>' + escapeHtml(r.top_label) + '</strong></td>' +
                '<td>' + r.periode_label + '</td>' +
                '<td><span class="ba-badge ' + statusBadgeClass(r.status) + '">' + escapeHtml(r.status_label) + '</span></td>' +
                '<td>' + (r.is_recap ? '<span style="color:#4ade80; font-weight:700;"><i class="fas fa-check-double mr-1"></i>' + escapeHtml(r.signer_label) + '</span>' : '<i class="far fa-user mr-1"></i>' + escapeHtml(r.signer_label)) + '</td>' +
                '<td><span class="ba-badge tone-' + escapeHtml(r.condition_tone) + '">' + escapeHtml(r.condition_label) + '</span></td>' +
            '</tr>';
        }).join('');

        var activityHtml = project.timeline.slice(0, 5).map(function (ev) {
            return '<div class="mb-3 pb-2" style="border-bottom: 1px solid rgba(255,255,255,.08);">' +
                '<div class="d-flex align-items-center justify-content-between small" style="color:#94a3b8;">' +
                    '<span>' + escapeHtml(ev.date_label) + '</span>' +
                    '<span class="ba-badge tone-info">' + escapeHtml(ev.top_label) + '</span>' +
                '</div>' +
                '<div class="mt-1" style="font-size:.92rem; color:#f8fafc;">' + escapeHtml(ev.title) + '</div>' +
            '</div>';
        }).join('');
        if (!activityHtml) {
            activityHtml = '<div class="text-muted">Belum ada aktivitas tercatat.</div>';
        }

        var bodyHtml =
            '<div class="ba-pres-project-hero">' +
                '<div class="ba-pres-hero-left">' +
                    '<span class="ba-pres-counter-badge">' + escapeHtml(project.display_number) + ' / ' + String(total).padStart(2, '0') + '</span>' +
                    '<div>' +
                        '<h2 class="ba-pres-project-name">' + escapeHtml(project.nama_project) + '</h2>' +
                        '<div class="ba-pres-project-meta">' +
                            '<span><i class="far fa-building mr-1"></i> Customer: <strong>' + escapeHtml(project.customer) + '</strong></span>' +
                            '<span><i class="far fa-user mr-1"></i> PM: <strong>' + escapeHtml(project.pm_name) + '</strong></span>' +
                            '<span><i class="far fa-file-alt mr-1"></i> Total BA: <strong>' + project.total_ba + '</strong></span>' +
                            '<span><i class="far fa-clock mr-1"></i> Belum Paid: <strong>' + project.unpaid_ba_count + '</strong></span>' +
                            '<span><i class="far fa-calendar-alt mr-1"></i> Periode: <strong>' + escapeHtml(project.periode_project) + '</strong></span>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="ba-pres-health-card tone-' + escapeHtml(project.health_tone) + '">' +
                    '<div class="ba-pres-health-title"><i class="fas fa-exclamation-triangle mr-2"></i>' + escapeHtml(project.health_label) + '</div>' +
                    '<p class="ba-pres-health-reason">' + escapeHtml(project.health_reason) + '</p>' +
                '</div>' +
            '</div>' +

            '<div class="ba-pres-top-grid">' +
                '<div class="ba-pres-card">' +
                    '<h4>Progress BA</h4>' +
                    '<div class="ba-donut-wrap">' +
                        '<div class="ba-donut-canvas-box">' +
                            '<canvas id="ba-pres-donut" width="120" height="120"></canvas>' +
                            '<div class="ba-donut-center"><strong>' + t + '</strong><span>Total BA</span></div>' +
                        '</div>' +
                        '<div class="ba-donut-legend">' +
                            statusLegendHtml(project) +
                        '</div>' +
                    '</div>' +
                '</div>' +

                '<div class="ba-pres-card">' +
                    '<h4>Status Project</h4>' +
                    '<div class="mb-2"><span class="ba-badge tone-' + escapeHtml(project.health_tone) + '" style="font-size:.88rem; padding:5px 12px;">' + escapeHtml(project.health_label) + '</span></div>' +
                    '<div class="small" style="color:#e2e8f0; line-height:1.6;">' +
                        '<div>• <strong>' + project.unpaid_ba_count + '</strong> BA Belum Paid</div>' +
                        '<div>• <strong>' + project.selesai_count + '</strong> BA Selesai (Paid)</div>' +
                        '<div>• <strong>' + project.berjalan_count + '</strong> BA Berjalan (Submitted/Revision overdue)</div>' +
                        '<div>• <strong>' + project.overdue_count + '</strong> BA Overdue / Jatuh Tempo</div>' +
                    '</div>' +
                '</div>' +

                '<div class="ba-pres-card">' +
                    '<h4><i class="fas fa-flag text-danger mr-2"></i>Hambatan Utama (Terbaru)</h4>' +
                    blockerHtml +
                '</div>' +
            '</div>' +

            '<div class="ba-pres-bottom-grid">' +
                '<div class="ba-pres-card">' +
                    '<h4>Daftar BA (TOP)</h4>' +
                    '<div class="ba-table-wrap"><table class="ba-pres-table"><thead><tr><th>TOP</th><th>Periode BA</th><th>Status</th><th>Progress Signer</th><th>Kondisi</th></tr></thead><tbody>' + baRowsHtml + '</tbody></table></div>' +
                '</div>' +
                '<div class="ba-pres-card">' +
                    '<h4>Aktivitas Terakhir</h4>' +
                    activityHtml +
                '</div>' +
            '</div>';

        $('#ba-pres-body').html(bodyHtml);

        if (presentationChart) {
            presentationChart.destroy();
            presentationChart = null;
        }
        presentationChart = renderDonut('ba-pres-donut', project, true);
    }

    function stopAutoPlay() {
        if (autoPlayTimer) {
            clearInterval(autoPlayTimer);
            autoPlayTimer = null;
        }
        $('#pres-autoplay-play').show();
        $('#pres-autoplay-pause, #pres-autoplay-stop').hide();
    }

    function startAutoPlay() {
        stopAutoPlay();
        var intervalMs = parseInt($('#pres-autoplay-interval').val(), 10) || 20000;
        $('#pres-autoplay-play').hide();
        $('#pres-autoplay-pause, #pres-autoplay-stop').show();
        autoPlayTimer = setInterval(function () {
            var idx = getProjectIndex(currentProjectId);
            var nextIdx = (idx + 1) % allProjects.length;
            renderPresentation(allProjects[nextIdx]);
        }, intervalMs);
    }

    function openPresentationMode() {
        isPresentationOpen = true;
        $('body').addClass('ba-presentation-active');
        $('#ba-presentation-overlay').addClass('is-open');
        $('#btn-mode-monitoring').removeClass('is-active');
        $('#btn-mode-presentation').addClass('is-active');
        renderPresentation(findProjectById(currentProjectId));
    }

    function closePresentationMode() {
        isPresentationOpen = false;
        stopAutoPlay();
        $('body').removeClass('ba-presentation-active');
        $('#ba-presentation-overlay').removeClass('is-open');
        $('#btn-mode-presentation').removeClass('is-active');
        $('#btn-mode-monitoring').addClass('is-active');
        renderMonitoringDetail(findProjectById(currentProjectId));
    }

    function toggleFullscreen(targetEl) {
        if (!document.fullscreenElement) {
            (targetEl.requestFullscreen || targetEl.webkitRequestFullscreen || function () {}).call(targetEl);
        } else if (document.exitFullscreen) {
            document.exitFullscreen();
        }
    }

    // Populate Presentation Selector
    var selectorHtml = allProjects.map(function (p) {
        return '<option value="' + p.id + '">' + escapeHtml(p.display_number + ' · ' + p.nama_project) + '</option>';
    }).join('');
    $('#pres-project-selector').html(selectorHtml);

    // Initial render
    var startProject = initialProjectId ? findProjectById(initialProjectId) : (pagedProjects[0] || allProjects[0]);
    renderMonitoringDetail(startProject);

    // Event bindings (single delegated registration, zero duplicates)
    $('#ba-project-jump').on('change', function () {
        renderMonitoringDetail(findProjectById($(this).val()));
    });

    $(document).on('click', '#ba-detail-prev', function () {
        var idx = getProjectIndex(currentProjectId);
        if (idx > 0) renderMonitoringDetail(allProjects[idx - 1]);
    });

    $(document).on('click', '#ba-detail-next', function () {
        var idx = getProjectIndex(currentProjectId);
        if (idx < allProjects.length - 1) renderMonitoringDetail(allProjects[idx + 1]);
    });

    $(document).on('click', '.ba-detail-tab-btn', function () {
        currentTab = $(this).data('ba-tab');
        $('.ba-detail-tab-btn').removeClass('is-active');
        $(this).addClass('is-active');
        $('.ba-tab-pane').removeClass('is-active');
        $('.ba-tab-pane[data-ba-pane="' + currentTab + '"]').addClass('is-active');
    });

    $(document).on('click', '.js-jump-tab', function () {
        var target = $(this).data('target-tab');
        $('.ba-detail-tab-btn[data-ba-tab="' + target + '"]').trigger('click');
    });

    // Existing AJAX Status Update (preserving business logic & selected project)
    $(document).on('change', '.ba-status-select', function () {
        var element = $(this);
        element.prop('disabled', true);
        $.ajax({
            url: '/project/monitoring-ba/' + element.data('id') + '/update',
            method: 'POST',
            data: { _token: csrfToken, status: element.val(), field: element.data('field') },
            success: function (response) {
                if (!response.success) return;
                showToast();
                var url = new URL(window.location.href);
                url.searchParams.set('project_id', currentProjectId);
                window.location.href = url.toString();
            },
            error: function (xhr) {
                alert('Error updating status BA');
                console.error(xhr);
                element.prop('disabled', false);
            }
        });
    });

    // Existing AJAX Signer Update (preserving business logic)
    $(document).on('change', '.ba-signer-checkbox', function () {
        var checkbox = $(this);
        var row = checkbox.closest('tr');
        var selected = [];
        row.find('.ba-signer-checkbox:checked').each(function () {
            selected.push($(this).data('signer-index'));
        });

        $.ajax({
            url: '/project/monitoring-ba/' + checkbox.data('ba-id') + '/signers',
            method: 'POST',
            data: { _token: csrfToken, signers: selected },
            success: function (response) {
                if (!response.success) return;
                showToast();
                var url = new URL(window.location.href);
                url.searchParams.set('project_id', currentProjectId);
                window.location.href = url.toString();
            },
            error: function (xhr) {
                alert('Error updating signer');
                console.error(xhr);
            }
        });
    });

    // Mode Switching & Presentation Controls
    $('#btn-mode-presentation').on('click', openPresentationMode);
    $('#btn-mode-monitoring, #pres-exit-btn').on('click', closePresentationMode);
    $('#btn-dashboard-fullscreen').on('click', function () { toggleFullscreen(document.documentElement); });
    $('#pres-fullscreen-btn').on('click', function () { toggleFullscreen(document.getElementById('ba-presentation-overlay')); });

    $('#pres-prev-btn').on('click', function () {
        var idx = getProjectIndex(currentProjectId);
        if (idx > 0) renderPresentation(allProjects[idx - 1]);
    });

    $('#pres-next-btn').on('click', function () {
        var idx = getProjectIndex(currentProjectId);
        if (idx < allProjects.length - 1) renderPresentation(allProjects[idx + 1]);
    });

    $('#pres-project-selector').on('change', function () {
        renderPresentation(findProjectById($(this).val()));
    });

    $(document).on('click', '.ba-pres-dot', function () {
        var idx = parseInt($(this).data('pres-index'), 10);
        if (allProjects[idx]) renderPresentation(allProjects[idx]);
    });

    $('#pres-autoplay-play').on('click', startAutoPlay);
    $('#pres-autoplay-pause, #pres-autoplay-stop').on('click', stopAutoPlay);
    $('#pres-autoplay-interval').on('change', function () {
        if (autoPlayTimer) startAutoPlay();
    });

    $(document).on('keydown', function (e) {
        if (!isPresentationOpen) return;
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            $('#pres-prev-btn').trigger('click');
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            $('#pres-next-btn').trigger('click');
        } else if (e.key === 'Escape') {
            closePresentationMode();
        }
    });
})();
</script>
@endpush
