<?php
// index.php - OWWA PACD & Migrant's Brew QMS Portal (English Flat UI)
require_once __DIR__ . '/config/db.php';

// Detect Server LAN IP
$lanIp = getHostByName(getHostName());
if (!$lanIp || $lanIp === '127.0.0.1') {
    $lanIp = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
}
$today = date('Y-m-d');

// Quick stats (single round-trip)
$qStats = $pdo->query("
    SELECT
        COUNT(*) FILTER (WHERE status = 'waiting') AS waiting_count,
        COUNT(*) FILTER (WHERE queue_date = '$today' AND status = 'completed') AS served_count
    FROM queues
")->fetch();
$waitingCount = (int)($qStats['waiting_count'] ?? 0);
$servedCount = (int)($qStats['served_count'] ?? 0);

// Fetch Duty Officers assigned to counters
$counterOfficers = [];
try {
    $countersStmt = $pdo->query("SELECT id, duty_officer FROM counters");
    $counterOfficers = $countersStmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OWWA PACD & Migrant's Brew • Queuing System</title>
    <script src="assets/js/tailwind.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">
    
    <!-- Tricolor Flag Line at top of page -->
    <div class="tricolor-stripe"></div>

    <!-- Official Flat Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
        <div class="max-w-7xl mx-auto px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
            
            <!-- Logos & Title -->
            <div class="flex items-center space-x-4">
                <div class="flex items-center space-x-3">
                    <img src="assets/images/BP-LOGO.png" alt="Bagong Pilipinas" class="h-12 w-auto object-contain">
                    <img src="assets/images/owwa-logo.png" alt="OWWA Logo" class="h-12 w-auto object-contain">
                </div>
                <div class="border-l-2 border-slate-200 pl-4">
                    <div class="text-[11px] font-black uppercase tracking-wider text-red-600">Republic of the Philippines</div>
                    <h1 class="text-base md:text-lg font-black tracking-tight text-slate-900">
                        OVERSEAS WORKERS WELFARE ADMINISTRATION
                    </h1>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-xs font-black text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">PACD</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-xs font-black text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded border border-amber-200 flex items-center gap-1">
                            <span>☕</span> MIGRANT'S BREW
                        </span>
                        <span class="text-slate-300">•</span>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 font-extrabold uppercase tracking-wider">
                            Alagang OWWA
                        </span>
                    </div>
                </div>
            </div>

            <!-- Header Controls -->
            <div class="flex items-center gap-2.5">
                <a href="admin.php" class="flex items-center gap-1.5 text-xs bg-slate-900 hover:bg-slate-800 text-white font-bold px-3.5 py-2 rounded-xl transition shadow-xs">
                    <span>🔒</span>
                    <span>Admin Portal</span>
                </a>
                <!-- LAN IP helper -->
                <div class="hidden sm:flex items-center gap-2 text-xs bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-300 text-slate-700 font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Server:</span>
                    <span class="font-mono text-blue-700 font-black select-all">http://<?= htmlspecialchars($lanIp) ?>/QMS/</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-6xl mx-auto px-6 py-10 w-full my-auto">
        
        <!-- Title & Live Status -->
        <div class="text-center mb-10">
            <!-- Migrant's Brew Callout Banner -->
            <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full flat-brew-badge text-xs font-bold mb-4 shadow-sm">
                <span class="text-base">☕</span>
                <span>Enjoy complimentary coffee & refreshments at <b>Migrant's Brew</b> while waiting for your ticket at PACD!</span>
            </div>

            <h2 class="text-3xl md:text-4xl font-black tracking-tight text-slate-900 mt-1 mb-2">
                <span class="text-blue-700">PACD</span> Client Assistance <span class="text-red-600">Terminal</span>
            </h2>
            <p class="text-slate-600 max-w-xl mx-auto text-sm md:text-base font-medium">
                Select the appropriate terminal for your station or office display.
            </p>

            <!-- Live Status Pills (Flat White, Blue & Red) -->
            <div class="flex items-center justify-center gap-4 mt-6">
                <!-- Waiting Pill (Blue) -->
                <div class="flex items-center gap-3 px-6 py-3 rounded-2xl bg-white border-2 border-blue-600 shadow-sm">
                    <span class="font-black text-3xl text-blue-700"><?= $waitingCount ?></span>
                    <div class="text-left leading-tight">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Currently</span>
                        <span class="text-xs font-black uppercase text-blue-900">Waiting at PACD</span>
                    </div>
                </div>
                <!-- Served Pill (Red) -->
                <div class="flex items-center gap-3 px-6 py-3 rounded-2xl bg-white border-2 border-red-600 shadow-sm">
                    <span class="font-black text-3xl text-red-600"><?= $servedCount ?></span>
                    <div class="text-left leading-tight">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Today</span>
                        <span class="text-xs font-black uppercase text-red-900">Clients Served</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Terminal Cards Grid (Flat Light UI) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            <!-- 1. Guard Kiosk (PACD Entrance) -->
            <a href="guard.php" class="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-slate-200 hover:border-blue-600">
                <div>
                    <div class="w-12 h-12 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-700 text-2xl mb-4 font-black">
                        🛡️
                    </div>
                    <div class="text-xs font-black text-blue-700 uppercase tracking-wider mb-1">PACD Entrance / Guard</div>
                    <h3 class="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">Guard Registration Kiosk</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Register clients and issue queue tickets at the PACD entrance.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-blue-700">
                    <span>Open Kiosk</span>
                    <span class="group-hover:translate-x-1.5 transition-transform">→</span>
                </div>
            </a>

            <!-- 2. Staff Counter 1 (ROYAL BLUE) -->
            <a href="staff.php?counter=1" class="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-blue-600">
                <div>
                    <div class="w-12 h-12 rounded-xl bg-blue-700 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                        💻
                    </div>
                    <div class="text-xs font-black text-blue-700 uppercase tracking-wider mb-1">Serving Station 1</div>
                    <h3 class="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">Counter 1 (Blue Station)</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Staff 1 terminal with Call Next, Recall, and Complete Transaction controls.
                    </p>
                    <div class="mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-xs text-blue-900 font-bold">
                        <span>👤 Officer:</span>
                        <span class="font-black text-slate-900"><?= !empty($counterOfficers[1]) ? htmlspecialchars($counterOfficers[1]) : '<span class="text-slate-400 font-normal">Click to sign in</span>' ?></span>
                    </div>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-blue-700">
                    <span>Open Counter 1</span>
                    <span class="group-hover:translate-x-1.5 transition-transform">→</span>
                </div>
            </a>

            <!-- 3. Staff Counter 2 (PHILIPPINE RED) -->
            <a href="staff.php?counter=2" class="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-red-600">
                <div>
                    <div class="w-12 h-12 rounded-xl bg-red-600 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                        💻
                    </div>
                    <div class="text-xs font-black text-red-600 uppercase tracking-wider mb-1">Serving Station 2</div>
                    <h3 class="text-xl font-black text-slate-900 mb-2 group-hover:text-red-600 transition-colors">Counter 2 (Red Station)</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Staff 2 terminal with atomic first-come, first-served queue assignment.
                    </p>
                    <div class="mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-xs text-red-900 font-bold">
                        <span>👤 Officer:</span>
                        <span class="font-black text-slate-900"><?= !empty($counterOfficers[2]) ? htmlspecialchars($counterOfficers[2]) : '<span class="text-slate-400 font-normal">Click to sign in</span>' ?></span>
                    </div>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-red-600">
                    <span>Open Counter 2</span>
                    <span class="group-hover:translate-x-1.5 transition-transform">→</span>
                </div>
            </a>

            <!-- 4. Staff Cash Counter (EMERALD GREEN) -->
            <a href="staff.php?counter=3" class="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-emerald-600">
                <div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                        💵
                    </div>
                    <div class="text-xs font-black text-emerald-700 uppercase tracking-wider mb-1">Serving Station 3</div>
                    <h3 class="text-xl font-black text-slate-900 mb-2 group-hover:text-emerald-700 transition-colors">Cash Counter (Cashier)</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Cashier terminal for collections, payment verification, and check releases.
                    </p>
                    <div class="mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 font-bold">
                        <span>👤 Officer:</span>
                        <span class="font-black text-slate-900"><?= !empty($counterOfficers[3]) ? htmlspecialchars($counterOfficers[3]) : '<span class="text-slate-400 font-normal">Click to sign in</span>' ?></span>
                    </div>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-emerald-700">
                    <span>Open Cash Counter</span>
                    <span class="group-hover:translate-x-1.5 transition-transform">→</span>
                </div>
            </a>

            <!-- 5. TV Display Screen (Waiting Area & Migrant's Brew) -->
            <a href="display.php" class="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-slate-300 hover:border-slate-500">
                <div>
                    <div class="w-12 h-12 rounded-xl bg-slate-900 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                        📺
                    </div>
                    <div class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 flex items-center gap-2">
                        <span class="text-blue-700">PACD Waiting Area</span>
                        <span>•</span>
                        <span class="text-amber-800">☕ Migrant's Brew Lounge</span>
                    </div>
                    <h3 class="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">
                        Now Serving TV Display Screen
                    </h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        High contrast 3-counter display with audio chime and automated voice announcements for Counter 1 (Blue), Counter 2 (Red), and Cash Counter.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-900">
                    <span>Launch TV Display</span>
                    <span class="group-hover:translate-x-1.5 transition-transform">→</span>
                </div>
            </a>

            <!-- 5. Audit & Reports -->
            <a href="reports.php" class="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-slate-200 hover:border-slate-400">
                <div>
                    <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-300 text-slate-700 flex items-center justify-center text-2xl mb-4 font-black">
                        ⏱️
                    </div>
                    <div class="text-xs font-black text-slate-600 uppercase tracking-wider mb-1">Queue Audit & Timestamps</div>
                    <h3 class="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">Daily Queue Logs</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Audit waiting times, counter service duration, and ticket timestamp logs.
                    </p>
                </div>
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-700">
                    <span>Open Queue Logs</span>
                    <span class="group-hover:translate-x-1.5 transition-transform">→</span>
                </div>
            </a>

            <!-- 6. PSD Head Official PACD Monitoring & Statistical Reports -->
            <a href="psd_reports.php" class="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-emerald-600 md:col-span-2 lg:col-span-3 bg-gradient-to-r from-emerald-50/50 via-white to-blue-50/30">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-3xl font-black shadow-sm shrink-0">
                            🏛️
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs font-black text-emerald-800 uppercase tracking-wider">Programs and Services Division (PSD)</span>
                                <span class="text-[10px] font-black px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300">Official Matrix</span>
                                <span class="text-[10px] font-black px-2 py-0.5 rounded bg-blue-100 text-blue-800 border border-blue-300">Google Sheets Sync</span>
                            </div>
                            <h3 class="text-xl md:text-2xl font-black text-slate-900 group-hover:text-emerald-700 transition-colors">
                                PSD Head PACD Monitoring & Statistical Reports
                            </h3>
                            <p class="text-slate-600 text-sm leading-relaxed max-w-3xl mt-1 font-medium">
                                Official OWWA Region 1 breakdown matrix: Educational Scholarships (SESP, SUP, EDSP), Social Protection (WAP, Balik-Pinas, Medplus), Repatriation, Membership Promotion, and Others. Includes <b>Daily, Weekly, Monthly, Quarterly, Semi-Annual, and Annual tallies</b> with 1-click Google Sheets sync.
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0 flex items-center gap-2 py-2.5 px-5 rounded-xl bg-emerald-700 group-hover:bg-emerald-800 text-white font-black text-sm shadow-sm transition">
                        <span>Open PSD Matrix</span>
                        <span class="group-hover:translate-x-1.5 transition-transform">→</span>
                    </div>
                </div>
            </a>

        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500 font-medium">
        <p>Overseas Workers Welfare Administration (OWWA) • PACD & Migrant's Brew Client Queuing System</p>
    </footer>
</body>
</html>
