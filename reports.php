<?php
// reports.php - OWWA PACD & Migrant's Brew Audit Logs & Performance Reports (English Flat UI)
date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PACD & Migrant's Brew • Audit & Reports</title>
    <script src="assets/js/tailwind.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

    <!-- Top Tricolor Flag Stripe -->
    <div class="tricolor-stripe"></div>

    <!-- Official Flat Header -->
    <header class="bg-white border-b border-slate-200 px-6 py-3.5 flex items-center justify-between shadow-sm">
        <div class="flex items-center space-x-4">
            <a href="index.php" class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-200 font-bold transition">
                ←
            </a>
            <div class="flex items-center space-x-3">
                <img src="assets/images/owwa-logo.png" alt="OWWA Logo" class="h-11 w-auto object-contain">
                <div class="border-l-2 border-slate-200 pl-3">
                    <h1 class="text-base font-black text-slate-900 flex items-center gap-2">
                        OWWA PACD Audit & Daily Logs <span class="text-[10px] font-black px-2 py-0.5 rounded bg-blue-700 text-white">PACD</span>
                        <span class="text-[10px] font-black px-2 py-0.5 rounded flat-brew-badge">☕ Migrant's Brew</span>
                    </h1>
                    <p class="text-xs text-slate-500 font-semibold">Client Attendance & Service Duration Auditing</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="psd_reports.php" class="py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition flex items-center gap-2 shadow-sm">
                <span>🏛️</span>
                <span>PSD Head Matrix Reports</span>
            </a>
            <button onclick="exportCsv()" class="py-2.5 px-4 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-black transition flex items-center gap-2 shadow-sm cursor-pointer">
                <span>📥</span>
                <span>Export CSV / Excel</span>
            </button>
            <button onclick="window.print()" class="py-2.5 px-4 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold transition flex items-center gap-2 cursor-pointer shadow-sm">
                <span>🖨️</span>
                <span>Print Report</span>
            </button>
        </div>
    </header>

    <!-- Main Content (Flat Light UI) -->
    <main class="max-w-7xl mx-auto px-6 py-8 w-full flex-1">
        
        <!-- Summary Stat Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3.5 mb-8">
            
            <div class="flat-card rounded-2xl p-5 border-2 border-slate-200">
                <span class="text-xs uppercase font-black text-slate-400 tracking-wider">Total Queued</span>
                <div id="statTotalQueued" class="text-3xl font-black text-slate-900 mt-1">0</div>
                <span class="text-[11px] text-slate-500 font-medium">Tickets issued</span>
            </div>

            <div class="flat-card rounded-2xl p-5 border-2 border-slate-200">
                <span class="text-xs uppercase font-black text-slate-400 tracking-wider">Total Served</span>
                <div id="statTotalCompleted" class="text-3xl font-black text-emerald-600 mt-1">0</div>
                <span class="text-[11px] text-emerald-700 font-bold">Completed clients</span>
            </div>

            <div class="flat-card rounded-2xl p-5 border-2 border-blue-600 bg-blue-50/50">
                <span class="text-xs uppercase font-black text-blue-700 tracking-wider">🔵 Counter 1</span>
                <div id="statCounter1" class="text-3xl font-black text-blue-900 mt-1">0</div>
                <span class="text-[11px] text-blue-700 font-semibold">Blue Station</span>
            </div>

            <div class="flat-card rounded-2xl p-5 border-2 border-red-600 bg-red-50/50">
                <span class="text-xs uppercase font-black text-red-700 tracking-wider">🔴 Counter 2</span>
                <div id="statCounter2" class="text-3xl font-black text-red-900 mt-1">0</div>
                <span class="text-[11px] text-red-700 font-semibold">Red Station</span>
            </div>

            <div class="flat-card rounded-2xl p-5 border-2 border-emerald-600 bg-emerald-50/50">
                <span class="text-xs uppercase font-black text-emerald-700 tracking-wider">💵 Cash Counter</span>
                <div id="statCounter3" class="text-3xl font-black text-emerald-900 mt-1">0</div>
                <span class="text-[11px] text-emerald-700 font-semibold">Cashier Station</span>
            </div>

            <div class="flat-card rounded-2xl p-5 border-2 border-slate-200">
                <span class="text-xs uppercase font-black text-slate-400 tracking-wider">Avg Wait Time</span>
                <div id="statAvgWait" class="text-3xl font-black text-blue-700 mt-1">0m</div>
                <span class="text-[11px] text-slate-500 font-medium">Before called</span>
            </div>

            <div class="flat-card rounded-2xl p-5 border-2 border-slate-200">
                <span class="text-xs uppercase font-black text-slate-400 tracking-wider">No-Show / Cancel</span>
                <div id="statCancelled" class="text-3xl font-black text-red-600 mt-1">0</div>
                <span class="text-[11px] text-slate-500 font-medium">Unattended</span>
            </div>

        </div>

        <!-- Filter Bar -->
        <div class="flat-card rounded-2xl p-6 border-2 border-slate-200 mb-8">
            <div class="flex flex-wrap items-end gap-4">
                
                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Date From</label>
                    <input type="date" id="dateFrom" value="<?= $today ?>" class="bg-white border-2 border-slate-300 text-slate-900 font-bold rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-blue-700">
                </div>

                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Date To</label>
                    <input type="date" id="dateTo" value="<?= $today ?>" class="bg-white border-2 border-slate-300 text-slate-900 font-bold rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-blue-700">
                </div>

                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Counter</label>
                    <select id="filterCounter" class="bg-white border-2 border-slate-300 text-slate-900 font-bold rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-blue-700">
                        <option value="">All Counters</option>
                        <option value="1">Counter 1 (Blue)</option>
                        <option value="2">Counter 2 (Red)</option>
                        <option value="3">Cash Counter (Cashier)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Status</label>
                    <select id="filterStatus" class="bg-white border-2 border-slate-300 text-slate-900 font-bold rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-blue-700">
                        <option value="">All Statuses</option>
                        <option value="completed">Completed</option>
                        <option value="serving">Serving</option>
                        <option value="waiting">Waiting</option>
                        <option value="cancelled">Cancelled (No-Show)</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button onclick="loadReports()" class="py-2.5 px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-sm font-black transition cursor-pointer shadow-sm">
                        Apply Filters
                    </button>
                    <button onclick="resetFilters()" class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-sm font-bold transition cursor-pointer">
                        Reset
                    </button>
                </div>

            </div>
        </div>

        <!-- Audit Table -->
        <div class="flat-card rounded-2xl border-2 border-slate-200 overflow-hidden shadow-sm">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                    <span>PACD Client Audit Logs</span>
                    <span id="logCountBadge" class="text-xs px-2.5 py-0.5 rounded-full bg-blue-700 text-white font-bold">0 records</span>
                </h3>
                <span class="text-xs text-slate-500 font-medium">Exact timestamps and service durations recorded automatically.</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-700">
                    <thead class="bg-slate-100 text-xs uppercase tracking-wider text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="py-3.5 px-4 font-black">Ticket #</th>
                            <th class="py-3.5 px-4 font-black">Client Name</th>
                            <th class="py-3.5 px-4 font-black">Counter</th>
                            <th class="py-3.5 px-4 font-black">Status</th>
                            <th class="py-3.5 px-4 font-black">Time Issued</th>
                            <th class="py-3.5 px-4 font-black">Time Called</th>
                            <th class="py-3.5 px-4 font-black">Time Completed</th>
                            <th class="py-3.5 px-4 font-black">Wait Time</th>
                            <th class="py-3.5 px-4 font-black">Service Duration</th>
                        </tr>
                    </thead>
                    <tbody id="logsTableBody" class="divide-y divide-slate-200">
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 text-xs font-medium">Loading audit records...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration (OWWA) • PACD & Migrant's Brew Client Audit System
    </footer>

    <script>
        async function loadReports() {
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;
            const counterId = document.getElementById('filterCounter').value;
            const status = document.getElementById('filterStatus').value;

            try {
                const url = `api/queue.php?action=get_audit_reports&date_from=${dateFrom}&date_to=${dateTo}&counter_id=${counterId}&status=${status}`;
                const res = await fetch(url);
                const data = await res.json();

                if (data.success) {
                    renderStats(data.stats);
                    renderLogs(data.logs);
                }
            } catch (err) {
                console.error(err);
            }
        }

        function renderStats(s) {
            document.getElementById('statTotalQueued').textContent = s.total_queued;
            document.getElementById('statTotalCompleted').textContent = s.total_completed;
            document.getElementById('statCounter1').textContent = s.counter1_completed;
            document.getElementById('statCounter2').textContent = s.counter2_completed;
            document.getElementById('statCounter3').textContent = s.counter3_completed;
            document.getElementById('statAvgWait').textContent = s.avg_wait_mins + 'm';
            document.getElementById('statCancelled').textContent = s.total_cancelled;
        }

        function renderLogs(logs) {
            document.getElementById('logCountBadge').textContent = `${logs.length} records`;
            const tbody = document.getElementById('logsTableBody');

            if (!logs || logs.length === 0) {
                tbody.innerHTML = `<tr><td colspan="9" class="py-8 text-center text-slate-400 text-xs font-medium">No records found for the selected date/filter.</td></tr>`;
                return;
            }

            tbody.innerHTML = logs.map(row => {
                let statusBadge = '';
                if (row.status === 'completed') {
                    statusBadge = '<span class="px-2.5 py-0.5 rounded text-xs font-black bg-emerald-100 text-emerald-800 border border-emerald-300">Completed</span>';
                } else if (row.status === 'serving') {
                    statusBadge = '<span class="px-2.5 py-0.5 rounded text-xs font-black bg-blue-100 text-blue-800 border border-blue-300">Serving</span>';
                } else if (row.status === 'waiting') {
                    statusBadge = '<span class="px-2.5 py-0.5 rounded text-xs font-black bg-amber-100 text-amber-800 border border-amber-300">Waiting</span>';
                } else {
                    statusBadge = '<span class="px-2.5 py-0.5 rounded text-xs font-black bg-red-100 text-red-800 border border-red-300">Cancelled</span>';
                }

                let counterColor = 'text-slate-700';
                if (row.counter_id === 'Counter 1') counterColor = 'text-blue-700';
                else if (row.counter_id === 'Counter 2') counterColor = 'text-red-600';
                else if (row.counter_id === 'Cash Counter') counterColor = 'text-emerald-700';

                const laneBadge = (row.service_type === 'CASH')
                    ? '<span class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300 font-black">CASH</span>'
                    : '<span class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 border border-blue-300 font-black">PA</span>';
                const prioBadge = (Number(row.is_priority) === 1)
                    ? `<span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-400 font-black">★ ${escapeHtml(row.priority_type || 'PRIORITY')}</span>`
                    : '';

                return `
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-3.5 px-4 font-mono font-black text-slate-900">#${String(row.ticket_num).padStart(2, '0')}</td>
                        <td class="py-3.5 px-4 font-black text-slate-900 uppercase">${escapeHtml(row.first_name)}${laneBadge}${prioBadge}</td>
                        <td class="py-3.5 px-4 font-black ${counterColor}">${row.counter_id}</td>
                        <td class="py-3.5 px-4">${statusBadge}</td>
                        <td class="py-3.5 px-4 text-xs font-medium text-slate-500">${row.created_time}</td>
                        <td class="py-3.5 px-4 text-xs font-medium text-slate-500">${row.called_time}</td>
                        <td class="py-3.5 px-4 text-xs font-medium text-slate-500">${row.completed_time}</td>
                        <td class="py-3.5 px-4 text-xs font-mono font-bold text-blue-700">${row.wait_duration}</td>
                        <td class="py-3.5 px-4 text-xs font-mono font-bold text-emerald-700">${row.serve_duration}</td>
                    </tr>
                `;
            }).join('');
        }

        function exportCsv() {
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;
            const counterId = document.getElementById('filterCounter').value;
            const status = document.getElementById('filterStatus').value;
            window.location.href = `api/queue.php?action=export_csv&date_from=${dateFrom}&date_to=${dateTo}&counter_id=${counterId}&status=${status}`;
        }

        function resetFilters() {
            const today = '<?= $today ?>';
            document.getElementById('dateFrom').value = today;
            document.getElementById('dateTo').value = today;
            document.getElementById('filterCounter').value = '';
            document.getElementById('filterStatus').value = '';
            loadReports();
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        loadReports();
    </script>
</body>
</html>
