<div class="card border-0">
    <div class="card-body p-0">
        <div class="project-gantt-shell" id="project-gantt-shell">
            {{-- Toolbar --}}
            <div class="project-gantt-toolbar">
                <div class="project-gantt-toolbar-left">
                    <div class="project-gantt-scale-group">
                        <span class="project-gantt-scale-label">Skala Waktu:</span>
                        <div class="project-gantt-scale-pills" role="group" aria-label="Skala Waktu">
                            <button type="button" class="project-gantt-scale-btn is-active" data-gantt-scale="daily">Daily</button>
                            <button type="button" class="project-gantt-scale-btn" data-gantt-scale="weekly">Weekly</button>
                            <button type="button" class="project-gantt-scale-btn" data-gantt-scale="monthly">Monthly</button>
                        </div>
                    </div>

                    <span class="project-gantt-divider" aria-hidden="true"></span>

                    <select id="gantt-source-filter" class="project-gantt-filter-select" aria-label="Filter Sumber Data">
                        <option value="all">Semua Sumber</option>
                        <option value="top_impl">TOP Implementasi</option>
                        <option value="top_maint">TOP Maintenance</option>
                        <option value="laporan">Laporan</option>
                    </select>

                    <label class="project-gantt-highlight-toggle">
                        <input type="checkbox" id="gantt-highlight-overdue" checked>
                        <span>Highlight Overdue / Revision</span>
                    </label>

                    <button type="button" id="gantt-scroll-today" class="project-gantt-today-btn" title="Gulir ke tanggal hari ini">
                        <i class="fas fa-crosshairs"></i> Hari Ini
                    </button>
                </div>

                <div class="project-gantt-toolbar-right">
                    <div class="project-gantt-legend">
                        <span class="project-gantt-legend-item">
                            <span class="project-gantt-legend-dot project-gantt-legend-dot--standard"></span>
                            Aktif / Progress
                        </span>
                        <span class="project-gantt-legend-item">
                            <span class="project-gantt-legend-dot project-gantt-legend-dot--done"></span>
                            Paid / Signoff
                        </span>
                        <span class="project-gantt-legend-item">
                            <span class="project-gantt-legend-dot project-gantt-legend-dot--critical"></span>
                            Overdue / Revision
                        </span>
                        <span class="project-gantt-legend-item">
                            <span class="project-gantt-legend-diamond"></span>
                            Milestone (0d)
                        </span>
                        <span class="project-gantt-legend-item">
                            <span class="project-gantt-legend-dot project-gantt-legend-dot--summary"></span>
                            Summary Group
                        </span>
                    </div>
                </div>
            </div>

            {{-- Split Pane Gantt Board --}}
            <div class="project-gantt-board" id="gantt-board">
                <div class="project-gantt-wbs">
                    <div class="project-gantt-wbs-header">Daftar Pekerjaan / WBS</div>
                    <div class="project-gantt-wbs-body" id="gantt-wbs-body"></div>
                </div>

                <div class="project-gantt-timeline" id="gantt-timeline-scroll">
                    <div class="project-gantt-timeline-inner" id="gantt-timeline-inner">
                        <div class="project-gantt-dates-header" id="gantt-dates-header"></div>
                        <div class="project-gantt-rows" id="gantt-rows"></div>
                    </div>
                </div>
            </div>

            <div class="project-gantt-empty d-none" id="gantt-empty-state">
                <i class="far fa-calendar-times"></i>
                <p class="mb-1 font-weight-bold text-light">Belum ada data jadwal yang memiliki tanggal</p>
                <small>Isi tanggal pada tab TOP Implementasi, TOP Maintenance, atau Laporan untuk menampilkan Gantt Chart.</small>
            </div>
        </div>
    </div>
</div>

<div class="project-gantt-tooltip" id="gantt-tooltip" role="tooltip"></div>

@push('scripts')
<script>
(function($) {
    $(document).ready(function() {
        var MS_PER_DAY = 86400000;
        var SCALE_DAY_WIDTH = {
            daily: 36,
            weekly: 12,
            monthly: 4.2
        };
        var MONTH_NAMES = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        var state = {
            scale: 'daily',
            sourceFilter: 'all',
            highlightOverdue: true,
            collapsed: {}
        };

        var $board = $('#gantt-board');
        var $empty = $('#gantt-empty-state');
        var $wbsBody = $('#gantt-wbs-body');
        var $timelineScroll = $('#gantt-timeline-scroll');
        var $timelineInner = $('#gantt-timeline-inner');
        var $datesHeader = $('#gantt-dates-header');
        var $rowsContainer = $('#gantt-rows');
        var $tooltip = $('#gantt-tooltip');

        function parseIsoDate(str) {
            if (!str || typeof str !== 'string') return null;
            var m = str.trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (!m) return null;
            return new Date(parseInt(m[1], 10), parseInt(m[2], 10) - 1, parseInt(m[3], 10));
        }

        function formatDateId(date) {
            if (!date) return '-';
            var d = String(date.getDate()).padStart(2, '0');
            var m = MONTH_NAMES[date.getMonth()];
            var y = date.getFullYear();
            return d + ' ' + m + ' ' + y;
        }

        function diffDays(a, b) {
            var utcA = Date.UTC(a.getFullYear(), a.getMonth(), a.getDate());
            var utcB = Date.UTC(b.getFullYear(), b.getMonth(), b.getDate());
            return Math.round((utcB - utcA) / MS_PER_DAY);
        }

        function addDays(date, days) {
            return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
        }

        function escapeHtml(str) {
            return $('<div>').text(str == null ? '' : String(str)).html();
        }

        function getToday() {
            var now = new Date();
            return new Date(now.getFullYear(), now.getMonth(), now.getDate());
        }

        function formatStatusLabel(status) {
            var map = {
                planned: 'Planned',
                wait_reporting: 'Wait Reporting',
                submitted: 'Submitted',
                revision: 'Revision',
                paid: 'Paid',
                open: 'Open',
                progress: 'Progress',
                signoff: 'Signoff'
            };
            return map[status] || (status ? status.toUpperCase() : '-');
        }

        function isDoneStatus(status) {
            return status === 'paid' || status === 'signoff';
        }

        function isOverdueItem(endDate, status) {
            if (status === 'revision') return true;
            if (!endDate) return false;
            if (isDoneStatus(status) || status === 'submitted') return false;
            return diffDays(endDate, getToday()) > 0;
        }

        function readInputValue($container, selector) {
            var $el = $container.find(selector);
            if (!$el.length) return '';
            var $enabled = $el.filter(':not(:disabled)').first();
            return ($enabled.length ? $enabled.val() : $el.first().val()) || '';
        }

        function collectGanttGroups() {
            var groups = [];

            // 1. TOP Implementasi
            var implItems = [];
            $('#top-implementasi input[name^="top_impl["][name$="[tanggal]"]').each(function() {
                var name = $(this).attr('name');
                var match = name.match(/^top_impl\[(\d+)\]\[tanggal\]$/);
                if (!match) return;
                var idx = match[1];
                var $tr = $(this).closest('tr');
                var dateVal = $(this).val();
                var d = parseIsoDate(dateVal);
                if (!d) return;
                var status = $tr.find('select[name="top_impl[' + idx + '][status]"]').val() || 'planned';
                var ba = $tr.find('input[name="top_impl[' + idx + '][berita_acara]"]').val() || '';
                implItems.push({
                    id: 'impl-' + idx,
                    num: '1.' + (implItems.length + 1),
                    title: 'TOP Implementasi ' + idx + (ba ? ' — ' + ba : ''),
                    shortTitle: 'TOP ' + idx,
                    source: 'TOP Implementasi',
                    start: d,
                    end: d,
                    isMilestone: true,
                    status: status,
                    extra: ba ? ('Berita Acara: ' + ba) : ''
                });
            });

            if (implItems.length) {
                groups.push({
                    id: 'top_impl',
                    num: '1',
                    title: 'TOP Implementasi',
                    items: implItems
                });
            }

            // 2. TOP Maintenance
            var maintItems = [];
            $('#top-maintenance tr.top-maintenance-row').each(function() {
                var $tr = $(this);
                var idx = $tr.data('row');
                var startVal = readInputValue($tr, 'input[name="top_maintenance[' + idx + '][start]"]');
                var endVal = readInputValue($tr, 'input[name="top_maintenance[' + idx + '][end]"]');
                var start = parseIsoDate(startVal);
                var end = parseIsoDate(endVal);
                if (!start && !end) return;
                if (start && !end) end = start;
                if (!start && end) start = end;
                if (diffDays(start, end) < 0) {
                    var tmp = start; start = end; end = tmp;
                }
                var status = readInputValue($tr, '[name="top_maintenance[' + idx + '][status]"]') || 'planned';
                maintItems.push({
                    id: 'maint-' + idx,
                    num: '2.' + (maintItems.length + 1),
                    title: 'TOP Maintenance ' + idx,
                    shortTitle: 'TOP ' + idx,
                    source: 'TOP Maintenance',
                    start: start,
                    end: end,
                    isMilestone: diffDays(start, end) === 0,
                    status: status,
                    extra: ''
                });
            });

            if (maintItems.length) {
                groups.push({
                    id: 'top_maint',
                    num: '2',
                    title: 'TOP Maintenance',
                    items: maintItems
                });
            }

            // 3. Laporan
            var reportItems = [];
            $('#project-report-rows tr[data-report-row]').each(function() {
                var $tr = $(this);
                var idx = $tr.data('report-row');
                var start = parseIsoDate($tr.find('[name="project_reports[' + idx + '][start]"]').val());
                var end = parseIsoDate($tr.find('[name="project_reports[' + idx + '][end]"]').val());
                var subDate = parseIsoDate($tr.find('[name="project_reports[' + idx + '][submission_date]"]').val());
                if (!start && !end && subDate) {
                    start = subDate;
                    end = subDate;
                }
                if (!start && !end) return;
                if (start && !end) end = start;
                if (!start && end) start = end;
                if (diffDays(start, end) < 0) {
                    var tmp = start; start = end; end = tmp;
                }
                var status = $tr.find('[name="project_reports[' + idx + '][status]"]').val() || 'open';
                var ket = ($tr.find('[name="project_reports[' + idx + '][keterangan]"]').val() || '').trim();
                var extraParts = [];
                if (subDate) extraParts.push('Submit: ' + formatDateId(subDate));
                if (ket) extraParts.push(ket);
                reportItems.push({
                    id: 'report-' + idx,
                    num: '3.' + (reportItems.length + 1),
                    title: 'Laporan ' + idx + (ket ? ' — ' + ket : ''),
                    shortTitle: 'Laporan ' + idx,
                    source: 'Laporan',
                    start: start,
                    end: end,
                    isMilestone: diffDays(start, end) === 0,
                    status: status,
                    extra: extraParts.join(' • ')
                });
            });

            if (reportItems.length) {
                groups.push({
                    id: 'laporan',
                    num: '3',
                    title: 'Laporan',
                    items: reportItems
                });
            }

            if (state.sourceFilter !== 'all') {
                groups = groups.filter(function(g) { return g.id === state.sourceFilter; });
            }

            // Compute summary stats per group
            groups.forEach(function(g, gi) {
                g.displayNum = String(gi + 1);
                var minDate = null;
                var maxDate = null;
                var doneCount = 0;
                g.items.forEach(function(item, ii) {
                    item.num = g.displayNum + '.' + (ii + 1);
                    if (!minDate || diffDays(minDate, item.start) < 0) minDate = item.start;
                    if (!maxDate || diffDays(maxDate, item.end) > 0) maxDate = item.end;
                    if (isDoneStatus(item.status)) doneCount++;
                });
                g.start = minDate;
                g.end = maxDate;
                g.progressPct = g.items.length ? Math.round((doneCount / g.items.length) * 100) : 0;
            });

            return groups;
        }

        function buildDateColumns(rangeStart, totalDays, dayWidth) {
            var html = '';
            var today = getToday();

            if (state.scale === 'daily') {
                for (var i = 0; i < totalDays; i++) {
                    var d = addDays(rangeStart, i);
                    var dow = d.getDay();
                    var isWeekend = (dow === 0 || dow === 6);
                    var isToday = diffDays(d, today) === 0;
                    var label = String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
                    html += '<div class="project-gantt-date-cell' +
                        (isWeekend ? ' is-weekend' : '') +
                        (isToday ? ' is-today' : '') +
                        '" style="width:' + dayWidth + 'px;" title="' + escapeHtml(formatDateId(d)) + '">' + label + '</div>';
                }
            } else if (state.scale === 'weekly') {
                var offset = 0;
                while (offset < totalDays) {
                    var chunk = Math.min(7, totalDays - offset);
                    var dStart = addDays(rangeStart, offset);
                    var wLabel = String(dStart.getDate()).padStart(2, '0') + ' ' + MONTH_NAMES[dStart.getMonth()];
                    html += '<div class="project-gantt-date-cell" style="width:' + (chunk * dayWidth) + 'px;" title="Minggu mulai ' + escapeHtml(formatDateId(dStart)) + '">' + wLabel + '</div>';
                    offset += chunk;
                }
            } else {
                var cursor = new Date(rangeStart.getFullYear(), rangeStart.getMonth(), rangeStart.getDate());
                var remaining = totalDays;
                while (remaining > 0) {
                    var endOfMonth = new Date(cursor.getFullYear(), cursor.getMonth() + 1, 0);
                    var daysInSlice = Math.min(remaining, diffDays(cursor, endOfMonth) + 1);
                    var mLabel = MONTH_NAMES[cursor.getMonth()] + ' ' + cursor.getFullYear();
                    html += '<div class="project-gantt-date-cell" style="width:' + (daysInSlice * dayWidth) + 'px;">' + (daysInSlice >= 10 ? mLabel : MONTH_NAMES[cursor.getMonth()]) + '</div>';
                    cursor = addDays(cursor, daysInSlice);
                    remaining -= daysInSlice;
                }
            }

            return html;
        }

        function renderGantt(scrollToTodayOnInit) {
            var groups = collectGanttGroups();
            if (!groups.length) {
                $board.addClass('d-none');
                $empty.removeClass('d-none');
                return;
            }

            $board.removeClass('d-none');
            $empty.addClass('d-none');

            var minDate = null;
            var maxDate = null;
            groups.forEach(function(g) {
                if (!minDate || diffDays(minDate, g.start) < 0) minDate = g.start;
                if (!maxDate || diffDays(maxDate, g.end) > 0) maxDate = g.end;
            });

            var today = getToday();
            var padBefore = state.scale === 'daily' ? 3 : 7;
            var padAfter = state.scale === 'daily' ? 7 : 14;
            var rangeStart = addDays(minDate, -padBefore);
            var rangeEnd = addDays(maxDate, padAfter);
            var totalDays = Math.max(diffDays(rangeStart, rangeEnd) + 1, 14);
            var dayWidth = SCALE_DAY_WIDTH[state.scale] || 36;
            var totalWidth = Math.max(Math.round(totalDays * dayWidth), $timelineScroll.width() || 600);

            $timelineInner.css('width', totalWidth + 'px');
            $datesHeader.html(buildDateColumns(rangeStart, totalDays, dayWidth));

            var wbsHtml = '';
            var rowsHtml = '';

            // Today red line
            var todayOffsetDays = diffDays(rangeStart, today);
            if (todayOffsetDays >= 0 && todayOffsetDays <= totalDays) {
                var todayLeft = Math.round(todayOffsetDays * dayWidth + (dayWidth / 2));
                rowsHtml += '<div class="project-gantt-today-line" id="gantt-today-line" style="left:' + todayLeft + 'px;" title="Hari Ini: ' + escapeHtml(formatDateId(today)) + '"></div>';
            }

            groups.forEach(function(group) {
                var isCollapsed = !!state.collapsed[group.id];
                wbsHtml += '<div class="project-gantt-wbs-row is-group' + (isCollapsed ? ' is-collapsed' : '') + '" data-group-toggle="' + escapeHtml(group.id) + '">' +
                    '<i class="fas fa-chevron-down project-gantt-wbs-chevron"></i>' +
                    '<span class="project-gantt-wbs-num">' + escapeHtml(group.displayNum) + '</span>' +
                    '<span class="project-gantt-wbs-title" title="' + escapeHtml(group.title) + '">' + escapeHtml(group.title) + '</span>' +
                    '<span class="project-gantt-wbs-badge">' + group.items.length + '</span>' +
                    '</div>';

                var gStartDays = diffDays(rangeStart, group.start);
                var gSpanDays = Math.max(diffDays(group.start, group.end) + 1, 1);
                var gLeft = Math.round(gStartDays * dayWidth);
                var gWidth = Math.max(Math.round(gSpanDays * dayWidth), 14);

                rowsHtml += '<div class="project-gantt-grid-row is-group">' +
                    '<div class="project-gantt-summary-bar" style="left:' + gLeft + 'px;width:' + gWidth + 'px;" ' +
                    'data-tt-title="' + escapeHtml(group.title) + '" ' +
                    'data-tt-meta="Periode: ' + escapeHtml(formatDateId(group.start)) + ' – ' + escapeHtml(formatDateId(group.end)) + '<br>Selesai: ' + group.progressPct + '% (' + group.items.length + ' item)">' +
                    '<div class="project-gantt-summary-fill" style="width:' + group.progressPct + '%;"></div>' +
                    '</div>' +
                    '</div>';

                if (!isCollapsed) {
                    group.items.forEach(function(item) {
                        var overdue = state.highlightOverdue && isOverdueItem(item.end, item.status);
                        var done = isDoneStatus(item.status);
                        var durationDays = Math.max(diffDays(item.start, item.end) + 1, 1);
                        var startDays = diffDays(rangeStart, item.start);
                        var leftPx = Math.round(startDays * dayWidth);

                        wbsHtml += '<div class="project-gantt-wbs-row is-child" title="' + escapeHtml(item.title) + '">' +
                            '<span class="project-gantt-wbs-num">' + escapeHtml(item.num) + '</span>' +
                            '<span class="project-gantt-wbs-title">' + escapeHtml(item.title) + '</span>' +
                            '</div>';

                        var ttMeta = 'Sumber: ' + escapeHtml(item.source) +
                            '<br>Tanggal: ' + escapeHtml(item.isMilestone ? formatDateId(item.start) : (formatDateId(item.start) + ' – ' + formatDateId(item.end))) +
                            '<br>Durasi: ' + (item.isMilestone ? '0 hari (Milestone)' : durationDays + ' hari') +
                            '<br>Status: <strong>' + escapeHtml(formatStatusLabel(item.status)) + '</strong>' +
                            (overdue ? ' <span style="color:#f87171;">(Overdue / Revision)</span>' : '') +
                            (item.extra ? '<br>' + escapeHtml(item.extra) : '');

                        rowsHtml += '<div class="project-gantt-grid-row">';
                        if (item.isMilestone) {
                            var diamondLeft = Math.round(leftPx + (dayWidth / 2));
                            var mClass = 'project-gantt-milestone' + (overdue ? ' is-critical' : (done ? ' is-done' : ''));
                            rowsHtml += '<div class="' + mClass + '" style="left:' + diamondLeft + 'px;" ' +
                                'data-tt-title="' + escapeHtml(item.title) + '" data-tt-meta="' + escapeHtml(ttMeta) + '"></div>' +
                                '<span class="project-gantt-milestone-label" style="left:' + (diamondLeft + 14) + 'px;">' + escapeHtml(item.shortTitle) + '</span>';
                        } else {
                            var widthPx = Math.max(Math.round(durationDays * dayWidth), 20);
                            var bClass = 'project-gantt-task-bar status-' + escapeHtml(item.status) + (overdue ? ' is-critical' : '');
                            rowsHtml += '<div class="' + bClass + '" style="left:' + leftPx + 'px;width:' + widthPx + 'px;" ' +
                                'data-tt-title="' + escapeHtml(item.title) + '" data-tt-meta="' + escapeHtml(ttMeta) + '">' +
                                escapeHtml(item.shortTitle) +
                                '</div>';
                        }
                        rowsHtml += '</div>';
                    });
                }
            });

            $wbsBody.html(wbsHtml);
            $rowsContainer.html(rowsHtml);

            if (scrollToTodayOnInit) {
                scrollToToday();
            }
        }

        function scrollToToday() {
            var $line = $('#gantt-today-line');
            if (!$line.length) return;
            var left = parseInt($line.css('left'), 10) || 0;
            var viewWidth = $timelineScroll.width() || 600;
            $timelineScroll.scrollLeft(Math.max(0, left - Math.round(viewWidth * 0.35)));
        }

        // Sync vertical scroll between timeline and WBS
        $timelineScroll.on('scroll', function() {
            $wbsBody.scrollTop($(this).scrollTop());
        });

        // Scale toggle
        $(document).on('click', '[data-gantt-scale]', function() {
            $('[data-gantt-scale]').removeClass('is-active');
            $(this).addClass('is-active');
            state.scale = $(this).data('gantt-scale');
            renderGantt(false);
        });

        // Source filter
        $('#gantt-source-filter').on('change', function() {
            state.sourceFilter = $(this).val();
            renderGantt(false);
        });

        // Highlight overdue toggle
        $('#gantt-highlight-overdue').on('change', function() {
            state.highlightOverdue = $(this).is(':checked');
            renderGantt(false);
        });

        // Jump to today
        $('#gantt-scroll-today').on('click', function() {
            scrollToToday();
        });

        // Collapse / expand groups
        $wbsBody.on('click', '[data-group-toggle]', function() {
            var gid = $(this).data('group-toggle');
            state.collapsed[gid] = !state.collapsed[gid];
            renderGantt(false);
        });

        // Tooltip hover
        $rowsContainer.on('mouseenter', '[data-tt-title]', function(e) {
            var title = $(this).attr('data-tt-title');
            var meta = $(this).attr('data-tt-meta');
            $tooltip.html(
                '<div class="project-gantt-tooltip-title">' + escapeHtml(title) + '</div>' +
                '<div class="project-gantt-tooltip-meta">' + meta + '</div>'
            ).show();
        }).on('mousemove', '[data-tt-title]', function(e) {
            var x = e.clientX + 14;
            var y = e.clientY + 14;
            var tw = $tooltip.outerWidth();
            var th = $tooltip.outerHeight();
            if (x + tw > window.innerWidth - 12) x = e.clientX - tw - 14;
            if (y + th > window.innerHeight - 12) y = e.clientY - th - 14;
            $tooltip.css({ left: x + 'px', top: y + 'px' });
        }).on('mouseleave', '[data-tt-title]', function() {
            $tooltip.hide();
        });

        // Render whenever Timeline tab is shown
        var firstShown = false;
        $('a[data-toggle="tab"][href="#timeline-gantt"]').on('shown.bs.tab', function() {
            renderGantt(!firstShown);
            firstShown = true;
        });
    });
})(jQuery);
</script>
@endpush
