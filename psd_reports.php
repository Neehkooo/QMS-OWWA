<?php
// psd_reports.php - OWWA Region 1 PACD Monitoring & Statistical Reports for PSD Head
date_default_timezone_set('Asia/Manila');

$today = date('Y-m-d');
$currentMonth = date('Y-m');
$currentYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OWWA Region 1 • PSD Head PACD Monitoring & Reports</title>
    <script src="assets/js/tailwind.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css?v=2.2">
    <style>
        @page {
            size: auto;
            margin: 6mm;
        }
        @media print {
            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                display: block !important;
                height: auto !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print, header, footer, .tricolor-stripe, #settingsModal {
                display: none !important;
            }
            main {
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            div {
                overflow: visible !important;
            }
            .print-paper {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                background: transparent !important;
                border-radius: 0 !important;
                page-break-before: avoid !important;
            }
            table {
                border-collapse: collapse !important;
                width: 100% !important;
                font-size: 10px !important;
                page-break-before: avoid !important;
            }
            thead {
                display: table-header-group !important;
            }
            tfoot {
                display: table-footer-group !important;
            }
            tr {
                page-break-inside: avoid !important;
            }
            th, td {
                border: 1px solid #334155 !important;
                padding: 3px 5px !important;
                color: #000000 !important;
            }
            .shadow-sm, .shadow-md, .shadow-xl {
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

    <!-- Tricolor Flag Line at top of page -->
    <div class="tricolor-stripe"></div>

    <!-- Official Flat Header -->
    <header class="bg-white border-b border-slate-200 px-6 py-3.5 flex flex-wrap items-center justify-between gap-4 shadow-sm no-print">
        <div class="flex items-center space-x-4">
            <a href="index.php" class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-200 font-bold transition">
                ←
            </a>
            <div class="flex items-center space-x-3">
                <img src="assets/images/BP-LOGO.png" alt="Bagong Pilipinas" class="h-10 w-auto object-contain">
                <img src="assets/images/owwa-logo.png" alt="OWWA Logo" class="h-10 w-auto object-contain">
                <div class="border-l-2 border-slate-200 pl-3">
                    <h1 class="text-base font-black text-slate-900 flex items-center gap-2">
                        <span>OWWA Region 1 • PSD Head Monitoring</span>
                        <span class="text-[10px] font-black px-2 py-0.5 rounded bg-blue-700 text-white">PACD</span>
                    </h1>
                    <p class="text-xs text-slate-500 font-semibold">Programs and Services Division (PSD) Official Matrix</p>
                </div>
            </div>
        </div>

        <!-- Action Tools Bar -->
        <div class="flex items-center flex-wrap gap-2.5">
            <a 
                href="admin.php" 
                class="py-2.5 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm"
            >
                <span>🔒</span>
                <span>Admin Console</span>
            </a>
            <button 
                onclick="openSettingsModal()" 
                class="py-2.5 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer"
            >
                <span>⚙️</span>
                <span>Google Sheets Setup</span>
            </button>
            <button 
                onclick="syncWithGoogleSheet()" 
                id="syncGsheetBtn"
                class="py-2.5 px-3.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black transition flex items-center gap-1.5 shadow-sm cursor-pointer"
            >
                <span>🔄</span>
                <span>Sync to Google Sheets</span>
            </button>
            <button 
                onclick="copyMatrixToClipboard()" 
                class="py-2.5 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-blue-700 border-2 border-blue-600 text-xs font-black transition flex items-center gap-1.5 cursor-pointer shadow-sm"
            >
                <span>📋</span>
                <span>Copy for Sheet</span>
            </button>
            <button 
                onclick="exportPsdCsv()" 
                class="py-2.5 px-3.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-black transition flex items-center gap-1.5 shadow-sm cursor-pointer"
            >
                <span>📥</span>
                <span>Export CSV/Excel</span>
            </button>
            <button 
                onclick="window.print()" 
                class="py-2.5 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer shadow-sm"
            >
                <span>🖨️</span>
                <span>Print Report</span>
            </button>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="max-w-7xl mx-auto px-6 py-6 w-full flex-1">
        
        <!-- Filter Controls Bar (Flat Card) -->
        <div class="flat-card rounded-2xl p-5 border-2 border-slate-200 mb-6 no-print">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                
                <!-- Period Type Tabs -->
                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-wider mb-2">
                        Reporting Period
                    </label>
                    <div class="flex flex-wrap gap-1.5" id="periodTypeButtons">
                        <button type="button" onclick="setPeriodType('daily')" class="period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border border-slate-300 bg-white text-slate-700" data-period="daily">Daily</button>
                        <button type="button" onclick="setPeriodType('weekly')" class="period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border border-slate-300 bg-white text-slate-700" data-period="weekly">Weekly</button>
                        <button type="button" onclick="setPeriodType('monthly')" class="period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border-2 border-blue-700 bg-blue-700 text-white active" data-period="monthly">Monthly</button>
                        <button type="button" onclick="setPeriodType('quarterly')" class="period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border border-slate-300 bg-white text-slate-700" data-period="quarterly">Quarterly</button>
                        <button type="button" onclick="setPeriodType('semi_annual')" class="period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border border-slate-300 bg-white text-slate-700" data-period="semi_annual">Semi-Annual</button>
                        <button type="button" onclick="setPeriodType('annual')" class="period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border border-slate-300 bg-white text-slate-700" data-period="annual">Annual</button>
                    </div>
                </div>

                <!-- Dynamic Period Inputs -->
                <div class="flex flex-wrap items-end gap-3">
                    
                    <!-- Daily Input Container -->
                    <div id="inputDailyContainer" class="hidden">
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Select Date</label>
                        <input type="date" id="inputDaily" value="<?= $today ?>" class="bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                    </div>

                    <!-- Weekly Input Container -->
                    <div id="inputWeeklyContainer" class="hidden">
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Pick Date within Week</label>
                        <input type="date" id="inputWeekly" value="<?= $today ?>" class="bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                    </div>

                    <!-- Monthly Input Container -->
                    <div id="inputMonthlyContainer">
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Select Month & Year</label>
                        <input type="month" id="inputMonthly" value="<?= $currentMonth ?>" class="bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                    </div>

                    <!-- Quarterly Container -->
                    <div id="inputQuarterlyContainer" class="hidden flex gap-2">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Quarter</label>
                            <select id="inputQuarter" class="bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                                <option value="1">1st Quarter (Jan - Mar)</option>
                                <option value="2">2nd Quarter (Apr - Jun)</option>
                                <option value="3">3rd Quarter (Jul - Sep)</option>
                                <option value="4" selected>4th Quarter (Oct - Dec)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Year</label>
                            <input type="number" id="inputQuarterYear" value="<?= $currentYear ?>" class="w-24 bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                        </div>
                    </div>

                    <!-- Semi-Annual Container -->
                    <div id="inputSemiAnnualContainer" class="hidden flex gap-2">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Semester</label>
                            <select id="inputSemester" class="bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                                <option value="1">1st Semester (Jan - Jun)</option>
                                <option value="2" selected>2nd Semester (Jul - Dec)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Year</label>
                            <input type="number" id="inputSemiYear" value="<?= $currentYear ?>" class="w-24 bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                        </div>
                    </div>

                    <!-- Annual Container -->
                    <div id="inputAnnualContainer" class="hidden">
                        <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Calendar Year</label>
                        <input type="number" id="inputAnnualYear" value="<?= $currentYear ?>" class="w-28 bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700">
                    </div>

                    <button 
                        type="button" 
                        onclick="loadPsdReport()" 
                        class="py-2 px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer shadow-sm"
                    >
                        Apply Filter
                    </button>
                </div>

            </div>
        </div>

        <!-- Executive Metrics Cards (no-print) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 no-print">
            <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">Total Services Availed/Inquired</span>
                <div id="metricTotalServices" class="text-3xl font-black text-blue-700 mt-1">0</div>
                <span class="text-[11px] text-slate-500 font-semibold">Across all programs</span>
            </div>

            <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">Unique Clients Logged</span>
                <div id="metricUniqueClients" class="text-3xl font-black text-emerald-600 mt-1">0</div>
                <span class="text-[11px] text-slate-500 font-semibold">Individual OFWs served</span>
            </div>

            <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">Gender Demographics</span>
                <div class="flex items-center gap-3 mt-1.5">
                    <div class="text-sm font-black text-blue-800">👨 Male: <span id="metricMaleTotal">0</span></div>
                    <div class="text-slate-300">|</div>
                    <div class="text-sm font-black text-pink-700">👩 Female: <span id="metricFemaleTotal">0</span></div>
                </div>
                <span class="text-[11px] text-slate-400 font-medium">Male vs Female Ratio</span>
            </div>

            <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">OFW Classification</span>
                <div class="flex items-center gap-3 mt-1.5">
                    <div class="text-sm font-black text-indigo-700">✈️ Land: <span id="metricLandTotal">0</span></div>
                    <div class="text-slate-300">|</div>
                    <div class="text-sm font-black text-teal-700">⚓ Sea: <span id="metricSeaTotal">0</span></div>
                </div>
                <span class="text-[11px] text-slate-400 font-medium">Land-Based vs Sea-Based</span>
            </div>
        </div>

        <!-- Official Matrix Paper Container -->
        <div class="bg-white rounded-2xl border-2 border-slate-300 shadow-md p-6 sm:p-8 overflow-hidden print-paper print:p-0 print:border-none print:shadow-none print:overflow-visible">
            
            <!-- Official OWWA Header (Matches Screenshot 1) -->
            <div class="text-center mb-6">
                <div class="text-sm md:text-base font-black text-red-600 uppercase tracking-wide">
                    Overseas Workers Welfare Administration
                </div>
                <div class="text-xs md:text-sm font-extrabold text-slate-900 uppercase tracking-wider mt-0.5">
                    REGION 1- PUBLIC ASSISTANCE AND COMPLAINTS DESK
                </div>
                <div class="text-xs font-black text-slate-800 uppercase tracking-widest mt-0.5">
                    NUMBER OF SERVICES INQUIRED / OFFERED / AVAILED
                </div>
                <div class="text-xs md:text-sm font-black text-blue-800 uppercase mt-1 border-b-2 border-slate-900 inline-block px-6 pb-0.5">
                    <span id="matrixPeriodTitle">NOVEMBER, 2026</span>
                </div>
            </div>

            <!-- Table Container -->
            <div class="overflow-x-auto print:overflow-visible">
                <table id="matrixTable" class="w-full text-left text-xs border-collapse border border-slate-400">
                    <thead>
                        <tr class="bg-slate-100 text-slate-900 border-b border-slate-400 text-center font-black">
                            <th rowspan="2" class="border border-slate-400 py-2.5 px-3 text-left w-2/5">PROGRAM</th>
                            <th colspan="2" class="border border-slate-400 py-1.5 px-2 bg-blue-50/60 text-blue-900">MALE</th>
                            <th colspan="2" class="border border-slate-400 py-1.5 px-2 bg-pink-50/60 text-pink-900">FEMALE</th>
                            <th rowspan="2" class="border border-slate-400 py-2.5 px-3 bg-slate-200/70 text-slate-900">TOTAL SERVICES</th>
                        </tr>
                        <tr class="bg-slate-50 text-[11px] text-slate-700 border-b border-slate-400 text-center font-bold">
                            <th class="border border-slate-400 py-1.5 px-2 bg-blue-50/40 text-blue-900 w-24">Land-Based</th>
                            <th class="border border-slate-400 py-1.5 px-2 bg-blue-50/40 text-blue-900 w-24">Sea-Based</th>
                            <th class="border border-slate-400 py-1.5 px-2 bg-pink-50/40 text-pink-900 w-24">Land-Based</th>
                            <th class="border border-slate-400 py-1.5 px-2 bg-pink-50/40 text-pink-900 w-24">Sea-Based</th>
                        </tr>
                    </thead>
                    <tbody id="matrixTableBody" class="divide-y divide-slate-300">
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-400 font-medium">Loading official matrix data...</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <!-- TOTAL SERVICES Row -->
                        <tr class="bg-slate-200 text-slate-900 font-black text-xs border-t-2 border-slate-500 text-center">
                            <td class="border border-slate-400 py-2.5 px-3 text-left font-black tracking-wide">TOTAL SERVICES</td>
                            <td id="gtMaleLand" class="border border-slate-400 py-2 px-2 font-mono">0</td>
                            <td id="gtMaleSea" class="border border-slate-400 py-2 px-2 font-mono">0</td>
                            <td id="gtFemaleLand" class="border border-slate-400 py-2 px-2 font-mono">0</td>
                            <td id="gtFemaleSea" class="border border-slate-400 py-2 px-2 font-mono">0</td>
                            <td id="gtGrandTotal" class="border border-slate-400 py-2 px-3 font-mono font-black text-blue-800 text-sm bg-blue-100/60">0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Signatories (Matches Screenshot 3) -->
            <div class="mt-10 pt-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 text-xs font-bold text-slate-800">
                <div>
                    <span class="text-slate-500 font-normal">Prepared by :</span>
                    <div class="mt-4 pt-1 border-t border-slate-400 min-w-[200px] text-center font-black" id="matrixPreparedBy">
                        Duty Officers
                    </div>
                </div>

                <div>
                    <span class="text-slate-500 font-normal">Noted by :</span>
                    <div class="mt-4 pt-1 border-t border-slate-400 min-w-[220px] text-center font-black">
                        Programs & Services Division (PSD) Head
                    </div>
                </div>
            </div>

        </div>

    </main>

    <!-- Modal: Google Sheets Setup (OHRIS GSync Service Account) -->
    <div id="settingsModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden no-print">
        <div class="bg-white border-2 border-slate-300 rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
            
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">📊</span>
                    <div>
                        <h3 class="text-base font-black">Google Sheets Live Integration</h3>
                        <p class="text-xs text-slate-400">Direct server-to-server sync via OHRIS GSync Reader.</p>
                    </div>
                </div>
                <button onclick="closeSettingsModal()" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
            </div>

            <div class="p-6 overflow-y-auto space-y-4 text-xs">
                
                <!-- OHRIS GSync Service Account Status -->
                <div class="p-4 rounded-xl bg-emerald-50 border-2 border-emerald-300 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="text-[11px] font-black uppercase text-emerald-800 tracking-wider flex items-center gap-1.5">
                            <span>⚡</span>
                            <span>OHRIS GSync Service Account Reader</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-md bg-emerald-600 text-white font-black text-[10px] tracking-wide">
                            ACTIVE & CONNECTED
                        </span>
                    </div>
                    <div class="font-mono text-xs font-bold text-slate-900 bg-white border border-emerald-200 rounded-lg p-2.5 select-all break-all" id="serviceAccountEmailDisplay">
                        ohris-system-gsync@smis-gform-sync.iam.gserviceaccount.com
                    </div>
                    <div class="text-[11px] text-emerald-800 font-semibold flex items-center gap-1.5">
                        <span>✓</span>
                        <span>Shared as <b>Editor</b> on Google Sheet. Direct REST API authenticated (No webhook needed).</span>
                    </div>
                </div>

                <div>
                    <label class="block font-black text-slate-700 uppercase tracking-wider mb-1">
                        Target Google Spreadsheet ID
                    </label>
                    <input 
                        type="text" 
                        id="settingSheetId" 
                        placeholder="1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow"
                        class="w-full text-xs font-mono bg-white border-2 border-slate-300 rounded-xl px-3 py-2.5 focus:border-blue-700 focus:outline-none"
                    >
                    <p class="text-[11px] text-slate-500 mt-1">Found in your Google Sheet URL: <code class="bg-slate-100 px-1 py-0.5 rounded font-mono">/spreadsheets/d/<b>[SPREADSHEET_ID]</b>/edit</code></p>
                </div>

                <!-- Google Sheet Quick Link -->
                <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-slate-900 text-xs">PACD MONITORING Sheet</div>
                        <div class="text-[11px] text-blue-700 font-medium">Tabs: <b>PACD_LOGS</b> (Transactions) & <b>Sheet2</b> (Matrix)</div>
                    </div>
                    <a 
                        id="openSheetLink" 
                        href="https://docs.google.com/spreadsheets/d/1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow/edit" 
                        target="_blank" 
                        class="py-1.5 px-3 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-bold text-xs transition inline-flex items-center gap-1 shadow-xs"
                    >
                        <span>Open Sheet</span>
                        <span>↗</span>
                    </a>
                </div>

            </div>

            <div class="px-6 py-4 bg-slate-100 border-t border-slate-200 flex items-center justify-end gap-2">
                <button onclick="closeSettingsModal()" class="py-2 px-4 rounded-xl bg-white border border-slate-300 text-slate-700 font-bold transition cursor-pointer">
                    Close
                </button>
                <button onclick="saveSettings()" id="saveSettingsBtn" class="py-2 px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black transition cursor-pointer shadow-sm">
                    Save Sheet Settings
                </button>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium no-print">
        Overseas Workers Welfare Administration • Region 1 Programs and Services Division (PSD) PACD System
    </footer>

    <script>
        let currentPeriodType = 'monthly';
        let currentReportData = null;

        const categoryTheme = {
            'EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM': {
                headerBg: 'bg-[#F2DFCE] text-[#5A3311]',
                border: 'border-amber-300'
            },
            'SOCIAL PROTECTION AND WELFARE SERVICES': {
                headerBg: 'bg-[#D2E7D6] text-[#1E4D2B]',
                border: 'border-emerald-300'
            },
            'REPATRIATION RELATED SERVICES': {
                headerBg: 'bg-[#D9E2EC] text-[#102A43]',
                border: 'border-blue-300'
            },
            'MEMBERSHIP PROMOTION': {
                headerBg: 'bg-[#F3D9E2] text-[#651D32]',
                border: 'border-pink-300'
            },
            'OTHERS': {
                headerBg: 'bg-[#DDE3EA] text-[#243B53]',
                border: 'border-slate-300'
            }
        };

        function setPeriodType(type) {
            currentPeriodType = type;

            document.querySelectorAll('.period-btn').forEach(b => {
                if (b.getAttribute('data-period') === type) {
                    b.className = 'period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border-2 border-blue-700 bg-blue-700 text-white active';
                } else {
                    b.className = 'period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border border-slate-300 bg-white text-slate-700';
                }
            });

            // Toggle visibility of input fields
            document.getElementById('inputDailyContainer').classList.toggle('hidden', type !== 'daily');
            document.getElementById('inputWeeklyContainer').classList.toggle('hidden', type !== 'weekly');
            document.getElementById('inputMonthlyContainer').classList.toggle('hidden', type !== 'monthly');
            document.getElementById('inputQuarterlyContainer').classList.toggle('hidden', type !== 'quarterly');
            document.getElementById('inputSemiAnnualContainer').classList.toggle('hidden', type !== 'semi_annual');
            document.getElementById('inputAnnualContainer').classList.toggle('hidden', type !== 'annual');

            loadPsdReport();
        }

        function getFilterParams() {
            let params = `period_type=${currentPeriodType}`;
            if (currentPeriodType === 'daily') {
                params += `&date_value=${document.getElementById('inputDaily').value}`;
            } else if (currentPeriodType === 'weekly') {
                params += `&date_value=${document.getElementById('inputWeekly').value}`;
            } else if (currentPeriodType === 'monthly') {
                params += `&date_value=${document.getElementById('inputMonthly').value}`;
            } else if (currentPeriodType === 'quarterly') {
                params += `&period_num=${document.getElementById('inputQuarter').value}&year_value=${document.getElementById('inputQuarterYear').value}`;
            } else if (currentPeriodType === 'semi_annual') {
                params += `&period_num=${document.getElementById('inputSemester').value}&year_value=${document.getElementById('inputSemiYear').value}`;
            } else if (currentPeriodType === 'annual') {
                params += `&year_value=${document.getElementById('inputAnnualYear').value}`;
            }
            return params;
        }

        async function loadPsdReport() {
            const tbody = document.getElementById('matrixTableBody');
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-slate-400 font-medium">Loading official matrix data...</td></tr>`;

            try {
                const params = getFilterParams();
                const res = await fetch(`api/queue.php?action=get_psd_report&${params}`);
                const data = await res.json();

                if (data.success) {
                    currentReportData = data;
                    renderMatrix(data);
                } else {
                    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-red-500 font-bold">${data.message || 'Error loading report'}</td></tr>`;
                }
            } catch (err) {
                console.error(err);
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-10 text-red-500 font-bold">Network or server error while loading report.</td></tr>`;
            }
        }

        function renderMatrix(data) {
            document.getElementById('matrixPeriodTitle').textContent = data.period.label;

            // Update Metrics Cards
            document.getElementById('metricTotalServices').textContent = data.grand_total.total_services;
            document.getElementById('metricUniqueClients').textContent = data.unique_clients;
            document.getElementById('metricMaleTotal').textContent = data.grand_total.male_total;
            document.getElementById('metricFemaleTotal').textContent = data.grand_total.female_total;
            document.getElementById('metricLandTotal').textContent = data.grand_total.male_land + data.grand_total.female_land;
            document.getElementById('metricSeaTotal').textContent = data.grand_total.male_sea + data.grand_total.female_sea;

            // Update Grand Total in Table
            document.getElementById('gtMaleLand').textContent = data.grand_total.male_land || '-';
            document.getElementById('gtMaleSea').textContent = data.grand_total.male_sea || '-';
            document.getElementById('gtFemaleLand').textContent = data.grand_total.female_land || '-';
            document.getElementById('gtFemaleSea').textContent = data.grand_total.female_sea || '-';
            document.getElementById('gtGrandTotal').textContent = data.grand_total.total_services || 0;

            // Update Signatories
            const officers = data.duty_officers && data.duty_officers.length > 0 ? data.duty_officers.join(', ') : 'Duty Officers';
            document.getElementById('matrixPreparedBy').textContent = officers;

            // Render Table Rows
            const tbody = document.getElementById('matrixTableBody');
            let html = '';

            for (const catGroup of data.categories) {
                const theme = categoryTheme[catGroup.category] || { headerBg: 'bg-slate-200 text-slate-800' };

                // Category Section Header (full row)
                html += `
                    <tr class="${theme.headerBg} font-black text-xs border-y-2 border-slate-400">
                        <td colspan="6" class="py-2 px-3 uppercase tracking-wider">${escapeHtml(catGroup.category)}</td>
                    </tr>
                `;

                // Service Rows
                for (const item of catGroup.items) {
                    const rowHighlight = item.total_services > 0 ? 'bg-amber-50/50 font-bold' : 'hover:bg-slate-50';
                    html += `
                        <tr class="${rowHighlight} border-b border-slate-300">
                            <td class="border border-slate-300 py-1.5 px-3 text-slate-800">${escapeHtml(item.service_name)}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono ${item.male_land > 0 ? 'font-black text-blue-800 bg-blue-50/40' : 'text-slate-400'}">${item.male_land || ''}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono ${item.male_sea > 0 ? 'font-black text-blue-800 bg-blue-50/40' : 'text-slate-400'}">${item.male_sea || ''}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono ${item.female_land > 0 ? 'font-black text-pink-800 bg-pink-50/40' : 'text-slate-400'}">${item.female_land || ''}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono ${item.female_sea > 0 ? 'font-black text-pink-800 bg-pink-50/40' : 'text-slate-400'}">${item.female_sea || ''}</td>
                            <td class="border border-slate-300 py-1.5 px-2 text-center font-mono font-black ${item.total_services > 0 ? 'text-slate-900 bg-slate-100' : 'text-slate-400'}">${item.total_services || ''}</td>
                        </tr>
                    `;
                }
            }

            tbody.innerHTML = html;
        }

        function exportPsdCsv() {
            const params = getFilterParams();
            window.location.href = `api/queue.php?action=export_psd_csv&${params}`;
        }

        function copyMatrixToClipboard() {
            if (!currentReportData) return;

            let tsv = "PROGRAM\tMALE Land-Based\tMALE Sea-Based\tFEMALE Land-Based\tFEMALE Sea-Based\tTOTAL SERVICES\n";
            for (const catGroup of currentReportData.categories) {
                tsv += `${catGroup.category}\t\t\t\t\t\n`;
                for (const item of catGroup.items) {
                    tsv += `${item.service_name}\t${item.male_land || ''}\t${item.male_sea || ''}\t${item.female_land || ''}\t${item.female_sea || ''}\t${item.total_services || ''}\n`;
                }
            }
            tsv += `TOTAL SERVICES\t${currentReportData.grand_total.male_land}\t${currentReportData.grand_total.male_sea}\t${currentReportData.grand_total.female_land}\t${currentReportData.grand_total.female_sea}\t${currentReportData.grand_total.total_services}\n`;

            navigator.clipboard.writeText(tsv).then(() => {
                alert('✓ Matrix data copied to clipboard in tab-delimited format! You can now directly paste (Ctrl+V) into your Google Sheet.');
            }).catch(e => {
                alert('Failed to copy to clipboard automatically.');
            });
        }

        async function syncWithGoogleSheet() {
            const btn = document.getElementById('syncGsheetBtn');
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.classList.add('opacity-50');
            btn.innerHTML = '<span>⏳</span><span>Syncing via OHRIS GSync...</span>';

            try {
                const params = getFilterParams();
                const res = await fetch(`api/queue.php?action=sync_to_gsheet&${params}`);
                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch(e) {
                    console.error("API Error Output:", text);
                    alert("Server output error: " + text.replace(/<[^>]*>/g, ' ').substring(0, 200).trim());
                    return;
                }

                if (data.success) {
                    alert(data.message || '✓ Successfully synced matrix to Google Sheets!');
                } else {
                    alert('⚠️ ' + (data.message || 'Sync failed.'));
                }
            } catch (err) {
                alert('Connection error: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.classList.remove('opacity-50');
                btn.innerHTML = originalHtml;
            }
        }

        async function openSettingsModal() {
            try {
                const res = await fetch('api/queue.php?action=get_settings');
                const data = await res.json();
                if (data.success && data.settings) {
                    const sheetId = data.settings.gsheet_id || '1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow';
                    document.getElementById('settingSheetId').value = sheetId;
                    document.getElementById('openSheetLink').href = `https://docs.google.com/spreadsheets/d/${sheetId}/edit`;
                    if (data.settings.service_account_email) {
                        document.getElementById('serviceAccountEmailDisplay').textContent = data.settings.service_account_email;
                    }
                }
            } catch (e) {}

            document.getElementById('settingsModal').classList.remove('hidden');
        }

        function closeSettingsModal() {
            document.getElementById('settingsModal').classList.add('hidden');
        }

        async function saveSettings() {
            const sheetId = document.getElementById('settingSheetId').value.trim();
            const btn = document.getElementById('saveSettingsBtn');

            btn.disabled = true;
            try {
                const formData = new FormData();
                formData.append('action', 'save_settings');
                formData.append('gsheet_id', sheetId);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();
                if (json.success) {
                    alert('✓ ' + json.message);
                    document.getElementById('openSheetLink').href = `https://docs.google.com/spreadsheets/d/${sheetId}/edit`;
                    closeSettingsModal();
                } else {
                    alert(json.message);
                }
            } catch (e) {
                alert('Error saving settings: ' + e.message);
            } finally {
                btn.disabled = false;
            }
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Initialize report on load
        loadPsdReport();
    </script>
</body>
</html>
