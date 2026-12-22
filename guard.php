<?php
// guard.php - OWWA PACD & Migrant's Brew Guard Ticket Kiosk (English Flat UI)
date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PACD & Migrant's Brew • Guard Kiosk</title>
    <script src="assets/js/tailwind.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        #ticketPrintArea {
            display: none;
        }
        @media print {
            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
                min-height: 0 !important;
            }
            body * {
                visibility: hidden !important;
            }
            #ticketPrintArea, #ticketPrintArea * {
                visibility: visible !important;
            }
            #ticketPrintArea {
                display: block !important;
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                max-width: 80mm !important;
                margin: 0 auto !important;
                padding: 2mm 4mm !important;
                font-family: 'Courier New', Courier, monospace !important;
                color: #000000 !important;
                background: #ffffff !important;
            }
            @page {
                size: 80mm auto;
                margin: 0;
            }
        }

        /* ---- Vertical (portrait) kiosk screens ----
           One centered column that fills the screen, bigger text and bigger
           tap targets. Landscape screens keep the two-column layout. */
        @media (orientation: portrait) and (min-width: 480px) {
            body {
                min-height: 100dvh;
            }
            #kioskMain {
                display: block !important;
                max-width: min(94vw, 48rem) !important;
                margin: 0 auto !important;
                padding: 1.25rem 1rem 2rem !important;
            }
            #kioskFormCard {
                width: 100% !important;
                padding: clamp(1.25rem, 3.5vw, 2.75rem) !important;
            }
            #kioskStatsCard {
                display: grid !important;
                grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)) !important;
                gap: 1rem !important;
                margin-top: 1rem !important;
            }
            #kioskStatsCard > * + * {
                margin-top: 0 !important;
            }
            #kioskFormCard label {
                font-size: clamp(0.75rem, 1.05vw, 0.95rem);
            }
            #kioskFormCard input:not([type="radio"]):not([type="number"]) {
                font-size: clamp(1.1rem, 1.8vw, 1.55rem);
            }
            #kioskFormCard button[type="submit"] {
                font-size: clamp(1rem, 1.6vw, 1.4rem);
                padding-top: 1.15rem;
                padding-bottom: 1.15rem;
            }
        }
    </style>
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
                        PACD Entrance Kiosk <span class="text-[10px] font-black px-2 py-0.5 rounded bg-blue-700 text-white">PACD</span>
                        <span class="text-[10px] font-black px-2 py-0.5 rounded flat-brew-badge">☕ Migrant's Brew</span>
                    </h1>
                    <p class="text-xs text-slate-500 font-semibold">Public Assistance & Client Registration</p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <!-- Auto-Print Toggle Button -->
            <button 
                type="button"
                id="autoPrintBtn" 
                onclick="toggleAutoPrint()" 
                class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer bg-slate-100 hover:bg-slate-200 border-slate-300 text-slate-700"
                title="Toggle automatic ticket printing upon client registration"
            >
                <span id="autoPrintIcon">🖨️</span>
                <span id="autoPrintLabel">Auto-Print: OFF</span>
            </button>

            <div id="clockDisplay" class="font-mono text-sm text-slate-800 font-black bg-slate-50 px-3.5 py-1.5 rounded-xl border border-slate-300">
                --:--:--
            </div>
        </div>
    </header>

    <!-- Main Form Area (Flat Light UI) -->
    <main id="kioskMain" class="max-w-4xl mx-auto px-6 py-8 w-full my-auto grid grid-cols-1 md:grid-cols-5 gap-8 items-start">
        
        <!-- Left: Input Card (3 cols) -->
        <div id="kioskFormCard" class="md:col-span-3 flat-card rounded-2xl p-8 border-2 border-slate-200">

            <!-- Migrant's Brew note -->
            <div class="flex items-center gap-2.5 p-3 rounded-xl flat-brew-badge text-xs font-bold mb-6">
                <span class="text-lg">☕</span>
                <span>Client Reminder: Free coffee and refreshments are available at <b>Migrant's Brew</b> while waiting.</span>
            </div>

            <div class="mb-6">
                <span class="text-xs font-black text-blue-700 uppercase tracking-widest">PACD Registration</span>
                <h2 class="text-2xl md:text-3xl font-black text-slate-900 mt-1">Issue Queue Ticket</h2>
                <p class="text-slate-500 text-sm mt-1">Enter client's full details for PACD recording.</p>
            </div>

            <form id="ticketForm" onsubmit="handleIssueTicket(event)" class="space-y-4">
                <div>
                    <label for="fullName" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">
                        Client Full Name <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="fullName" 
                        name="full_name" 
                        required 
                        autocomplete="off"
                        autofocus
                        placeholder="e.g. JUAN DELA CRUZ" 
                        class="w-full text-xl font-black uppercase tracking-wide bg-white text-slate-900 placeholder-slate-400 px-4 py-3 rounded-xl border-2 border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 focus:outline-none transition-all"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="contactNum" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                            <span>Contact Number (Optional)</span>
                            <span class="text-[10px] text-blue-700 font-bold">PH Standard (09XX)</span>
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-base">
                                🇵🇭
                            </div>
                            <input 
                                type="tel" 
                                inputmode="numeric"
                                id="contactNum" 
                                name="contact_num" 
                                autocomplete="tel"
                                placeholder="09XX-XXX-XXXX" 
                                maxlength="13"
                                class="w-full font-mono font-bold bg-white text-slate-900 placeholder-slate-400 pl-10 pr-3.5 py-2.5 rounded-xl border-2 border-slate-300 focus:border-blue-700 focus:outline-none transition-all text-sm"
                            >
                        </div>
                        <div id="contactValidationMsg" class="text-[11px] text-slate-400 mt-1 font-semibold flex items-center justify-between">
                            <span>Format: 09XX-XXX-XXXX (11 digits)</span>
                            <span id="contactDigitCounter" class="text-[10px] font-mono text-slate-400">0/11</span>
                        </div>
                    </div>

                    <div>
                        <label for="physicalTicketNum" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                            <span>Physical Number Card</span>
                            <span class="text-[10px] text-blue-700 font-bold">Leave blank for auto</span>
                        </label>
                        <input 
                            type="number" 
                            id="physicalTicketNum" 
                            name="ticket_num" 
                            placeholder="e.g. 1, 2, 3..." 
                            class="w-full font-mono font-black bg-white text-blue-800 placeholder-slate-400 px-3.5 py-2.5 rounded-xl border-2 border-slate-300 focus:border-blue-700 focus:outline-none transition-all text-sm"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">
                            Sex / Gender <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-800 transition">
                                <input type="radio" name="gender" value="Male" checked class="hidden">
                                <span>👨 Male</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-pink-600 has-[:checked]:bg-pink-50 has-[:checked]:text-pink-800 transition">
                                <input type="radio" name="gender" value="Female" class="hidden">
                                <span>👩 Female</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">
                            OFW Classification <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-black text-xs select-none has-[:checked]:border-blue-700 has-[:checked]:bg-blue-600 has-[:checked]:text-white transition">
                                <input type="radio" name="ofw_category" value="Land-Based" checked class="hidden">
                                <span>✈️ Land-Based</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-black text-xs select-none has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-600 has-[:checked]:text-white transition">
                                <input type="radio" name="ofw_category" value="Sea-Based" class="hidden">
                                <span>⚓ Sea-Based</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Priority Lane (Optional) -->
                <div class="bg-amber-50/70 border-2 border-amber-200 rounded-xl p-3.5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-black text-amber-900 uppercase tracking-wider flex items-center gap-1.5">
                            <span>⭐</span>
                            <span>Priority Lane (Optional)</span>
                        </label>
                        <span class="text-[10px] font-bold text-amber-800 bg-amber-100 border border-amber-300 px-2 py-0.5 rounded-full">
                            Verify client ID or condition before tagging
                        </span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        <label class="flex items-center justify-center gap-1 py-2 px-2 rounded-xl border-2 border-slate-300 bg-white cursor-pointer font-bold text-xs select-none has-[:checked]:border-slate-700 has-[:checked]:bg-slate-800 has-[:checked]:text-white transition">
                            <input type="radio" name="priority_type" value="NONE" checked onchange="onPriorityChange(this.value)" class="hidden">
                            <span>None</span>
                        </label>
                        <label class="flex items-center justify-center gap-1 py-2 px-2 rounded-xl border-2 border-amber-300 bg-white cursor-pointer font-bold text-xs select-none has-[:checked]:border-amber-600 has-[:checked]:bg-amber-500 has-[:checked]:text-white transition">
                            <input type="radio" name="priority_type" value="PWD" onchange="onPriorityChange(this.value)" class="hidden">
                            <span>♿ PWD</span>
                        </label>
                        <label class="flex items-center justify-center gap-1 py-2 px-2 rounded-xl border-2 border-amber-300 bg-white cursor-pointer font-bold text-xs select-none has-[:checked]:border-amber-600 has-[:checked]:bg-amber-500 has-[:checked]:text-white transition">
                            <input type="radio" name="priority_type" value="SENIOR" onchange="onPriorityChange(this.value)" class="hidden">
                            <span>👴 Senior</span>
                        </label>
                        <label class="flex items-center justify-center gap-1 py-2 px-2 rounded-xl border-2 border-amber-300 bg-white cursor-pointer font-bold text-xs select-none has-[:checked]:border-amber-600 has-[:checked]:bg-amber-500 has-[:checked]:text-white transition">
                            <input type="radio" name="priority_type" value="PREGNANT" onchange="onPriorityChange(this.value)" class="hidden">
                            <span>🤰 Pregnant</span>
                        </label>
                        <label class="col-span-2 sm:col-span-1 flex items-center justify-center gap-1 py-2 px-2 rounded-xl border-2 border-amber-300 bg-white cursor-pointer font-bold text-xs select-none has-[:checked]:border-amber-600 has-[:checked]:bg-amber-500 has-[:checked]:text-white transition">
                            <input type="radio" name="priority_type" value="OTHER" onchange="onPriorityChange(this.value)" class="hidden">
                            <span>★ Other</span>
                        </label>
                    </div>
                    <div id="priorityNoteWrap" class="hidden pt-1">
                        <input 
                            type="text" 
                            id="priorityNoteInput" 
                            maxlength="100"
                            placeholder="Specify reason (e.g. Carrying Infant, Injured, Solo Parent)" 
                            class="w-full text-xs font-bold bg-white text-slate-900 placeholder-slate-400 px-3 py-2 rounded-lg border-2 border-amber-300 focus:border-amber-600 focus:outline-none"
                        >
                    </div>
                </div>

                <!-- Companions Box (Default 0) -->
                <div class="bg-slate-50 border-2 border-slate-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <label for="companionCount" class="block text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                            <span>👥</span>
                            <span>How many companions?</span>
                        </label>
                        <p class="text-[11px] text-slate-500 font-medium mt-0.5">Family members or companions accompanying the OFW</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button 
                            type="button" 
                            onclick="adjustCompanions(-1)" 
                            class="w-10 h-10 rounded-xl bg-white border-2 border-slate-300 text-slate-700 font-black text-lg hover:bg-slate-100 active:scale-95 transition flex items-center justify-center cursor-pointer shadow-xs select-none"
                        >
                            -
                        </button>
                        <input 
                            type="number" 
                            id="companionCount" 
                            name="companion_count" 
                            value="0" 
                            min="0" 
                            max="20"
                            class="w-16 text-center text-lg font-black bg-white text-slate-900 border-2 border-slate-300 rounded-xl py-2 focus:border-blue-700 focus:outline-none"
                        >
                        <button 
                            type="button" 
                            onclick="adjustCompanions(1)" 
                            class="w-10 h-10 rounded-xl bg-white border-2 border-slate-300 text-slate-700 font-black text-lg hover:bg-slate-100 active:scale-95 transition flex items-center justify-center cursor-pointer shadow-xs select-none"
                        >
                            +
                        </button>
                    </div>
                </div>

                <div class="text-xs text-slate-500 font-medium pt-1 flex items-center justify-between">
                    <span>Press <kbd class="px-2 py-0.5 bg-slate-100 rounded border border-slate-300 text-slate-700 font-mono font-bold">Enter</kbd> to submit</span>
                    <span class="text-emerald-700 font-bold flex items-center gap-1"><span>🖨️</span> Thermal Print Ready</span>
                </div>

                <button 
                    type="submit" 
                    id="submitBtn"
                    class="w-full py-4 px-6 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white font-black text-lg tracking-wide active:scale-[0.99] transition-all flex items-center justify-center gap-3 cursor-pointer shadow-sm"
                >
                    <span>🎫 ASSIGN & REGISTER CLIENT</span>
                </button>
            </form>
        </div>

        <!-- Right: Real-time Stats & Recent Feed (2 cols) -->
        <div id="kioskStatsCard" class="md:col-span-2 space-y-6">
            
            <!-- Quick Daily Counter -->
            <div class="flat-card rounded-2xl p-6 border-2 border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs uppercase font-black text-slate-400 tracking-wider">Total Issued Today</p>
                    <h3 id="dailyIssuedCount" class="text-4xl font-black text-blue-700 mt-1">--</h3>
                </div>
                <div class="w-14 h-14 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-700 text-2xl font-black">
                    📋
                </div>
            </div>

            <!-- Recent Tickets Stream -->
            <div class="flat-card rounded-2xl p-6 border-2 border-slate-200">
                <h4 class="text-sm font-black text-slate-900 mb-4 flex items-center justify-between">
                    <span class="text-slate-800">Recent Tickets</span>
                    <span class="text-xs font-bold text-slate-400">Latest 5</span>
                </h4>
                <div id="recentTicketsList" class="space-y-2.5">
                    <div class="text-xs text-slate-400 text-center py-4 font-medium">Loading tickets...</div>
                </div>
            </div>

        </div>

    </main>

    <!-- Modal: Select Counter Type (PA Counter vs Cash Counter) -->
    <div id="counterTypeModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-base font-black tracking-tight">Select Counter Type</h3>
                    <p class="text-xs text-slate-300 font-medium">Choose the serving lane for this client</p>
                </div>
                <button type="button" onclick="closeCounterTypeModal()" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <!-- Client Summary -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase font-black tracking-wider text-slate-400">Client Name</div>
                        <div id="ctSummaryName" class="text-base font-black text-slate-900 uppercase truncate">CLIENT NAME</div>
                    </div>
                    <div id="ctSummaryPriority" class="shrink-0"></div>
                </div>

                <!-- Lane Buttons -->
                <div class="grid grid-cols-1 gap-3">
                    <button 
                        type="button" 
                        id="btnSelectPA"
                        onclick="submitTicketWithLane('PA')" 
                        class="w-full p-4 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white text-left transition shadow-sm active:scale-[0.99] cursor-pointer flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-xl bg-white/15 flex items-center justify-center text-2xl shrink-0">🔵</span>
                            <div>
                                <div class="text-base font-black tracking-wide">PA COUNTER</div>
                                <div class="text-xs text-blue-100 font-semibold">Counter 1 &amp; Counter 2 • Public Assistance &amp; Claims</div>
                            </div>
                        </div>
                        <span class="text-xs font-black px-2 py-1 rounded bg-white/20">Press 1</span>
                    </button>

                    <button 
                        type="button" 
                        id="btnSelectCASH"
                        onclick="submitTicketWithLane('CASH')" 
                        class="w-full p-4 rounded-xl bg-[#047857] hover:bg-emerald-800 text-white text-left transition shadow-sm active:scale-[0.99] cursor-pointer flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-xl bg-white/15 flex items-center justify-center text-2xl shrink-0">💵</span>
                            <div>
                                <div class="text-base font-black tracking-wide">CASH COUNTER</div>
                                <div class="text-xs text-emerald-100 font-semibold">Cashier Station • Collections &amp; Check Releases</div>
                            </div>
                        </div>
                        <span class="text-xs font-black px-2 py-1 rounded bg-white/20">Press 2</span>
                    </button>
                </div>

                <button 
                    type="button" 
                    onclick="closeCounterTypeModal()" 
                    class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-bold text-xs transition cursor-pointer"
                >
                    Cancel &amp; Return to Form (Esc)
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: Quick Edit Waiting Ticket (Lane / Priority) -->
    <div id="editWaitingModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-base font-black">Edit Waiting Ticket</h3>
                    <p id="ewTicketSubtitle" class="text-xs text-slate-300 font-medium">#00 • CLIENT</p>
                </div>
                <button type="button" onclick="closeEditWaitingModal()" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <input type="hidden" id="ewQueueId">
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Counter Type</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-black text-xs select-none has-[:checked]:border-blue-700 has-[:checked]:bg-blue-600 has-[:checked]:text-white transition">
                            <input type="radio" name="ew_service_type" value="PA" class="hidden">
                            <span>🔵 PA Counter</span>
                        </label>
                        <label class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-black text-xs select-none has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-600 has-[:checked]:text-white transition">
                            <input type="radio" name="ew_service_type" value="CASH" class="hidden">
                            <span>💵 Cash Counter</span>
                        </label>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Priority Lane</label>
                    <select id="ewPrioritySelect" onchange="toggleEwNote(this.value)" class="w-full text-xs font-bold border-2 border-slate-300 rounded-xl px-3 py-2.5 focus:border-blue-700 focus:outline-none bg-white">
                        <option value="NONE">Regular (None)</option>
                        <option value="PWD">★ PRIORITY — PWD</option>
                        <option value="SENIOR">★ PRIORITY — Senior Citizen</option>
                        <option value="PREGNANT">★ PRIORITY — Pregnant Woman</option>
                        <option value="OTHER">★ PRIORITY — Other</option>
                    </select>
                </div>
                <div id="ewNoteWrap" class="hidden">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Specify Other Priority</label>
                    <input type="text" id="ewPriorityNote" maxlength="100" placeholder="e.g. Carrying Infant" class="w-full text-xs font-bold border-2 border-slate-300 rounded-xl px-3 py-2 focus:border-blue-700 focus:outline-none">
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="button" onclick="closeEditWaitingModal()" class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Cancel</button>
                    <button type="button" onclick="saveEditWaitingTicket()" class="flex-1 py-2.5 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Issued Ticket Display (Flat Light UI) -->
    <div id="ticketModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-slate-300 rounded-2xl p-8 max-w-sm w-full text-center shadow-xl">
            <div class="w-16 h-16 mx-auto rounded-full bg-emerald-50 border-2 border-emerald-500 text-emerald-600 flex items-center justify-center text-3xl mb-3 font-black">
                ✓
            </div>

            <span class="text-xs uppercase tracking-widest text-blue-700 font-black">PACD Client Registered</span>
            
            <div class="my-4 py-4 px-3 rounded-xl bg-slate-50 border border-slate-200">
                <div id="modalBadgesRow" class="flex flex-wrap items-center justify-center gap-1.5 mb-2"></div>
                <div class="text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-1">Queue Number</div>
                <div id="modalTicketNum" class="text-6xl font-black tracking-tight text-blue-800">#--</div>
                <div id="modalClientName" class="text-xl font-black uppercase text-slate-900 mt-1">NAME</div>
                <div id="modalClientDetails" class="text-xs font-bold text-slate-500 mt-1"></div>
            </div>

            <!-- Physical card prompt -->
            <div id="physicalPromptContainer" class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs font-black text-blue-900 mb-3 flex items-center justify-center gap-2">
                <span class="text-base">🏷️</span>
                <span>Physical Number: <b id="promptPhysicalNum" class="underline">#00</b></span>
            </div>

            <div class="p-2.5 rounded-xl flat-brew-badge text-[11px] font-bold mb-4 flex items-center justify-center gap-1.5">
                <span>☕</span>
                <span>Enjoy a cup of coffee at <b>Migrant's Brew</b> while waiting!</span>
            </div>

            <!-- Print & Close Controls -->
            <div class="grid grid-cols-2 gap-2.5">
                <button 
                    type="button" 
                    onclick="printCurrentTicket()" 
                    class="py-3 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition shadow-sm flex items-center justify-center gap-1.5 cursor-pointer"
                >
                    <span>🖨️</span>
                    <span>Print Slip (P)</span>
                </button>
                <button 
                    type="button" 
                    onclick="closeModal()" 
                    class="py-3 px-3 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white font-black text-xs transition shadow-sm cursor-pointer"
                >
                    <span>✓</span>
                    <span>Done (Enter)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Dedicated Thermal Ticket Print Slip Area (Only printed by printer) -->
    <div id="ticketPrintArea">
        <div style="text-align: center; font-family: 'Courier New', Courier, monospace; font-size: 11px; line-height: 1.3; max-width: 270px; margin: 0 auto; color: #000;">
            <div style="font-size: 10px; font-weight: bold; text-transform: uppercase;">Republic of the Philippines</div>
            <div style="font-size: 12px; font-weight: 900; text-transform: uppercase; margin-top: 2px;">Overseas Workers Welfare Administration</div>
            <div style="font-size: 11px; font-weight: bold; margin-top: 1px;">REGION 1 • PACD</div>
            <div style="font-size: 10px; font-weight: bold; margin-top: 1px;">☕ Migrant's Brew Lounge</div>
            
            <div style="border-bottom: 1px dashed #000; margin: 6px 0;"></div>
            
            <div style="font-size: 10px; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;">QUEUE TICKET NUMBER</div>
            <div id="printPriorityBanner" style="display: none; font-size: 12px; font-weight: 900; border: 2px solid #000; padding: 3px 6px; margin: 5px auto 2px auto; text-transform: uppercase;">★ PRIORITY LANE ★</div>
            <div id="printLaneBanner" style="font-size: 11px; font-weight: 900; text-transform: uppercase; margin-top: 3px;">PA COUNTER</div>
            <div id="printTicketNum" style="font-size: 46px; font-weight: 900; line-height: 1; margin: 6px 0; letter-spacing: 2px;">#00</div>
            <div id="printClientName" style="font-size: 14px; font-weight: 900; text-transform: uppercase; word-break: break-word;">CLIENT NAME</div>
            <div id="printClientDetails" style="font-size: 10px; font-weight: bold; margin-top: 3px;">Male • Land-Based</div>
            <div id="printTimestamp" style="font-size: 10px; margin-top: 3px;">2026-11-25 09:30 AM</div>
            
            <div style="border-bottom: 1px dashed #000; margin: 6px 0;"></div>
            
            <div style="font-size: 10px; font-weight: bold; line-height: 1.3;">Please wait for your number to be called on the TV display screen.</div>
            <div style="font-size: 10px; margin-top: 3px;">Enjoy complimentary coffee & refreshments at Migrant's Brew while waiting!</div>
            
            <div style="border-bottom: 1px dashed #000; margin: 6px 0;"></div>
            
            <div style="font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">Alagang OWWA • Serving Our OFWs</div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration • PACD & Migrant's Brew Registration
    </footer>

    <script>
        let currentTicketData = null;
        let pendingTicketPayload = null;
        let recentWaitingMap = new Map();
        let isAutoPrint = localStorage.getItem('kiosk_auto_print') === '1';

        function formatPriorityLabel(type, note) {
            if (!type) return 'PRIORITY';
            if (type === 'SENIOR') return 'SENIOR CITIZEN';
            if (type === 'PREGNANT') return 'PREGNANT WOMAN';
            if (type === 'OTHER') return note ? `OTHER (${note.toUpperCase()})` : 'PRIORITY (OTHER)';
            return type;
        }

        function onPriorityChange(val) {
            const wrap = document.getElementById('priorityNoteWrap');
            const noteInput = document.getElementById('priorityNoteInput');
            if (val === 'OTHER') {
                wrap.classList.remove('hidden');
                setTimeout(() => noteInput && noteInput.focus(), 50);
            } else {
                wrap.classList.add('hidden');
                if (noteInput) noteInput.value = '';
            }
        }

        function initAutoPrint() {
            const btn = document.getElementById('autoPrintBtn');
            const label = document.getElementById('autoPrintLabel');
            if (isAutoPrint) {
                btn.className = "flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer bg-emerald-100 hover:bg-emerald-200 border-emerald-300 text-emerald-800 shadow-2xs";
                label.textContent = "Auto-Print: ON";
            } else {
                btn.className = "flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer bg-slate-100 hover:bg-slate-200 border-slate-300 text-slate-700";
                label.textContent = "Auto-Print: OFF";
            }
        }

        function toggleAutoPrint() {
            isAutoPrint = !isAutoPrint;
            localStorage.setItem('kiosk_auto_print', isAutoPrint ? '1' : '0');
            initAutoPrint();
        }

        function updateClock() {
            document.getElementById('clockDisplay').textContent = new Date().toLocaleTimeString();
        }
        setInterval(updateClock, 1000);
        updateClock();
        initAutoPrint();

        async function loadRecentTickets() {
            try {
                const res = await fetch('api/queue.php?action=get_display_state');
                const json = await res.json();
                if (json.success) {
                    const listEl = document.getElementById('recentTicketsList');
                    const items = json.recent_waiting || json.upcoming || [];
                    recentWaitingMap.clear();
                    if (items.length > 0) {
                        listEl.innerHTML = items.slice(0, 5).map(t => {
                            recentWaitingMap.set(Number(t.id), t);
                            const isCash = (t.service_type === 'CASH');
                            const isPrio = Number(t.is_priority) === 1;
                            const laneBadge = isCash
                                ? `<span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 font-black">CASH</span>`
                                : `<span class="text-[10px] px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-300 font-black">PA</span>`;
                            const prioBadge = isPrio
                                ? `<span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-400 font-black">★ ${escapeHtml(formatPriorityLabel(t.priority_type, t.priority_note))}</span>`
                                : '';
                            const numBg = isCash ? 'bg-[#047857]' : 'bg-blue-700';

                            return `
                                <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-8 h-8 rounded-lg ${numBg} text-white font-black flex items-center justify-center text-sm shrink-0">
                                            #${String(t.ticket_num).padStart(2, '0')}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-black text-slate-800 text-sm truncate">${escapeHtml(t.first_name)}</div>
                                            <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                ${laneBadge}
                                                ${prioBadge}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button 
                                            type="button" 
                                            onclick="openEditWaitingModal(${Number(t.id)})" 
                                            title="Change Counter Type or Priority" 
                                            class="p-1 px-2 rounded-lg bg-white hover:bg-slate-200 border border-slate-300 text-slate-700 text-xs font-bold transition cursor-pointer"
                                        >
                                            ✎
                                        </button>
                                        <button 
                                            type="button" 
                                            onclick="reprintTicketById(${Number(t.id)})" 
                                            title="Reprint Ticket Slip" 
                                            class="p-1 px-2 rounded-lg bg-white hover:bg-slate-200 border border-slate-300 text-slate-700 text-xs font-bold transition cursor-pointer"
                                        >
                                            🖨️
                                        </button>
                                    </div>
                                </div>
                            `;
                        }).join('');
                    } else {
                        listEl.innerHTML = `<div class="text-xs text-slate-400 text-center py-4 font-medium">No clients currently waiting in queue.</div>`;
                    }
                }
            } catch (e) {
                console.error(e);
            }
        }

        async function updateDailyTotal() {
            try {
                const res = await fetch('api/queue.php?action=get_audit_reports');
                const json = await res.json();
                if (json.success) {
                    document.getElementById('dailyIssuedCount').textContent = json.stats.total_queued;
                }
            } catch (e) {}
        }

        loadRecentTickets();
        updateDailyTotal();
        setInterval(() => {
            loadRecentTickets();
            updateDailyTotal();
        }, 3000);

        function adjustCompanions(delta) {
            const input = document.getElementById('companionCount');
            let val = parseInt(input.value) || 0;
            val = Math.max(0, Math.min(20, val + delta));
            input.value = val;
        }

        function handleIssueTicket(e) {
            e.preventDefault();
            const fullNameInput = document.getElementById('fullName');
            const contactNumInput = document.getElementById('contactNum');
            const physicalNumInput = document.getElementById('physicalTicketNum');
            const companionInput = document.getElementById('companionCount');
            const genderVal = document.querySelector('input[name="gender"]:checked')?.value || 'Male';
            const ofwCatVal = document.querySelector('input[name="ofw_category"]:checked')?.value || 'Land-Based';
            const prioSelection = document.querySelector('input[name="priority_type"]:checked')?.value || 'NONE';
            const prioNoteVal = (document.getElementById('priorityNoteInput')?.value || '').trim();

            const fullName = fullNameInput.value.trim();
            if (!fullName) {
                fullNameInput.focus();
                return;
            }

            // Philippine Standard Mobile Validation (Optional, but if filled, must be 11 digits starting with 09/08)
            const contactVal = contactNumInput.value.trim();
            const contactDigits = contactVal.replace(/\D/g, '');
            if (contactVal && contactDigits.length > 0) {
                if (contactDigits.length !== 11 || (!contactDigits.startsWith('09') && !contactDigits.startsWith('08'))) {
                    alert('Please enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 0917-123-4567), or leave it blank.');
                    contactNumInput.focus();
                    return;
                }
            }

            const isPriority = (prioSelection !== 'NONE') ? 1 : 0;

            pendingTicketPayload = {
                full_name: fullName,
                contact_num: contactVal,
                ticket_num: physicalNumInput.value.trim(),
                companion_count: companionInput.value.trim() || '0',
                gender: genderVal,
                ofw_category: ofwCatVal,
                is_priority: isPriority,
                priority_type: isPriority ? prioSelection : '',
                priority_note: (isPriority && prioSelection === 'OTHER') ? prioNoteVal : ''
            };

            // Populate Counter Type Selection Modal summary
            document.getElementById('ctSummaryName').textContent = fullName.toUpperCase();
            const prioEl = document.getElementById('ctSummaryPriority');
            if (isPriority) {
                prioEl.innerHTML = `<span class="text-[11px] font-black px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-400">★ PRIORITY – ${escapeHtml(formatPriorityLabel(prioSelection, prioNoteVal))}</span>`;
            } else {
                prioEl.innerHTML = `<span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-slate-200 text-slate-700">Regular Queue</span>`;
            }

            if (document.activeElement) document.activeElement.blur();
            document.getElementById('counterTypeModal').classList.remove('hidden');
        }

        function closeCounterTypeModal() {
            document.getElementById('counterTypeModal').classList.add('hidden');
            pendingTicketPayload = null;
        }

        async function submitTicketWithLane(serviceType) {
            if (!pendingTicketPayload) return;

            const btnPA = document.getElementById('btnSelectPA');
            const btnCASH = document.getElementById('btnSelectCASH');
            btnPA.disabled = true;
            btnCASH.disabled = true;
            btnPA.classList.add('opacity-50');
            btnCASH.classList.add('opacity-50');

            try {
                const formData = new FormData();
                formData.append('action', 'issue_ticket');
                formData.append('full_name', pendingTicketPayload.full_name);
                formData.append('contact_num', pendingTicketPayload.contact_num);
                formData.append('ticket_num', pendingTicketPayload.ticket_num);
                formData.append('companion_count', pendingTicketPayload.companion_count);
                formData.append('gender', pendingTicketPayload.gender);
                formData.append('ofw_category', pendingTicketPayload.ofw_category);
                formData.append('service_type', serviceType);
                formData.append('is_priority', pendingTicketPayload.is_priority);
                formData.append('priority_type', pendingTicketPayload.priority_type);
                formData.append('priority_note', pendingTicketPayload.priority_note);

                const res = await fetch('api/queue.php', {
                    method: 'POST',
                    body: formData
                });
                const json = await res.json();

                if (json.success) {
                    closeCounterTypeModal();
                    currentTicketData = json.data;
                    showModal(json.data);

                    // Reset form after successful registration
                    document.getElementById('fullName').value = '';
                    resetContactValidation();
                    document.getElementById('physicalTicketNum').value = '';
                    document.getElementById('companionCount').value = '0';
                    const noneRadio = document.querySelector('input[name="priority_type"][value="NONE"]');
                    if (noneRadio) noneRadio.checked = true;
                    onPriorityChange('NONE');

                    loadRecentTickets();
                    updateDailyTotal();

                    if (isAutoPrint) {
                        setTimeout(() => {
                            window.print();
                        }, 300);
                    }
                } else {
                    alert(json.message || 'Error issuing ticket');
                }
            } catch (err) {
                alert('Connection error');
            } finally {
                btnPA.disabled = false;
                btnCASH.disabled = false;
                btnPA.classList.remove('opacity-50');
                btnCASH.classList.remove('opacity-50');
            }
        }

        function openEditWaitingModal(queueId) {
            const ticket = recentWaitingMap.get(Number(queueId));
            if (!ticket) return;
            document.getElementById('ewQueueId').value = ticket.id;
            document.getElementById('ewTicketSubtitle').textContent = `#${String(ticket.ticket_num).padStart(2, '0')} • ${ticket.full_name || ticket.first_name}`;
            const lane = (ticket.service_type === 'CASH') ? 'CASH' : 'PA';
            const laneRadio = document.querySelector(`input[name="ew_service_type"][value="${lane}"]`);
            if (laneRadio) laneRadio.checked = true;

            const prioVal = (Number(ticket.is_priority) === 1 && ticket.priority_type) ? ticket.priority_type : 'NONE';
            document.getElementById('ewPrioritySelect').value = prioVal;
            document.getElementById('ewPriorityNote').value = ticket.priority_note || '';
            toggleEwNote(prioVal);

            document.getElementById('editWaitingModal').classList.remove('hidden');
        }

        function toggleEwNote(val) {
            const wrap = document.getElementById('ewNoteWrap');
            if (val === 'OTHER') {
                wrap.classList.remove('hidden');
            } else {
                wrap.classList.add('hidden');
            }
        }

        function closeEditWaitingModal() {
            document.getElementById('editWaitingModal').classList.add('hidden');
        }

        async function saveEditWaitingTicket() {
            const queueId = document.getElementById('ewQueueId').value;
            const serviceType = document.querySelector('input[name="ew_service_type"]:checked')?.value || 'PA';
            const prioVal = document.getElementById('ewPrioritySelect').value;
            const isPriority = (prioVal !== 'NONE') ? 1 : 0;
            const prioNote = document.getElementById('ewPriorityNote').value.trim();

            try {
                const fd = new FormData();
                fd.append('action', 'update_waiting_ticket');
                fd.append('queue_id', queueId);
                fd.append('service_type', serviceType);
                fd.append('is_priority', isPriority);
                fd.append('priority_type', isPriority ? prioVal : '');
                fd.append('priority_note', (isPriority && prioVal === 'OTHER') ? prioNote : '');

                const res = await fetch('api/queue.php', { method: 'POST', body: fd });
                const json = await res.json();
                if (json.success) {
                    closeEditWaitingModal();
                    loadRecentTickets();
                } else {
                    alert(json.message || 'Unable to update ticket.');
                }
            } catch (e) {
                alert('Connection error');
            }
        }

        function populatePrintSlip(data) {
            const formattedNum = '#' + String(data.ticket_num).padStart(2, '0');
            document.getElementById('printTicketNum').textContent = formattedNum;
            document.getElementById('printClientName').textContent = data.full_name || data.first_name || 'CLIENT';

            const isCash = (data.service_type === 'CASH');
            document.getElementById('printLaneBanner').textContent = isCash ? 'CASH COUNTER (STATION 3)' : 'PA COUNTER (COUNTERS 1 & 2)';

            const prioBanner = document.getElementById('printPriorityBanner');
            if (Number(data.is_priority) === 1) {
                prioBanner.style.display = 'block';
                prioBanner.textContent = `★ PRIORITY – ${formatPriorityLabel(data.priority_type, data.priority_note)}`;
            } else {
                prioBanner.style.display = 'none';
            }

            const companions = Number(data.companion_count) || 0;
            const companionPrint = companions > 0 ? ` • ${companions} Companion(s)` : '';
            const contactPrint = data.contact_num ? ` • 📞 ${data.contact_num}` : '';
            document.getElementById('printClientDetails').textContent = `${data.gender || 'Male'} • ${data.ofw_category || 'Land-Based'}${companionPrint}${contactPrint}`;
            
            const timeStr = data.created_at || new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            const dateStr = data.queue_date || '<?= $today ?>';
            document.getElementById('printTimestamp').textContent = `${dateStr} ${timeStr}`;
        }

        function showModal(data) {
            currentTicketData = data;
            const formattedNum = '#' + String(data.ticket_num).padStart(2, '0');
            document.getElementById('modalTicketNum').textContent = formattedNum;
            document.getElementById('modalClientName').textContent = data.full_name || data.first_name;

            const isCash = (data.service_type === 'CASH');
            const lanePill = isCash
                ? `<span class="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">💵 CASH COUNTER</span>`
                : `<span class="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-300">🔵 PA COUNTER</span>`;
            const prioPill = Number(data.is_priority) === 1
                ? `<span class="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-400">★ PRIORITY – ${escapeHtml(formatPriorityLabel(data.priority_type, data.priority_note))}</span>`
                : '';
            document.getElementById('modalBadgesRow').innerHTML = lanePill + prioPill;

            const companions = Number(data.companion_count) || 0;
            const companionModal = companions > 0 ? ` • 👥 ${companions} companion${companions > 1 ? 's' : ''}` : '';
            const contactModal = data.contact_num ? ` • 📞 ${data.contact_num}` : '';
            document.getElementById('modalClientDetails').textContent = `${data.gender} • ${data.ofw_category}${contactModal}${companionModal}`;
            document.getElementById('promptPhysicalNum').textContent = formattedNum;

            populatePrintSlip(data);

            document.getElementById('ticketModal').classList.remove('hidden');
        }

        function printCurrentTicket() {
            if (currentTicketData) {
                populatePrintSlip(currentTicketData);
            }
            window.print();
        }

        function reprintTicketById(queueId) {
            const t = recentWaitingMap.get(Number(queueId));
            if (!t) return;
            const slipData = {
                ticket_num: t.ticket_num,
                first_name: t.first_name,
                full_name: t.full_name || t.first_name,
                service_type: t.service_type || 'PA',
                is_priority: t.is_priority || 0,
                priority_type: t.priority_type || null,
                priority_note: t.priority_note || null,
                gender: 'OFW Client',
                ofw_category: (t.service_type === 'CASH') ? 'Cash Queue' : 'PA Queue',
                queue_date: '<?= $today ?>',
                created_at: new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})
            };
            populatePrintSlip(slipData);
            window.print();
        }

        function closeModal() {
            document.getElementById('ticketModal').classList.add('hidden');
            document.getElementById('fullName').focus();
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function escapeJs(text) {
            return (text || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
        }

        // Philippine Mobile Standard Formatter & Validator
        const contactInputEl = document.getElementById('contactNum');
        const contactValidationMsgEl = document.getElementById('contactValidationMsg');
        const contactDigitCounterEl = document.getElementById('contactDigitCounter');

        function formatPhilippineMobile(val) {
            let digits = val.replace(/\D/g, '');

            // Convert international formats: +639XXXXXXXXX or 639XXXXXXXXX -> 09XXXXXXXXX
            if (digits.startsWith('639') && digits.length >= 12) {
                digits = '0' + digits.substring(2);
            } else if (digits.startsWith('9')) {
                // If user starts typing from 9, auto-prepend 0
                digits = '0' + digits;
            }

            // Cap at 11 digits
            digits = digits.substring(0, 11);

            let formatted = '';
            if (digits.length <= 4) {
                formatted = digits;
            } else if (digits.length <= 7) {
                formatted = `${digits.substring(0, 4)}-${digits.substring(4)}`;
            } else {
                formatted = `${digits.substring(0, 4)}-${digits.substring(4, 7)}-${digits.substring(7)}`;
            }

            return { formatted, digits };
        }

        function resetContactValidation() {
            if (contactInputEl) {
                contactInputEl.value = '';
                contactInputEl.classList.remove('border-emerald-500', 'border-red-400', 'border-amber-400');
                contactInputEl.classList.add('border-slate-300');
            }
            if (contactDigitCounterEl) contactDigitCounterEl.textContent = '0/11';
            if (contactValidationMsgEl) {
                contactValidationMsgEl.firstElementChild.textContent = 'Format: 09XX-XXX-XXXX (11 digits)';
                contactValidationMsgEl.firstElementChild.className = 'text-slate-400 font-semibold';
            }
        }

        if (contactInputEl) {
            contactInputEl.addEventListener('input', function(e) {
                const { formatted, digits } = formatPhilippineMobile(this.value);
                this.value = formatted;

                if (contactDigitCounterEl) {
                    contactDigitCounterEl.textContent = `${digits.length}/11`;
                }

                if (digits.length === 0) {
                    this.classList.remove('border-emerald-500', 'border-red-400', 'border-amber-400');
                    this.classList.add('border-slate-300');
                    contactValidationMsgEl.firstElementChild.textContent = 'Format: 09XX-XXX-XXXX (11 digits)';
                    contactValidationMsgEl.firstElementChild.className = 'text-slate-400 font-semibold';
                } else if (digits.length === 11) {
                    if (digits.startsWith('09') || digits.startsWith('08')) {
                        this.classList.remove('border-slate-300', 'border-red-400', 'border-amber-400');
                        this.classList.add('border-emerald-500');
                        contactValidationMsgEl.firstElementChild.textContent = '✓ Valid Philippine Mobile Number';
                        contactValidationMsgEl.firstElementChild.className = 'text-emerald-600 font-bold';
                    } else {
                        this.classList.remove('border-slate-300', 'border-emerald-500', 'border-amber-400');
                        this.classList.add('border-red-400');
                        contactValidationMsgEl.firstElementChild.textContent = '⚠ Must start with 09 (e.g. 0917-123-4567)';
                        contactValidationMsgEl.firstElementChild.className = 'text-red-500 font-bold';
                    }
                } else {
                    this.classList.remove('border-slate-300', 'border-emerald-500', 'border-red-400');
                    this.classList.add('border-amber-400');
                    contactValidationMsgEl.firstElementChild.textContent = `Enter ${11 - digits.length} more digit${11 - digits.length > 1 ? 's' : ''}`;
                    contactValidationMsgEl.firstElementChild.className = 'text-amber-600 font-semibold';
                }
            });
        }

        window.addEventListener('keydown', (e) => {
            const isCounterModalOpen = !document.getElementById('counterTypeModal').classList.contains('hidden');
            if (isCounterModalOpen) {
                if (e.key === 'Escape') {
                    closeCounterTypeModal();
                } else if (e.key === '1') {
                    submitTicketWithLane('PA');
                } else if (e.key === '2') {
                    submitTicketWithLane('CASH');
                }
                return;
            }

            const isEditOpen = !document.getElementById('editWaitingModal').classList.contains('hidden');
            if (isEditOpen) {
                if (e.key === 'Escape') {
                    closeEditWaitingModal();
                }
                return;
            }

            const isModalOpen = !document.getElementById('ticketModal').classList.contains('hidden');
            if (isModalOpen) {
                if (e.key === 'p' || e.key === 'P') {
                    printCurrentTicket();
                } else if (e.key === 'Escape' || e.key === 'Enter') {
                    e.preventDefault();
                    closeModal();
                }
            }
        });
    </script>
</body>
</html>
