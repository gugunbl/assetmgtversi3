<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 14px 18px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #102A43;
            background: #FFFFFF;
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-after: always;
        }
        .top-brand-bar {
            border-bottom: 2px solid #D71920;
            padding-bottom: 7px;
            margin-bottom: 10px;
        }
        .brand-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-pill {
            display: inline-block;
            background: #D71920;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 10px;
            padding: 3px 9px;
            border-radius: 4px;
            margin-right: 6px;
        }
        .brand-title {
            font-size: 13px;
            font-weight: bold;
            color: #102A43;
        }
        .brand-meta {
            text-align: right;
            font-size: 8.5px;
            color: #627D98;
        }

        /* Global KPI Bar */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px;
        }
        .kpi-cell {
            width: 16.66%;
            background: #F8FAFD;
            border: 1px solid #DCE4F0;
            border-radius: 6px;
            padding: 6px 8px;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 7.5px;
            color: #627D98;
            font-weight: bold;
            text-transform: uppercase;
            display: block;
            margin-bottom: 2px;
        }
        .kpi-val {
            font-size: 13px;
            font-weight: bold;
            color: #102A43;
        }
        .kpi-pct {
            font-size: 8.5px;
            color: #627D98;
        }
        .text-danger { color: #DC3545; }
        .text-success { color: #16A36A; }
        .text-blue { color: #2583D8; }
        .text-warning { color: #B7791F; }

        /* Project Hero */
        .project-hero {
            background: #F4F6FA;
            border: 1px solid #DCE4F0;
            border-left: 4px solid #D71920;
            border-radius: 6px;
            padding: 9px 12px;
            margin-bottom: 10px;
        }
        .hero-table {
            width: 100%;
            border-collapse: collapse;
        }
        .num-badge {
            display: inline-block;
            background: #FFF1F2;
            color: #D71920;
            border: 1px solid #FECACA;
            font-weight: bold;
            font-size: 10px;
            padding: 4px 8px;
            border-radius: 5px;
            margin-right: 8px;
        }
        .proj-title {
            font-size: 12.5px;
            font-weight: bold;
            color: #102A43;
        }
        .proj-meta {
            margin-top: 4px;
            font-size: 8.5px;
            color: #486581;
        }
        .proj-meta strong {
            color: #102A43;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 9px;
            font-size: 7.8px;
            font-weight: bold;
        }
        .badge-success { background: #ECFDF5; color: #0F7A4F; border: 1px solid #A7F3D0; }
        .badge-info { background: #EFF6FF; color: #1A66B3; border: 1px solid #BFDBFE; }
        .badge-warning { background: #FFFBEB; color: #9A6300; border: 1px solid #FDE68A; }
        .badge-danger { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }

        /* 3 Summary Cards */
        .grid-3 {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 10px;
        }
        .card-cell {
            background: #FFFFFF;
            border: 1px solid #DCE4F0;
            border-radius: 6px;
            padding: 8px 10px;
            vertical-align: top;
        }
        .card-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #102A43;
            border-bottom: 1px solid #EEF2F7;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }

        /* Stacked Bar */
        .stacked-bar {
            width: 100%;
            height: 8px;
            background: #E9EEF5;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 6px;
        }
        .bar-seg {
            height: 8px;
            display: inline-block;
            float: left;
        }
        .legend-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.2px;
        }
        .legend-table td {
            padding: 2px 0;
        }
        .dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 2px;
            margin-right: 4px;
        }

        /* Blocker Box */
        .blocker-box {
            background: #FFF5F5;
            border: 1px solid #FECACA;
            border-radius: 5px;
            padding: 7px 9px;
            font-size: 8.5px;
            line-height: 1.4;
        }
        .blocker-empty {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            color: #627D98;
            border-radius: 5px;
            padding: 7px 9px;
            font-size: 8.5px;
        }

        /* Bottom 2-Column */
        .grid-2 {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px;
        }
        .ba-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.2px;
        }
        .ba-table th {
            background: #F4F6FA;
            color: #486581;
            font-size: 7.5px;
            text-transform: uppercase;
            padding: 5px 6px;
            border-bottom: 1px solid #DCE4F0;
            text-align: left;
        }
        .ba-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #F1F5F9;
        }
        .act-item {
            border-left: 2px solid #2583D8;
            padding-left: 7px;
            margin-bottom: 6px;
            font-size: 8.2px;
        }
        .act-item.is-priority {
            border-left-color: #D71920;
        }
        .act-meta {
            font-size: 7.4px;
            color: #627D98;
            margin-bottom: 1px;
        }
    </style>
</head>
<body>
@forelse($projects as $idx => $project)
    @php
        $t = max(1, (int) $project['total_ba']);
        $statusCounts = $project['status_counts'] ?? [];
        $pctPlanned = round((($statusCounts['planned'] ?? 0) / $t) * 100);
        $pctWait = round((($statusCounts['wait_reporting'] ?? 0) / $t) * 100);
        $pctSubmitted = round((($statusCounts['submitted'] ?? 0) / $t) * 100);
        $pctRevision = round((($statusCounts['revision'] ?? 0) / $t) * 100);
        $pctPaid = round((($statusCounts['paid'] ?? 0) / $t) * 100);
        $blocker = $project['latest_blocker'];
        $isLast = ($idx === $projects->count() - 1);
    @endphp

    <div class="{{ $isLast ? '' : 'page-break' }}">
        <div class="top-brand-bar">
            <table class="brand-table">
                <tr>
                    <td>
                        <span class="brand-pill">ISDU</span>
                        <span class="brand-title">{{ $title }}</span>
                    </td>
                    <td class="brand-meta">
                        Update terakhir: <strong>{{ $lastUpdatedLabel }}</strong> &nbsp;|&nbsp;
                        Dicetak: {{ \Carbon\Carbon::now()->format('d M Y, H:i') }}
                    </td>
                </tr>
            </table>
        </div>

        @if($idx === 0)
            <table class="kpi-table">
                <tr>
                    <td class="kpi-cell">
                        <span class="kpi-label">Total Project</span>
                        <span class="kpi-val">{{ $kpi['total_projects'] }}</span>
                    </td>
                    <td class="kpi-cell">
                        <span class="kpi-label">Total BA</span>
                        <span class="kpi-val">{{ $kpi['total_ba'] }}</span>
                    </td>
                    <td class="kpi-cell">
                        <span class="kpi-label">BA Selesai</span>
                        <span class="kpi-val text-success">{{ $kpi['selesai'] }}</span>
                        <span class="kpi-pct">({{ $kpi['selesai_pct'] }}%)</span>
                    </td>
                    <td class="kpi-cell">
                        <span class="kpi-label">BA Berjalan</span>
                        <span class="kpi-val text-blue">{{ $kpi['berjalan'] }}</span>
                        <span class="kpi-pct">({{ $kpi['berjalan_pct'] }}%)</span>
                    </td>
                    <td class="kpi-cell">
                        <span class="kpi-label">Overdue</span>
                        <span class="kpi-val text-danger">{{ $kpi['overdue'] }}</span>
                        <span class="kpi-pct">({{ $kpi['overdue_pct'] }}%)</span>
                    </td>
                </tr>
            </table>
        @endif

        <div class="project-hero">
            <table class="hero-table">
                <tr>
                    <td style="vertical-align: middle;">
                        <span class="num-badge">{{ $project['display_number'] }} / {{ str_pad($totalCount, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="proj-title">{{ $project['nama_project'] }}</span>
                        <div class="proj-meta">
                            Customer: <strong>{{ $project['customer'] }}</strong> &nbsp;&bull;&nbsp;
                            PM Maintenance: <strong>{{ $project['pm_name'] }}</strong> &nbsp;&bull;&nbsp;
                            Total BA: <strong>{{ $project['total_ba'] }}</strong> &nbsp;&bull;&nbsp;
                            Belum Paid: <strong>{{ $project['unpaid_ba_count'] }}</strong> &nbsp;&bull;&nbsp;
                            Periode: <strong>{{ $project['periode_project'] }}</strong>
                        </div>
                    </td>
                    <td style="width: 130px; text-align: right; vertical-align: middle;">
                        <span class="badge badge-{{ $project['health_tone'] }}" style="font-size: 9px; padding: 4px 10px;">
                            {{ strtoupper($project['health_label']) }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        <table class="grid-3">
            <tr>
                <td class="card-cell" style="width: 34%;">
                    <div class="card-title">Progress BA ({{ $project['total_ba'] }} Total BA)</div>
                    <div class="stacked-bar">
                        @if(($statusCounts['planned'] ?? 0) > 0)<span class="bar-seg" style="width:{{ $pctPlanned }}%; background:#94A3B8;"></span>@endif
                        @if(($statusCounts['wait_reporting'] ?? 0) > 0)<span class="bar-seg" style="width:{{ $pctWait }}%; background:#E6A323;"></span>@endif
                        @if(($statusCounts['submitted'] ?? 0) > 0)<span class="bar-seg" style="width:{{ $pctSubmitted }}%; background:#2583D8;"></span>@endif
                        @if(($statusCounts['revision'] ?? 0) > 0)<span class="bar-seg" style="width:{{ $pctRevision }}%; background:#DC3545;"></span>@endif
                        @if(($statusCounts['paid'] ?? 0) > 0)<span class="bar-seg" style="width:{{ $pctPaid }}%; background:#16A36A;"></span>@endif
                    </div>
                    <table class="legend-table">
                        <tr>
                            <td><span class="dot" style="background:#94A3B8;"></span>Planned</td>
                            <td style="text-align:right;"><strong>{{ $statusCounts['planned'] ?? 0 }}</strong> ({{ $pctPlanned }}%)</td>
                        </tr>
                        <tr>
                            <td><span class="dot" style="background:#E6A323;"></span>Wait Reporting</td>
                            <td style="text-align:right;"><strong>{{ $statusCounts['wait_reporting'] ?? 0 }}</strong> ({{ $pctWait }}%)</td>
                        </tr>
                        <tr>
                            <td><span class="dot" style="background:#2583D8;"></span>Submitted</td>
                            <td style="text-align:right;"><strong>{{ $statusCounts['submitted'] ?? 0 }}</strong> ({{ $pctSubmitted }}%)</td>
                        </tr>
                        <tr>
                            <td><span class="dot" style="background:#DC3545;"></span>Revision</td>
                            <td style="text-align:right;"><strong>{{ $statusCounts['revision'] ?? 0 }}</strong> ({{ $pctRevision }}%)</td>
                        </tr>
                        <tr>
                            <td><span class="dot" style="background:#16A36A;"></span>Paid</td>
                            <td style="text-align:right;"><strong>{{ $statusCounts['paid'] ?? 0 }}</strong> ({{ $pctPaid }}%)</td>
                        </tr>
                    </table>
                </td>

                <td class="card-cell" style="width: 32%;">
                    <div class="card-title">Status Project</div>
                    <div style="margin-bottom: 6px;">
                        <span class="badge badge-{{ $project['health_tone'] }}">{{ $project['health_label'] }}</span>
                    </div>
                    <div style="font-size: 8.5px; color: #334E68; line-height: 1.45;">
                        {{ $project['health_reason'] }}
                    </div>
                </td>

                <td class="card-cell" style="width: 34%;">
                    <div class="card-title">Hambatan Terakhir</div>
                    @if($blocker)
                        <div class="blocker-box">
                            <div style="margin-bottom: 3px;">
                                @if(!empty($blocker['top_label']))
                                    <span class="badge badge-danger">{{ $blocker['top_label'] }}</span>
                                @endif
                                <span style="font-size: 7.5px; color: #627D98;">{{ $blocker['user_name'] }} &bull; {{ $blocker['date_label'] }}</span>
                            </div>
                            <div>{{ $blocker['comment'] }}</div>
                        </div>
                    @else
                        <div class="blocker-empty">Belum ada catatan hambatan atau komentar pada project ini.</div>
                    @endif
                </td>
            </tr>
        </table>

        <table class="grid-2">
            <tr>
                <td class="card-cell" style="width: 62%;">
                    <div class="card-title">Daftar BA (TOP)</div>
                    <table class="ba-table">
                        <thead>
                            <tr>
                                <th>TOP</th>
                                <th>Periode BA</th>
                                <th>Status</th>
                                <th>Signer</th>
                                <th>Kondisi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($project['ba_summary_rows'] as $row)
                                @php
                                    $statusBadge = $row['status'] === 'paid' ? 'success' : ($row['status'] === 'revision' ? 'danger' : ($row['status'] === 'submitted' ? 'info' : 'warning'));
                                @endphp
                                <tr>
                                    <td><strong>{{ $row['top_label'] }}</strong></td>
                                    <td>{{ $row['periode_label'] }}</td>
                                    <td><span class="badge badge-{{ $statusBadge }}">{{ $row['status_label'] }}</span></td>
                                    <td>{{ $row['signer_label'] }}</td>
                                    <td><span class="badge badge-{{ $row['condition_tone'] }}">{{ $row['condition_label'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>

                <td class="card-cell" style="width: 38%;">
                    <div class="card-title">Aktivitas / Komentar Terakhir</div>
                    @forelse(array_slice($project['timeline'], 0, 5) as $ev)
                        <div class="act-item {{ $ev['is_priority'] ? 'is-priority' : '' }}">
                            <div class="act-meta">
                                <strong>{{ $ev['top_label'] }}</strong> &bull; {{ $ev['date_label'] }}
                            </div>
                            <div>{{ \Illuminate\Support\Str::limit($ev['title'], 130) }}</div>
                        </div>
                    @empty
                        <div style="font-size: 8.5px; color: #627D98;">Belum ada aktivitas tercatat.</div>
                    @endforelse
                </td>
            </tr>
        </table>
    </div>
@empty
    <div style="text-align: center; padding: 40px; color: #627D98;">
        Tidak ada data project yang sesuai dengan filter.
    </div>
@endforelse
</body>
</html>
