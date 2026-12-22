<?php
// display.php - OWWA PACD & Migrant's Brew TV Display (English Flat UI)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OWWA PACD & Migrant's Brew • Now Serving</title>
    <script src="assets/js/tailwind.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/sound.js"></script>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen flex flex-col justify-between overflow-x-hidden selection:bg-blue-600 selection:text-white">

    <!-- Top Tricolor Flag Stripe -->
    <div class="tricolor-stripe"></div>

    <!-- Official Flat Header -->
    <header class="bg-white border-b-2 border-slate-200 px-8 py-3.5 flex items-center justify-between shadow-sm">
        
        <!-- Left: Official Logos and Header Details -->
        <div class="flex items-center space-x-5">
            <div class="flex items-center space-x-3">
                <img src="assets/images/BP-LOGO.png" alt="Bagong Pilipinas" class="h-16 w-auto object-contain">
                <img src="assets/images/owwa-logo.png" alt="OWWA Logo" class="h-16 w-auto object-contain">
            </div>

            <div class="border-l-2 border-slate-200 pl-5">
                <div class="text-[11px] font-black uppercase tracking-wider text-red-600">Republic of the Philippines</div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3">
                    OVERSEAS WORKERS WELFARE ADMINISTRATION
                </h1>
                <div class="flex items-center gap-3 mt-0.5">
                    <span class="text-xs font-black px-2.5 py-0.5 rounded bg-blue-700 text-white uppercase tracking-wider">
                        PACD
                    </span>
                    <span class="text-xs font-black px-3 py-0.5 rounded flat-brew-badge flex items-center gap-1.5 uppercase tracking-wider">
                        <span>☕</span> MIGRANT'S BREW LOUNGE
                    </span>
                    <span class="text-xs text-slate-600 font-bold tracking-wide">Public Assistance & Client Serving Queue</span>
                </div>
            </div>
        </div>

        <!-- Right: Actions & Large Digital Clock -->
        <div class="flex items-center gap-5">
            <!-- Audio Trigger Pill -->
            <button 
                id="audioToggleBtn" 
                onclick="toggleAudio()" 
                class="flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-50 border border-blue-300 text-blue-700 hover:bg-blue-100 transition text-xs font-black shadow-sm cursor-pointer"
            >
                <span id="audioIcon">🔈</span>
                <span id="audioText">Enable Audio Chime</span>
            </button>

            <!-- Fullscreen Button -->
            <button 
                onclick="toggleFullscreen()" 
                class="p-2.5 rounded-xl bg-slate-100 border border-slate-300 text-slate-700 hover:bg-slate-200 transition font-bold cursor-pointer"
                title="Toggle Fullscreen"
            >
                ⛶
            </button>

            <!-- Live Clock & Date -->
            <div class="text-right border-l-2 border-slate-200 pl-5">
                <div id="liveClock" class="font-mono text-3xl font-black text-slate-900 tracking-wider">--:--:--</div>
                <div id="liveDate" class="text-xs text-slate-500 font-bold">Loading date...</div>
            </div>
        </div>
    </header>

    <!-- Main Dual Counter Serving Display (Flat Light UI) -->
    <main class="max-w-7xl mx-auto px-6 py-6 w-full my-auto flex-1 flex flex-col justify-center">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
            
            <!-- ============================================== -->
            <!-- COUNTER 1 CARD: ROYAL BLUE STATION -->
            <!-- ============================================== -->
            <div 
                id="cardCounter1" 
                class="counter-card-1 overflow-hidden flex flex-col justify-between transition-all duration-300"
            >
                <!-- Top Solid Blue Banner -->
                <div class="bg-[#0038A8] text-white px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-3.5 h-3.5 rounded-full bg-white animate-ping"></span>
                        <h2 class="text-xl lg:text-2xl font-black tracking-wider uppercase">
                            COUNTER 1
                        </h2>
                    </div>
                    <span id="statusBadge1" class="text-xs uppercase tracking-widest font-black px-3 py-1 rounded bg-white text-[#0038A8]">
                        STANDBY
                    </span>
                </div>

                <!-- Center: Giant Number & Name (High Contrast) -->
                <div class="py-6 px-4 text-center flex-1 flex flex-col justify-center bg-white">
                    <span class="text-xs font-black uppercase tracking-widest text-slate-400 mb-1">TICKET NUMBER</span>
                    <div id="priorityTag1" class="hidden mx-auto mb-1 px-3 py-0.5 rounded-full bg-amber-100 text-amber-900 border-2 border-amber-400 text-xs font-black uppercase tracking-wider">★ PRIORITY</div>
                    <div id="ticketNum1" class="text-7xl lg:text-8xl font-black tracking-tight text-[#0038A8] leading-none py-2">
                        --
                    </div>
                    <div class="mt-4">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Client Name</span>
                        <div id="clientName1" class="text-2xl lg:text-3xl font-black uppercase tracking-wide text-slate-900 mt-1 truncate">
                            PLEASE WAIT
                        </div>
                    </div>
                </div>

                <!-- Bottom Status Indicator -->
                <div class="bg-blue-50 px-6 py-3 border-t-2 border-blue-100 flex items-center justify-between text-xs text-blue-900 font-bold">
                    <span id="callTime1">Status: Standby</span>
                    <span class="bg-[#0038A8] text-white px-2.5 py-0.5 rounded-md uppercase font-black tracking-wider text-[11px]">
                        🔵 BLUE STATION
                    </span>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- COUNTER 2 CARD: PHILIPPINE RED STATION -->
            <!-- ============================================== -->
            <div 
                id="cardCounter2" 
                class="counter-card-2 overflow-hidden flex flex-col justify-between transition-all duration-300"
            >
                <!-- Top Solid Red Banner -->
                <div class="bg-[#CE1126] text-white px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-3.5 h-3.5 rounded-full bg-white animate-ping"></span>
                        <h2 class="text-xl lg:text-2xl font-black tracking-wider uppercase">
                            COUNTER 2
                        </h2>
                    </div>
                    <span id="statusBadge2" class="text-xs uppercase tracking-widest font-black px-3 py-1 rounded bg-white text-[#CE1126]">
                        STANDBY
                    </span>
                </div>

                <!-- Center: Giant Number & Name (High Contrast) -->
                <div class="py-6 px-4 text-center flex-1 flex flex-col justify-center bg-white">
                    <span class="text-xs font-black uppercase tracking-widest text-slate-400 mb-1">TICKET NUMBER</span>
                    <div id="priorityTag2" class="hidden mx-auto mb-1 px-3 py-0.5 rounded-full bg-amber-100 text-amber-900 border-2 border-amber-400 text-xs font-black uppercase tracking-wider">★ PRIORITY</div>
                    <div id="ticketNum2" class="text-7xl lg:text-8xl font-black tracking-tight text-[#CE1126] leading-none py-2">
                        --
                    </div>
                    <div class="mt-4">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Client Name</span>
                        <div id="clientName2" class="text-2xl lg:text-3xl font-black uppercase tracking-wide text-slate-900 mt-1 truncate">
                            PLEASE WAIT
                        </div>
                    </div>
                </div>

                <!-- Bottom Status Indicator -->
                <div class="bg-red-50 px-6 py-3 border-t-2 border-red-100 flex items-center justify-between text-xs text-red-900 font-bold">
                    <span id="callTime2">Status: Standby</span>
                    <span class="bg-[#CE1126] text-white px-2.5 py-0.5 rounded-md uppercase font-black tracking-wider text-[11px]">
                        🔴 RED STATION
                    </span>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- COUNTER 3 CARD: CASH COUNTER (EMERALD GREEN) -->
            <!-- ============================================== -->
            <div 
                id="cardCounter3" 
                class="counter-card-3 overflow-hidden flex flex-col justify-between transition-all duration-300"
            >
                <!-- Top Solid Emerald Banner -->
                <div class="bg-[#047857] text-white px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-3.5 h-3.5 rounded-full bg-white animate-ping"></span>
                        <h2 class="text-xl lg:text-2xl font-black tracking-wider uppercase">
                            CASH COUNTER
                        </h2>
                    </div>
                    <span id="statusBadge3" class="text-xs uppercase tracking-widest font-black px-3 py-1 rounded bg-white text-[#047857]">
                        STANDBY
                    </span>
                </div>

                <!-- Center: Giant Number & Name (High Contrast) -->
                <div class="py-6 px-4 text-center flex-1 flex flex-col justify-center bg-white">
                    <span class="text-xs font-black uppercase tracking-widest text-slate-400 mb-1">TICKET NUMBER</span>
                    <div id="priorityTag3" class="hidden mx-auto mb-1 px-3 py-0.5 rounded-full bg-amber-100 text-amber-900 border-2 border-amber-400 text-xs font-black uppercase tracking-wider">★ PRIORITY</div>
                    <div id="ticketNum3" class="text-7xl lg:text-8xl font-black tracking-tight text-[#047857] leading-none py-2">
                        --
                    </div>
                    <div class="mt-4">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Client Name</span>
                        <div id="clientName3" class="text-2xl lg:text-3xl font-black uppercase tracking-wide text-slate-900 mt-1 truncate">
                            PLEASE WAIT
                        </div>
                    </div>
                </div>

                <!-- Bottom Status Indicator -->
                <div class="bg-emerald-50 px-6 py-3 border-t-2 border-emerald-100 flex items-center justify-between text-xs text-emerald-900 font-bold">
                    <span id="callTime3">Status: Standby</span>
                    <span class="bg-[#047857] text-white px-2.5 py-0.5 rounded-md uppercase font-black tracking-wider text-[11px]">
                        💵 CASHIER STATION
                    </span>
                </div>
            </div>

        </div>

    </main>

    <!-- Bottom Upcoming Queue Strip & Ticker (Flat White) -->
    <footer class="bg-white border-t-2 border-slate-200">
        
        <!-- Next in line queue badges (Separated by PA & Cash, ordered 2P:1R) -->
        <div class="max-w-7xl mx-auto px-8 py-2.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1 min-w-0">
                <!-- PA Upcoming -->
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    <span class="text-[11px] font-black uppercase tracking-wider text-white bg-[#0038A8] px-2.5 py-1.5 rounded-lg whitespace-nowrap shrink-0">
                        🔵 PA NEXT:
                    </span>
                    <div id="upcomingPaStrip" class="flex items-center gap-2 overflow-x-auto py-0.5">
                        <span class="text-xs text-slate-400 font-medium whitespace-nowrap">None waiting</span>
                    </div>
                </div>

                <!-- Cash Upcoming -->
                <div class="flex items-center gap-2 lg:border-l-2 lg:border-slate-200 lg:pl-3 flex-1 min-w-0">
                    <span class="text-[11px] font-black uppercase tracking-wider text-white bg-[#047857] px-2.5 py-1.5 rounded-lg whitespace-nowrap shrink-0">
                        💵 CASH NEXT:
                    </span>
                    <div id="upcomingCashStrip" class="flex items-center gap-2 overflow-x-auto py-0.5">
                        <span class="text-xs text-slate-400 font-medium whitespace-nowrap">None waiting</span>
                    </div>
                </div>
            </div>

            <div class="hidden lg:flex items-center gap-2 whitespace-nowrap text-xs text-slate-700 font-bold shrink-0">
                <span>Served Today:</span>
                <span id="totalServedDisplay" class="font-black text-white bg-blue-700 px-3 py-1 rounded-full shadow-sm">0</span>
            </div>
        </div>

        <!-- Permanent Priority Lane Notice Bar -->
        <div class="bg-amber-50 border-t border-amber-200 px-8 py-1.5 text-center text-xs font-extrabold text-amber-900 flex items-center justify-center gap-2">
            <span>⭐</span>
            <span>PRIORITY LANE NOTICE: Persons with Disability (PWD), Senior Citizens, and Pregnant Women are prioritized in queue (2 Priority : 1 Regular).</span>
        </div>

        <!-- Marquee Ticker (Flat Navy Bar) -->
        <div class="bg-slate-900 py-2.5 overflow-hidden whitespace-nowrap text-xs font-bold text-white flex">
            <div class="animate-marquee flex gap-12 items-center">
                <span class="flex items-center gap-2 text-amber-300">☕ <b>MIGRANT'S BREW:</b> Welcome to PACD! Please enjoy complimentary brewed coffee and refreshments while waiting for your ticket number.</span>
                <span class="text-slate-500">•</span>
                <span class="text-amber-200">⭐ <b>PRIORITY LANE:</b> PWD, Senior Citizens, and Pregnant Women receive priority service within the same queue.</span>
                <span class="text-slate-500">•</span>
                <span class="text-blue-300">🔵 <b>COUNTER 1 (BLUE)</b> &amp; 🔴 <b>COUNTER 2 (RED)</b> serve PA Queue • 💵 <b>CASH COUNTER</b> serves Cash Queue only.</span>
                <span class="text-slate-500">•</span>
                <span class="text-slate-200">🤝 <b>PACD (Public Assistance and Complaints Desk):</b> Dedicated to providing prompt, courteous, and compassionate public service.</span>
            </div>
        </div>

    </footer>

    <script>
        let lastEventId = null;
        let isAudioReady = false;

        function toggleAudio() {
            const ok = window.queueAudio.enableAudio();
            if (ok) {
                isAudioReady = true;
                document.getElementById('audioToggleBtn').className = "flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-black shadow-sm cursor-pointer";
                document.getElementById('audioIcon').textContent = "🔊";
                document.getElementById('audioText').textContent = "Audio Chime Active";
                window.queueAudio.playChime();
            }
        }

        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(err => alert(err.message));
            } else {
                if (document.exitFullscreen) document.exitFullscreen();
            }
        }

        let isFetchingDisplay = false;
        async function fetchDisplayState() {
            if (isFetchingDisplay) return;
            isFetchingDisplay = true;
            try {
                const res = await fetch('api/queue.php?action=get_display_state');
                const data = await res.json();
                if (data.success) {
                    renderDisplay(data);
                    handleAnnouncements(data.latest_event);
                }
            } catch (err) {
                console.error('Display sync error:', err);
            } finally {
                isFetchingDisplay = false;
            }
        }

        function formatPriorityTag(type, note) {
            if (!type) return 'PRIORITY';
            if (type === 'SENIOR') return 'SENIOR CITIZEN';
            if (type === 'PREGNANT') return 'PREGNANT';
            if (type === 'OTHER') return note ? note.toUpperCase() : 'PRIORITY';
            return type;
        }

        function renderCounterCard(slotNum, cData, activeBadgeClass, standbyBadgeClass) {
            const badge = document.getElementById(`statusBadge${slotNum}`);
            const prioTag = document.getElementById(`priorityTag${slotNum}`);
            if (cData && cData.ticket_num) {
                document.getElementById(`ticketNum${slotNum}`).textContent = String(cData.ticket_num).padStart(2, '0');
                document.getElementById(`clientName${slotNum}`).textContent = cData.full_name || cData.first_name;
                badge.textContent = 'SERVING NOW';
                badge.className = activeBadgeClass;
                document.getElementById(`callTime${slotNum}`).textContent = `Called: ${cData.called_at ? cData.called_at.split(' ')[1].split('.')[0] : 'Just now'}`;

                if (prioTag) {
                    if (Number(cData.is_priority) === 1) {
                        prioTag.textContent = `★ PRIORITY – ${formatPriorityTag(cData.priority_type, cData.priority_note)}`;
                        prioTag.classList.remove('hidden');
                    } else {
                        prioTag.classList.add('hidden');
                    }
                }
            } else {
                document.getElementById(`ticketNum${slotNum}`).textContent = '--';
                document.getElementById(`clientName${slotNum}`).textContent = 'PLEASE WAIT';
                badge.textContent = 'STANDBY';
                badge.className = standbyBadgeClass;
                document.getElementById(`callTime${slotNum}`).textContent = 'Status: Standby';
                if (prioTag) prioTag.classList.add('hidden');
            }
        }

        function renderUpcomingLane(containerId, items, numBgClass) {
            const strip = document.getElementById(containerId);
            if (!strip) return;
            if (items && items.length > 0) {
                strip.innerHTML = items.map(u => {
                    const isPrio = Number(u.is_priority) === 1;
                    const pillCls = isPrio
                        ? 'bg-amber-50 border-amber-400'
                        : 'bg-slate-100 border-slate-300';
                    const badgeCls = isPrio ? 'bg-amber-500' : numBgClass;
                    const prioHtml = isPrio
                        ? `<span class="text-[10px] font-black text-amber-900 bg-amber-200 px-1.5 py-0.5 rounded">★ PRIORITY</span>`
                        : '';
                    return `
                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg border ${pillCls} text-xs whitespace-nowrap shrink-0">
                            <span class="font-black text-white ${badgeCls} px-2 py-0.5 rounded text-[11px]">#${String(u.ticket_num).padStart(2, '0')}</span>
                            <span class="font-black text-slate-800 uppercase">${escapeHtml(u.first_name)}</span>
                            ${prioHtml}
                        </div>
                    `;
                }).join('');
            } else {
                strip.innerHTML = `<span class="text-xs text-slate-400 font-medium whitespace-nowrap">None waiting</span>`;
            }
        }

        function renderDisplay(data) {
            document.getElementById('liveClock').textContent = data.server_time;
            document.getElementById('liveDate').textContent = data.server_date;
            document.getElementById('totalServedDisplay').textContent = data.total_served;

            renderCounterCard(
                1,
                data.counter1,
                'text-xs uppercase tracking-widest font-black px-3.5 py-1 rounded bg-white text-[#0038A8]',
                'text-xs uppercase tracking-widest font-bold px-3.5 py-1 rounded bg-blue-900 text-white'
            );
            renderCounterCard(
                2,
                data.counter2,
                'text-xs uppercase tracking-widest font-black px-3 py-1 rounded bg-white text-[#CE1126]',
                'text-xs uppercase tracking-widest font-bold px-3 py-1 rounded bg-red-950 text-white'
            );
            renderCounterCard(
                3,
                data.counter3,
                'text-xs uppercase tracking-widest font-black px-3 py-1 rounded bg-white text-[#047857]',
                'text-xs uppercase tracking-widest font-bold px-3 py-1 rounded bg-emerald-950 text-white'
            );

            renderUpcomingLane('upcomingPaStrip', data.upcoming_pa || [], 'bg-[#0038A8]');
            renderUpcomingLane('upcomingCashStrip', data.upcoming_cash || [], 'bg-[#047857]');
        }

        function handleAnnouncements(latestEvent) {
            if (!latestEvent) return;

            if (lastEventId === null) {
                lastEventId = latestEvent.id;
                return;
            }

            if (latestEvent.id > lastEventId) {
                lastEventId = latestEvent.id;

                // Ignore system reset events from audio announcements
                if (latestEvent.event_type === 'reset' || Number(latestEvent.ticket_num) <= 0) {
                    return;
                }

                const counterId = latestEvent.counter_id;
                const card = document.getElementById(`cardCounter${counterId}`);

                if (card) {
                    const pulseClass = (Number(counterId) === 1) ? 'pulse-highlight-blue' : (Number(counterId) === 2 ? 'pulse-highlight-red' : 'pulse-highlight-green');
                    card.classList.add(pulseClass);
                    setTimeout(() => {
                        card.classList.remove(pulseClass);
                    }, 4000);
                }

                window.queueAudio.announce(
                    latestEvent.ticket_num,
                    latestEvent.first_name,
                    counterId,
                    Number(latestEvent.is_priority) === 1,
                    latestEvent.priority_type || ''
                );
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        fetchDisplayState();
        setInterval(fetchDisplayState, 2500);
    </script>
</body>
</html>
