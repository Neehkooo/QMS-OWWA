<?php
// admin.php - OWWA PACD Administrative Console & System Reset (English Flat UI)
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/config/session.php';
qms_start_session();
// This page does not read or write session data itself (the API handles that),
// so release the session lock before the page starts loading data.
session_write_close();

$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OWWA Region 1 • PACD Administrator Console</title>
    <script src="assets/js/tailwind.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css?v=2.2">
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

    <!-- Top Tricolor Stripe -->
    <div class="tricolor-stripe"></div>

    <!-- Official Flat Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
        <div class="max-w-7xl mx-auto px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
            
            <div class="flex items-center space-x-4">
                <a href="index.php" class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-200 font-bold transition">
                    ←
                </a>
                <div class="flex items-center space-x-3">
                    <img src="assets/images/BP-LOGO.png" alt="Bagong Pilipinas" class="h-10 w-auto object-contain">
                    <img src="assets/images/owwa-logo.png" alt="OWWA Logo" class="h-10 w-auto object-contain">
                    <div class="border-l-2 border-slate-200 pl-3">
                        <h1 class="text-base font-black text-slate-900 flex items-center gap-2">
                            <span>OWWA Region 1 • PACD Administration</span>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded bg-red-600 text-white uppercase tracking-wider">Admin</span>
                        </h1>
                        <p class="text-xs text-slate-500 font-semibold">System Maintenance, Duty Officer Management & Reset Console</p>
                    </div>
                </div>
            </div>

            <!-- Header Right: Auth State -->
            <div id="headerAuthArea" class="flex items-center gap-3">
                <a href="psd_reports.php" class="py-2 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-300 transition flex items-center gap-1.5">
                    <span>🏛️</span>
                    <span>PSD Reports</span>
                </a>
                <div id="headerUserBadge" class="hidden flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-700 bg-slate-100 border border-slate-300 px-3 py-1.5 rounded-xl flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span id="headerAdminName">Admin</span>
                    </span>
                    <button onclick="adminLogout()" class="py-1.5 px-3 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-bold transition cursor-pointer">
                        Sign Out
                    </button>
                </div>
            </div>

        </div>
    </header>

    <!-- Main Container -->
    <main class="max-w-6xl mx-auto px-6 py-8 w-full flex-1">
        
        <!-- Loading State -->
        <div id="loadingState" class="py-20 text-center">
            <div class="inline-block animate-spin text-3xl mb-3">⏳</div>
            <div class="text-sm font-bold text-slate-500">Connecting to Admin Security Service...</div>
        </div>

        <!-- 1. Registration Screen (When No Admin Registered) -->
        <div id="registerSection" class="hidden max-w-md mx-auto my-6">
            <div class="bg-white rounded-3xl border-2 border-blue-600 shadow-xl p-8">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 border-2 border-blue-200 text-blue-700 text-2xl flex items-center justify-center mb-5 mx-auto font-black shadow-xs">
                    🛡️
                </div>
                <div class="text-center mb-6">
                    <span class="text-[10px] font-black uppercase tracking-wider text-blue-700 bg-blue-50 px-3 py-1 rounded-full border border-blue-200">
                        Initial System Setup
                    </span>
                    <h2 class="text-2xl font-black text-slate-900 mt-2">Create Admin Account</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        No administrator account has been set up yet. Please register your primary Administrator profile to proceed.
                    </p>
                </div>

                <form onsubmit="handleRegister(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                            Full Name <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="regFullName" 
                            placeholder="e.g. Eugene Garcia" 
                            required
                            class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                            Username <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="regUsername" 
                            placeholder="e.g. admin or eugene" 
                            required
                            autocomplete="username"
                            class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                            Password (minimum 6 characters) <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="password" 
                            id="regPassword" 
                            placeholder="••••••••" 
                            required
                            minlength="6"
                            autocomplete="new-password"
                            class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                            Confirm Password <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="password" 
                            id="regConfirmPassword" 
                            placeholder="••••••••" 
                            required
                            minlength="6"
                            autocomplete="new-password"
                            class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none"
                        >
                    </div>

                    <button 
                        type="submit" 
                        id="regSubmitBtn"
                        class="w-full py-3 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-sm transition cursor-pointer shadow-md mt-2 flex items-center justify-center gap-2"
                    >
                        <span>✓</span>
                        <span>Register & Sign In</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- 2. Login Screen (When Admin Exists but Not Logged In) -->
        <div id="loginSection" class="hidden max-w-md mx-auto my-10">
            <div class="bg-white rounded-3xl border-2 border-slate-300 shadow-xl p-8">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 border-2 border-slate-300 text-slate-700 text-2xl flex items-center justify-center mb-5 mx-auto font-black shadow-xs">
                    🔒
                </div>
                <div class="text-center mb-6">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                        Restricted Access
                    </span>
                    <h2 class="text-2xl font-black text-slate-900 mt-2">Administrator Sign In</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Please authenticate with your administrator credentials to manage duty officers and system reset operations.
                    </p>
                </div>

                <form onsubmit="handleLogin(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                            Username
                        </label>
                        <input 
                            type="text" 
                            id="loginUsername" 
                            placeholder="e.g. admin" 
                            required
                            autocomplete="username"
                            class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                            Password
                        </label>
                        <input 
                            type="password" 
                            id="loginPassword" 
                            placeholder="••••••••" 
                            required
                            autocomplete="current-password"
                            class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none"
                        >
                    </div>

                    <button 
                        type="submit" 
                        id="loginSubmitBtn"
                        class="w-full py-3 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-sm transition cursor-pointer shadow-md mt-2 flex items-center justify-center gap-2"
                    >
                        <span>🔑</span>
                        <span>Sign In</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- 3. Authenticated Admin Dashboard -->
        <div id="dashboardSection" class="hidden space-y-8">
            
            <!-- Welcome Banner -->
            <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-sm">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-blue-700 bg-blue-50 px-2.5 py-0.5 rounded border border-blue-200">
                        Admin Control Panel
                    </span>
                    <h2 class="text-2xl font-black text-slate-900 mt-1">
                        Welcome, <span id="dashAdminName" class="text-blue-700">Administrator</span>!
                    </h2>
                    <p class="text-xs text-slate-500 font-medium">
                        System maintenance, reset actions, and active duty officer controls.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="loadAdminStats()" class="py-2 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 transition flex items-center gap-1.5 cursor-pointer">
                        <span>🔄</span>
                        <span>Refresh Metrics</span>
                    </button>
                </div>
            </div>

            <!-- System Metrics Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                    <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">Today's Total Tickets</span>
                    <div id="statTicketsToday" class="text-3xl font-black text-blue-700 mt-1">0</div>
                    <span class="text-[11px] text-slate-500 font-medium">Clients registered today</span>
                </div>

                <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                    <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">Waiting at PACD</span>
                    <div id="statWaitingToday" class="text-3xl font-black text-amber-600 mt-1">0</div>
                    <span class="text-[11px] text-slate-500 font-medium">Clients in queue line</span>
                </div>

                <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                    <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">Services Logged Today</span>
                    <div id="statServicesToday" class="text-3xl font-black text-emerald-600 mt-1">0</div>
                    <span class="text-[11px] text-slate-500 font-medium">Programs availed/inquired</span>
                </div>

                <div class="flat-card rounded-2xl p-4 border-2 border-slate-200">
                    <span class="text-[10px] uppercase font-black text-slate-400 tracking-wider">All-Time Tickets</span>
                    <div id="statAllTimeTickets" class="text-3xl font-black text-slate-700 mt-1">0</div>
                    <span class="text-[11px] text-slate-500 font-medium">Historical transaction count</span>
                </div>
            </div>

            <!-- Active Station Status -->
            <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                        <span>🖥️</span>
                        <span>Active Serving Stations & Duty Officers</span>
                    </h3>
                    <button onclick="resetDutyOfficers()" class="py-1.5 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 transition cursor-pointer">
                        Clear All Duty Officers
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="countersList">
                    <!-- Loaded dynamically -->
                </div>
            </div>

            <!-- Automated Daily 8:00 AM Reset Panel -->
            <div class="bg-white rounded-3xl border-2 border-indigo-200 p-6 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-700 text-2xl flex items-center justify-center font-black shrink-0 shadow-xs">
                            ⏰
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-black text-slate-900">Automated Daily 8:00 AM Reset Schedule</h3>
                                <span id="autoResetStatusBadge" class="text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    ● Active
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1 max-w-2xl leading-relaxed">
                                Automatically resets the daily queue cycle every morning at <b>8:00 AM</b>:
                                starts queue ticketing at <b>Ticket #1</b>, clears active serving counters to Idle, and prompts duty officers to check in fresh for the day.
                            </p>
                        </div>
                    </div>

                    <!-- Test Trigger Button -->
                    <div class="flex items-center gap-2 shrink-0">
                        <button 
                            onclick="trigger8amResetNow()" 
                            id="btnTrigger8amNow"
                            class="py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center gap-1.5"
                        >
                            <span>⚡</span>
                            <span>Run 8:00 AM Reset Now (Test Run)</span>
                        </button>
                    </div>
                </div>

                <!-- Settings Controls & Log Details -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-5">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1.5">
                            Automated Morning Reset
                        </label>
                        <div class="flex items-center gap-3">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" id="chkAutoResetEnabled" onchange="saveAutoResetConfig()" class="sr-only peer" checked>
                                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                            </label>
                            <span id="txtAutoResetState" class="text-xs font-bold text-slate-700">Enabled (Every Morning)</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1.5">
                            Scheduled Reset Time
                        </label>
                        <div class="flex items-center gap-2">
                            <input 
                                type="time" 
                                id="inputAutoResetTime" 
                                value="08:00" 
                                onchange="saveAutoResetConfig()"
                                class="bg-slate-50 border-2 border-slate-300 text-slate-900 font-bold text-xs rounded-xl px-3 py-1.5 focus:border-indigo-600 focus:outline-none"
                            >
                            <span class="text-xs text-slate-500 font-medium">(Default: 8:00 AM)</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1.5">
                            Last Execution Timestamp
                        </label>
                        <div id="txtLastAutoResetTime" class="text-xs font-bold text-slate-800">
                            Never executed yet
                        </div>
                        <span class="text-[11px] text-slate-400 font-medium">Automatic on first morning activity</span>
                    </div>
                </div>
            </div>

            <!-- Reset Operations Section (User's Primary Request) -->
            <div class="space-y-4">
                <div class="border-b border-slate-200 pb-2">
                    <h3 class="text-lg font-black text-slate-900 flex items-center gap-2">
                        <span>🛠️</span>
                        <span>Administrative Reset Controls</span>
                    </h3>
                    <p class="text-xs text-slate-500 font-medium">
                        Use these tools to clean up test transactions or reset queues for daily operations.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    <!-- Card 1: Remove Test / Dummy Data -->
                    <div class="bg-white rounded-3xl border-2 border-amber-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 text-2xl flex items-center justify-center font-black mb-4">
                                🧹
                            </div>
                            <h4 class="text-base font-black text-slate-900">Remove Sample Test Data</h4>
                            <p class="text-xs text-slate-600 leading-relaxed mt-2">
                                Safely deletes the dummy records generated during development (<b>Officer Ana</b>, <b>Officer Ben</b>, and sample test queue tickets). Real client transactions are kept intact.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <button 
                                onclick="clearTestData()" 
                                id="btnClearTestData"
                                class="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5"
                            >
                                <span>🧹</span>
                                <span>Clean Up Test Records</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card 2: Reset Today's Queue -->
                    <div class="bg-white rounded-3xl border-2 border-blue-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-200 text-blue-700 text-2xl flex items-center justify-center font-black mb-4">
                                🔄
                            </div>
                            <h4 class="text-base font-black text-slate-900">Reset Today's Queue to #1</h4>
                            <p class="text-xs text-slate-600 leading-relaxed mt-2">
                                Clears today's queue tickets and sets active ticket line back to <b>Ticket #1</b>. Use this when starting fresh for the day or after morning trial tickets.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <button 
                                onclick="resetTodayQueue()" 
                                id="btnResetToday"
                                class="w-full py-2.5 px-4 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5"
                            >
                                <span>🔄</span>
                                <span>Reset Today's Tickets</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card 3: Danger Zone / Factory Reset -->
                    <div class="bg-white rounded-3xl border-2 border-red-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-2xl flex items-center justify-center font-black mb-4">
                                ⚠️
                            </div>
                            <div class="flex items-center gap-2">
                                <h4 class="text-base font-black text-slate-900">Full Factory Wipe</h4>
                                <span class="text-[9px] font-black uppercase tracking-wider bg-red-600 text-white px-2 py-0.5 rounded">Danger</span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed mt-2">
                                Wipes <b>ALL</b> queue tickets and PACD service records across all dates, resetting sequences so the first live ticket is <b>Ticket #1</b>. Preserves the 34-program catalog and Google Sheet settings.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <button 
                                onclick="promptFactoryWipe()" 
                                class="w-full py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5"
                            >
                                <span>💥</span>
                                <span>Factory Reset All Data</span>
                            </button>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Backup & Restore Section -->
            <div class="space-y-4">
                <div class="border-b border-slate-200 pb-2">
                    <h3 class="text-lg font-black text-slate-900 flex items-center gap-2">
                        <span>💾</span>
                        <span>Backup &amp; Restore</span>
                    </h3>
                    <p class="text-xs text-slate-500 font-medium">
                        Save a complete copy of the QMS database, or reload one from a previously saved file.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- Card: Download Backup -->
                    <div class="bg-white rounded-3xl border-2 border-emerald-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-2xl flex items-center justify-center font-black mb-4">
                                ⬇️
                            </div>
                            <h4 class="text-base font-black text-slate-900">Download System Backup</h4>
                            <p class="text-xs text-slate-600 leading-relaxed mt-2">
                                Downloads a single file containing <b>all queue tickets</b>, <b>PACD client service logs</b>, the 34-program catalog, system settings, counter assignments, duty officers and system events.
                            </p>
                            <p class="text-[11px] text-slate-500 font-medium mt-2">
                                Administrator logins and passwords are <b>not</b> included in the file.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <button
                                onclick="downloadBackup()"
                                id="btnDownloadBackup"
                                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5"
                            >
                                <span>💾</span>
                                <span>Download Backup File</span>
                            </button>
                            <p id="lastBackupInfo" class="text-[11px] text-slate-400 font-medium mt-2 text-center">
                                No backup downloaded in this session yet
                            </p>
                        </div>
                    </div>

                    <!-- Card: Restore Backup -->
                    <div class="bg-white rounded-3xl border-2 border-slate-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-300 text-slate-700 text-2xl flex items-center justify-center font-black mb-4">
                                📂
                            </div>
                            <div class="flex items-center gap-2">
                                <h4 class="text-base font-black text-slate-900">Restore From Backup</h4>
                                <span class="text-[9px] font-black uppercase tracking-wider bg-amber-500 text-white px-2 py-0.5 rounded">Overwrites</span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed mt-2">
                                Replaces the current queue tickets, service logs, catalog, settings, counters and duty officers with the contents of a saved backup file (<b>.json</b> or <b>.json.gz</b>).
                            </p>

                            <div class="mt-4 space-y-3">
                                <div>
                                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                                        Backup File <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        type="file"
                                        id="restoreFile"
                                        accept=".json,.gz,application/json,application/gzip"
                                        class="w-full text-xs font-semibold border-2 border-slate-300 rounded-xl px-3 py-2 bg-slate-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-700 file:text-white file:text-xs file:font-bold file:cursor-pointer focus:border-blue-700 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                                        Confirm Admin Password <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        id="restorePassword"
                                        placeholder="Enter your administrator password"
                                        autocomplete="current-password"
                                        class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none"
                                    >
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <button
                                onclick="restoreBackup()"
                                id="btnRestoreBackup"
                                class="w-full py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5"
                            >
                                <span>📂</span>
                                <span>Restore From Backup</span>
                            </button>
                            <p class="text-[11px] text-slate-400 font-medium mt-2 text-center">
                                Tip: if a large backup is rejected, raise upload_max_filesize in php.ini.
                            </p>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Registered Admin Accounts List -->
            <div class="bg-white rounded-3xl border-2 border-slate-200 p-6 shadow-sm">
                <h3 class="text-base font-black text-slate-900 mb-3 flex items-center gap-2">
                    <span>👥</span>
                    <span>Registered Administrators</span>
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-100 border-b border-slate-200 text-slate-700 font-black">
                                <th class="py-2.5 px-4">Full Name</th>
                                <th class="py-2.5 px-4">Username</th>
                                <th class="py-2.5 px-4">Created Date</th>
                                <th class="py-2.5 px-4">Last Login</th>
                            </tr>
                        </thead>
                        <tbody id="adminsTableBody" class="divide-y divide-slate-200">
                            <!-- Loaded dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>

    <!-- Modal: Password Confirmation for Factory Reset -->
    <div id="factoryResetModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-red-600 rounded-3xl max-w-md w-full shadow-2xl p-6 sm:p-8">
            <div class="w-12 h-12 rounded-2xl bg-red-100 text-red-600 text-2xl flex items-center justify-center mb-4 font-black">
                ⚠️
            </div>
            <h3 class="text-xl font-black text-slate-900">Confirm Full Factory Wipe</h3>
            <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                This action is <b>permanent and irreversible</b>. It will wipe all client queue tickets and service assistance logs across all dates. The system will start completely fresh from <b>Ticket #1</b>.
            </p>
            <div class="mt-4">
                <label class="block text-xs font-black uppercase text-slate-700 mb-1">
                    Enter Admin Password to Confirm <span class="text-red-500">*</span>
                </label>
                <input 
                    type="password" 
                    id="wipeConfirmPassword" 
                    placeholder="Enter your administrator password" 
                    class="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-red-600 focus:outline-none"
                >
            </div>
            <div class="mt-6 flex items-center justify-end gap-2">
                <button 
                    onclick="closeFactoryModal()" 
                    class="py-2.5 px-4 rounded-xl bg-white border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition cursor-pointer"
                >
                    Cancel
                </button>
                <button 
                    onclick="executeFactoryWipe()" 
                    id="btnExecuteWipe"
                    class="py-2.5 px-5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center gap-1.5"
                >
                    <span>💥</span>
                    <span>Confirm Wipe & Reset</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Official Flat Footer -->
    <footer class="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration • Region 1 Programs and Services Division (PSD) PACD System
    </footer>

    <!-- Script -->
    <script>
        async function checkAdminStatus() {
            try {
                const res = await fetch('api/queue.php?action=admin_status');
                const data = await res.json();

                document.getElementById('loadingState').classList.add('hidden');

                if (!data.has_admin) {
                    // Registration Mode
                    document.getElementById('registerSection').classList.remove('hidden');
                    document.getElementById('loginSection').classList.add('hidden');
                    document.getElementById('dashboardSection').classList.add('hidden');
                    document.getElementById('headerUserBadge').classList.add('hidden');
                } else if (!data.logged_in) {
                    // Login Mode
                    document.getElementById('registerSection').classList.add('hidden');
                    document.getElementById('loginSection').classList.remove('hidden');
                    document.getElementById('dashboardSection').classList.add('hidden');
                    document.getElementById('headerUserBadge').classList.add('hidden');
                } else {
                    // Authenticated Dashboard Mode
                    document.getElementById('registerSection').classList.add('hidden');
                    document.getElementById('loginSection').classList.add('hidden');
                    document.getElementById('dashboardSection').classList.remove('hidden');
                    
                    document.getElementById('headerUserBadge').classList.remove('hidden');
                    document.getElementById('headerAdminName').textContent = data.admin_name || data.admin_user;
                    document.getElementById('dashAdminName').textContent = data.admin_name || data.admin_user;

                    loadAdminStats();
                }
            } catch (err) {
                console.error(err);
                document.getElementById('loadingState').innerHTML = `
                    <div class="text-red-600 font-bold text-sm">Failed to connect to admin API service.</div>
                    <button onclick="location.reload()" class="mt-3 px-4 py-2 bg-blue-700 text-white rounded-xl text-xs font-bold">Retry</button>
                `;
            }
        }

        async function handleRegister(e) {
            e.preventDefault();
            const fullName = document.getElementById('regFullName').value.trim();
            const username = document.getElementById('regUsername').value.trim();
            const password = document.getElementById('regPassword').value;
            const confirmPassword = document.getElementById('regConfirmPassword').value;
            const btn = document.getElementById('regSubmitBtn');

            if (password !== confirmPassword) {
                alert('Passwords do not match. Please re-enter.');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = 'Registering...';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_register');
                formData.append('full_name', fullName);
                formData.append('username', username);
                formData.append('password', password);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    alert('✓ ' + json.message);
                    checkAdminStatus();
                } else {
                    alert(json.message || 'Registration failed');
                }
            } catch (err) {
                alert('Connection error during registration: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>✓</span><span>Register & Sign In</span>';
            }
        }

        async function handleLogin(e) {
            e.preventDefault();
            const username = document.getElementById('loginUsername').value.trim();
            const password = document.getElementById('loginPassword').value;
            const btn = document.getElementById('loginSubmitBtn');

            btn.disabled = true;
            btn.innerHTML = 'Verifying...';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_login');
                formData.append('username', username);
                formData.append('password', password);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    checkAdminStatus();
                } else {
                    alert(json.message || 'Login failed. Invalid username or password.');
                }
            } catch (err) {
                alert('Connection error during login: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>🔑</span><span>Sign In</span>';
            }
        }

        async function adminLogout() {
            if (!confirm('Are you sure you want to sign out from the Administrator Console?')) return;
            try {
                const formData = new FormData();
                formData.append('action', 'admin_logout');
                await fetch('api/queue.php', { method: 'POST', body: formData });
                location.reload();
            } catch (e) {
                location.reload();
            }
        }

        async function loadAdminStats() {
            try {
                const res = await fetch('api/queue.php?action=admin_get_system_stats');
                const data = await res.json();

                if (data.success && data.stats) {
                    const s = data.stats;
                    document.getElementById('statTicketsToday').textContent = s.tickets_today;
                    document.getElementById('statWaitingToday').textContent = s.waiting_today;
                    document.getElementById('statServicesToday').textContent = s.services_today;
                    document.getElementById('statAllTimeTickets').textContent = s.all_time_tickets;

                    // Render Counters
                    const countersList = document.getElementById('countersList');
                    let cHtml = '';
                    for (const c of s.counters) {
                        const isOnline = c.duty_officer ? true : false;
                        let themeClass = 'border-slate-300 bg-slate-50/40';
                        let tagColor = 'text-slate-800';
                        if (Number(c.id) === 1) {
                            themeClass = 'border-blue-300 bg-blue-50/40';
                            tagColor = 'text-blue-800';
                        } else if (Number(c.id) === 2) {
                            themeClass = 'border-red-300 bg-red-50/40';
                            tagColor = 'text-red-800';
                        } else if (Number(c.id) === 3) {
                            themeClass = 'border-emerald-300 bg-emerald-50/40';
                            tagColor = 'text-emerald-800';
                        }

                        cHtml += `
                            <div class="p-4 rounded-2xl border ${themeClass} flex items-center justify-between">
                                <div>
                                    <div class="text-xs font-black uppercase ${tagColor}">${c.id === 3 ? 'Station 3' : 'Counter ' + c.id}</div>
                                    <div class="text-base font-black text-slate-900">${escapeHtml(c.name)}</div>
                                    <div class="text-xs text-slate-500 font-medium mt-1">
                                        👤 Duty Officer: <b class="text-slate-800">${escapeHtml(c.duty_officer || 'None (Not signed in)')}</b>
                                    </div>
                                    <button onclick="assignDutyOfficer(${c.id}, '${escapeHtml(c.duty_officer || '')}')" class="text-[11px] text-blue-700 hover:text-blue-900 font-bold underline cursor-pointer mt-1 inline-block">
                                        ${c.duty_officer ? 'Change Officer' : '+ Assign Officer'}
                                    </button>
                                </div>
                                <span class="text-[10px] font-black uppercase px-2.5 py-1 rounded-full ${isOnline ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-slate-200 text-slate-600'}">
                                    ${isOnline ? 'Active' : 'Unassigned'}
                                </span>
                            </div>
                        `;
                    }
                    countersList.innerHTML = cHtml;

                    // Render Admins
                    const tbody = document.getElementById('adminsTableBody');
                    let aHtml = '';
                    for (const a of s.admins) {
                        aHtml += `
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-4 font-bold text-slate-900">${escapeHtml(a.full_name)}</td>
                                <td class="py-2.5 px-4 font-mono text-blue-700 font-bold">${escapeHtml(a.username)}</td>
                                <td class="py-2.5 px-4 text-slate-500 font-medium">${a.created_at || '-'}</td>
                                <td class="py-2.5 px-4 text-slate-600 font-medium">${a.last_login || 'Never'}</td>
                            </tr>
                        `;
                    }
                    tbody.innerHTML = aHtml;

                    // Populate Auto-Reset Controls
                    if (s.auto_reset) {
                        const chk = document.getElementById('chkAutoResetEnabled');
                        if (chk) chk.checked = s.auto_reset.enabled;
                        const txtState = document.getElementById('txtAutoResetState');
                        if (txtState) txtState.textContent = s.auto_reset.enabled ? 'Enabled (Every Morning)' : 'Disabled';
                        const badge = document.getElementById('autoResetStatusBadge');
                        if (badge) {
                            badge.className = s.auto_reset.enabled 
                                ? 'text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300'
                                : 'text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700';
                            badge.textContent = s.auto_reset.enabled ? '● Active' : '○ Disabled';
                        }
                        const timeInput = document.getElementById('inputAutoResetTime');
                        if (timeInput) timeInput.value = s.auto_reset.time || '08:00';
                        const lastTimeEl = document.getElementById('txtLastAutoResetTime');
                        if (lastTimeEl) {
                            lastTimeEl.textContent = s.auto_reset.last_time || (s.auto_reset.last_date ? s.auto_reset.last_date + ' (Completed)' : 'Never executed yet');
                        }
                    }
                }
            } catch (err) {
                console.error(err);
            }
        }

        async function trigger8amResetNow() {
            if (!confirm("Are you sure you want to trigger the 8:00 AM Reset right now?\n\nThis will:\n1. Reset today's ticket numbering back to Ticket #1\n2. Clear active serving counters to Idle\n3. Clear Duty Officer station check-ins\n4. Broadcast instant refresh to TV screens and staff stations")) {
                return;
            }

            const btn = document.getElementById('btnTrigger8amNow');
            btn.disabled = true;
            btn.innerHTML = '<span>⏳</span><span>Running reset...</span>';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_trigger_8am_reset');
                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    alert('✓ ' + json.message);
                    loadAdminStats();
                } else {
                    alert(json.message || 'Reset failed.');
                }
            } catch (err) {
                alert('Connection error: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>⚡</span><span>Run 8:00 AM Reset Now (Test Run)</span>';
            }
        }

        async function saveAutoResetConfig() {
            const isEnabled = document.getElementById('chkAutoResetEnabled').checked ? '1' : '0';
            const resetTime = document.getElementById('inputAutoResetTime').value || '08:00';

            document.getElementById('txtAutoResetState').textContent = isEnabled === '1' ? 'Enabled (Every Morning)' : 'Disabled';
            const badge = document.getElementById('autoResetStatusBadge');
            badge.className = isEnabled === '1'
                ? 'text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300'
                : 'text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700';
            badge.textContent = isEnabled === '1' ? '● Active' : '○ Disabled';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_save_auto_reset_settings');
                formData.append('auto_reset_enabled', isEnabled);
                formData.append('auto_reset_time', resetTime);
                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();
                if (!json.success) {
                    alert('Could not update auto-reset setting: ' + json.message);
                }
            } catch (err) {
                console.error(err);
            }
        }

        async function clearTestData() {
            if (!confirm('Are you sure you want to remove the sample test data (Officer Ana, Officer Ben, and their test queue tickets)? Real transactions will be kept.')) {
                return;
            }

            const btn = document.getElementById('btnClearTestData');
            btn.disabled = true;
            btn.innerHTML = 'Cleaning up...';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_clear_test_data');
                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    alert('✓ ' + json.message);
                    loadAdminStats();
                } else {
                    alert(json.message || 'Operation failed.');
                }
            } catch (err) {
                alert('Connection error: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>🧹</span><span>Clean Up Test Records</span>';
            }
        }

        async function resetTodayQueue() {
            if (!confirm("Are you sure you want to RESET TODAY'S QUEUE tickets?\n\nThis will clear all tickets logged today and restart ticketing at Ticket #1 today.")) {
                return;
            }

            const btn = document.getElementById('btnResetToday');
            btn.disabled = true;
            btn.innerHTML = 'Resetting today...';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_reset_today');
                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    alert('✓ ' + json.message);
                    loadAdminStats();
                } else {
                    alert(json.message || 'Reset failed.');
                }
            } catch (err) {
                alert('Connection error: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>🔄</span><span>Reset Today\'s Tickets</span>';
            }
        }

        async function assignDutyOfficer(counterId, currentOfficer) {
            const newName = prompt(`Enter or select Duty Officer name for Station ${counterId}:`, currentOfficer || '');
            if (newName === null) return;
            try {
                const formData = new FormData();
                formData.append('action', 'admin_set_duty_officer');
                formData.append('counter_id', counterId);
                formData.append('duty_officer', newName.trim().toUpperCase());
                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();
                if (json.success) {
                    loadAdminStats();
                } else {
                    alert(json.message);
                }
            } catch (e) {
                alert('Connection error');
            }
        }

        async function resetDutyOfficers() {
            if (!confirm('Clear all assigned Duty Officers from Counters? Staff will be required to check in when entering station.')) {
                return;
            }

            try {
                const formData = new FormData();
                formData.append('action', 'admin_reset_duty_officers');
                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();
                if (json.success) {
                    alert('✓ ' + json.message);
                    loadAdminStats();
                }
            } catch (err) {
                alert('Error: ' + err.message);
            }
        }

        function promptFactoryWipe() {
            document.getElementById('wipeConfirmPassword').value = '';
            document.getElementById('factoryResetModal').classList.remove('hidden');
            document.getElementById('wipeConfirmPassword').focus();
        }

        function closeFactoryModal() {
            document.getElementById('factoryResetModal').classList.add('hidden');
        }

        async function executeFactoryWipe() {
            const password = document.getElementById('wipeConfirmPassword').value;
            if (!password) {
                alert('Please enter your administrator password to confirm.');
                return;
            }

            const btn = document.getElementById('btnExecuteWipe');
            btn.disabled = true;
            btn.innerHTML = 'Executing Wipe...';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_wipe_all_data');
                formData.append('password', password);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    alert('✓ ' + json.message);
                    closeFactoryModal();
                    loadAdminStats();
                } else {
                    alert(json.message || 'Wipe failed. Incorrect password.');
                }
            } catch (err) {
                alert('Connection error: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>💥</span><span>Confirm Wipe & Reset</span>';
            }
        }

        function downloadBackup() {
            const btn = document.getElementById('btnDownloadBackup');
            const label = document.getElementById('lastBackupInfo');

            btn.disabled = true;
            btn.innerHTML = '<span>⏳</span><span>Preparing backup...</span>';

            window.location.href = 'api/queue.php?action=admin_backup_download';

            setTimeout(() => {
                btn.disabled = false;
                btn.innerHTML = '<span>💾</span><span>Download Backup File</span>';
                if (label) {
                    label.textContent = 'Last backup requested: ' + new Date().toLocaleString();
                }
            }, 2500);
        }

        async function restoreBackup() {
            const fileInput = document.getElementById('restoreFile');
            const passwordInput = document.getElementById('restorePassword');
            const btn = document.getElementById('btnRestoreBackup');

            if (!fileInput.files || !fileInput.files.length) {
                alert('Please choose a backup file (.json or .json.gz) to restore.');
                return;
            }
            const file = fileInput.files[0];

            if (!passwordInput.value) {
                alert('Please enter your administrator password to confirm the restore.');
                passwordInput.focus();
                return;
            }

            if (!confirm("Restore \"" + file.name + "\"?\n\nThis REPLACES all current queue tickets, PACD service logs, the service catalog, settings, counter assignments and duty officers with the contents of that file.\n\nAdministrator logins are not affected. This cannot be undone.")) {
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<span>⏳</span><span>Restoring...</span>';

            try {
                const formData = new FormData();
                formData.append('action', 'admin_restore_backup');
                formData.append('password', passwordInput.value);
                formData.append('backup_file', file);

                const res = await fetch('api/queue.php', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.success) {
                    alert('✓ ' + json.message);
                    passwordInput.value = '';
                    fileInput.value = '';
                    loadAdminStats();
                } else if (json.message === 'Action not recognized.') {
                    alert('The backup file was too large for the server to accept.\n\nRaise upload_max_filesize and post_max_size in php.ini, restart Apache, then try again.');
                } else {
                    alert(json.message || 'Restore failed.');
                }
            } catch (err) {
                alert('Connection error during restore: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<span>📂</span><span>Restore From Backup</span>';
            }
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Initialize status on page load
        checkAdminStatus();
    </script>
</body>
</html>