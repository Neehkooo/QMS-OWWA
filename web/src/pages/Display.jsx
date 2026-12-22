import { useRef, useState } from 'react'
import { api } from '../lib/api'
import { usePolling } from '../lib/usePolling'
import { pad2 } from '../lib/format'

function formatPriorityTag(type, note) {
  if (!type) return 'PRIORITY'
  if (type === 'SENIOR') return 'SENIOR CITIZEN'
  if (type === 'PREGNANT') return 'PREGNANT'
  if (type === 'OTHER') return note ? String(note).toUpperCase() : 'PRIORITY'
  return type
}

function calledTime(value) {
  if (!value) return 'Just now'
  const m = String(value).match(/[T ](\d{2}):(\d{2})(?::(\d{2}))?/)
  return m ? `${m[1]}:${m[2]}:${m[3] || '00'}` : String(value)
}

const CARDS = [
  {
    id: 1,
    title: 'COUNTER 1',
    cardClass: 'counter-card-1',
    pulseClass: 'pulse-highlight-blue',
    bannerBg: 'bg-[#0038A8]',
    ticketText: 'text-[#0038A8]',
    activeBadge: 'text-xs uppercase tracking-widest font-black px-3.5 py-1 rounded bg-white text-[#0038A8]',
    standbyBadge: 'text-xs uppercase tracking-widest font-bold px-3.5 py-1 rounded bg-blue-900 text-white',
    bottom: 'bg-blue-50 border-blue-100 text-blue-900',
    stationBg: 'bg-[#0038A8]',
    stationLabel: '🔵 BLUE STATION',
  },
  {
    id: 2,
    title: 'COUNTER 2',
    cardClass: 'counter-card-2',
    pulseClass: 'pulse-highlight-red',
    bannerBg: 'bg-[#CE1126]',
    ticketText: 'text-[#CE1126]',
    activeBadge: 'text-xs uppercase tracking-widest font-black px-3 py-1 rounded bg-white text-[#CE1126]',
    standbyBadge: 'text-xs uppercase tracking-widest font-bold px-3 py-1 rounded bg-red-950 text-white',
    bottom: 'bg-red-50 border-red-100 text-red-900',
    stationBg: 'bg-[#CE1126]',
    stationLabel: '🔴 RED STATION',
  },
  {
    id: 3,
    title: 'CASH COUNTER',
    cardClass: 'counter-card-3',
    pulseClass: 'pulse-highlight-green',
    bannerBg: 'bg-[#047857]',
    ticketText: 'text-[#047857]',
    activeBadge: 'text-xs uppercase tracking-widest font-black px-3 py-1 rounded bg-white text-[#047857]',
    standbyBadge: 'text-xs uppercase tracking-widest font-bold px-3 py-1 rounded bg-emerald-950 text-white',
    bottom: 'bg-emerald-50 border-emerald-100 text-emerald-900',
    stationBg: 'bg-[#047857]',
    stationLabel: '💵 CASHIER STATION',
  },
]

function CounterCard({ cfg, data, pulsing }) {
  const active = Boolean(data && data.ticket_num)
  return (
    <div id={`cardCounter${cfg.id}`} className={`${cfg.cardClass} overflow-hidden flex flex-col justify-between transition-all duration-300 ${pulsing ? cfg.pulseClass : ''}`}>
      {/* Top Solid Banner */}
      <div className={`${cfg.bannerBg} text-white px-6 py-4 flex items-center justify-between`}>
        <div className="flex items-center gap-3">
          <span className="w-3.5 h-3.5 rounded-full bg-white animate-ping"></span>
          <h2 className="text-xl lg:text-2xl font-black tracking-wider uppercase">{cfg.title}</h2>
        </div>
        <span id={`statusBadge${cfg.id}`} className={active ? cfg.activeBadge : cfg.standbyBadge}>
          {active ? 'SERVING NOW' : 'STANDBY'}
        </span>
      </div>

      {/* Center: Giant Number & Name (High Contrast) */}
      <div className="py-6 px-4 text-center flex-1 flex flex-col justify-center bg-white">
        <span className="text-xs font-black uppercase tracking-widest text-slate-400 mb-1">TICKET NUMBER</span>
        {active && Number(data.is_priority) === 1 ? (
          <div id={`priorityTag${cfg.id}`} className="mx-auto mb-1 px-3 py-0.5 rounded-full bg-amber-100 text-amber-900 border-2 border-amber-400 text-xs font-black uppercase tracking-wider">
            ★ PRIORITY – {formatPriorityTag(data.priority_type, data.priority_note)}
          </div>
        ) : null}
        <div id={`ticketNum${cfg.id}`} className={`text-7xl lg:text-8xl font-black tracking-tight ${cfg.ticketText} leading-none py-2`}>
          {active ? pad2(data.ticket_num) : '--'}
        </div>
        <div className="mt-4">
          <span className="text-xs font-bold text-slate-400 uppercase tracking-widest">Client Name</span>
          <div id={`clientName${cfg.id}`} className="text-2xl lg:text-3xl font-black uppercase tracking-wide text-slate-900 mt-1 truncate">
            {active ? (data.full_name || data.first_name) : 'PLEASE WAIT'}
          </div>
        </div>
      </div>

      {/* Bottom Status Indicator */}
      <div className={`${cfg.bottom} px-6 py-3 border-t-2 flex items-center justify-between text-xs font-bold`}>
        <span id={`callTime${cfg.id}`}>{active ? `Called: ${calledTime(data.called_at)}` : 'Status: Standby'}</span>
        <span className={`${cfg.stationBg} text-white px-2.5 py-0.5 rounded-md uppercase font-black tracking-wider text-[11px]`}>
          {cfg.stationLabel}
        </span>
      </div>
    </div>
  )
}

function UpcomingStrip({ items, badgeBg }) {
  if (!items || items.length === 0) {
    return <span className="text-xs text-slate-400 font-medium whitespace-nowrap">None waiting</span>
  }
  return items.map((u) => {
    const isPrio = Number(u.is_priority) === 1
    const pillCls = isPrio ? 'bg-amber-50 border-amber-400' : 'bg-slate-100 border-slate-300'
    const badgeCls = isPrio ? 'bg-amber-500' : badgeBg
    return (
      <div key={u.id} className={`flex items-center gap-1.5 px-2.5 py-1 rounded-lg border ${pillCls} text-xs whitespace-nowrap shrink-0`}>
        <span className={`font-black text-white ${badgeCls} px-2 py-0.5 rounded text-[11px]`}>#{pad2(u.ticket_num)}</span>
        <span className="font-black text-slate-800 uppercase">{u.first_name}</span>
        {isPrio ? <span className="text-[10px] font-black text-amber-900 bg-amber-200 px-1.5 py-0.5 rounded">★ PRIORITY</span> : null}
      </div>
    )
  })
}

export default function Display() {
  const [state, setState] = useState(null)
  const [audioOn, setAudioOn] = useState(false)
  const [pulse, setPulse] = useState(0)
  const audioRef = useRef(false)
  const lastEventId = useRef(null)
  const pulseTimer = useRef(null)

  async function load() {
    const r = await api.getDisplayState()
    if (!r.success) return
    setState(r)

    const latest = r.latest_event
    if (!latest) return
    if (lastEventId.current === null) {
      lastEventId.current = latest.id
      return
    }
    if (latest.id > lastEventId.current) {
      lastEventId.current = latest.id
      // Ignore system reset events from audio announcements
      if (latest.event_type === 'reset' || Number(latest.ticket_num) <= 0) return

      setPulse(Number(latest.counter_id))
      clearTimeout(pulseTimer.current)
      pulseTimer.current = setTimeout(() => setPulse(0), 4000)

      if (audioRef.current) {
        window.queueAudio?.announce(
          latest.ticket_num,
          latest.first_name,
          latest.counter_id,
          Number(latest.is_priority) === 1,
          latest.priority_type || ''
        )
      }
    }
  }
  usePolling(load, 2500)

  function toggleAudio() {
    const ok = window.queueAudio?.enableAudio()
    if (ok) {
      audioRef.current = true
      setAudioOn(true)
      window.queueAudio.playChime()
    }
  }

  function toggleFullscreen() {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().catch((err) => alert(err.message))
    } else if (document.exitFullscreen) {
      document.exitFullscreen()
    }
  }

  return (
    <div className="bg-slate-100 text-slate-900 min-h-screen flex flex-col justify-between overflow-x-hidden selection:bg-blue-600 selection:text-white">

      {/* Top Tricolor Flag Stripe */}
      <div className="tricolor-stripe"></div>

      {/* Official Flat Header */}
      <header className="bg-white border-b-2 border-slate-200 px-8 py-3.5 flex items-center justify-between shadow-sm">

        {/* Left: Official Logos and Header Details */}
        <div className="flex items-center space-x-5">
          <div className="flex items-center space-x-3">
            <img src="/assets/images/BP-LOGO.png" alt="Bagong Pilipinas" className="h-16 w-auto object-contain" />
            <img src="/assets/images/owwa-logo.png" alt="OWWA Logo" className="h-16 w-auto object-contain" />
          </div>

          <div className="border-l-2 border-slate-200 pl-5">
            <div className="text-[11px] font-black uppercase tracking-wider text-red-600">Republic of the Philippines</div>
            <h1 className="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3">
              OVERSEAS WORKERS WELFARE ADMINISTRATION
            </h1>
            <div className="flex items-center gap-3 mt-0.5">
              <span className="text-xs font-black px-2.5 py-0.5 rounded bg-blue-700 text-white uppercase tracking-wider">
                PACD
              </span>
              <span className="text-xs font-black px-3 py-0.5 rounded flat-brew-badge flex items-center gap-1.5 uppercase tracking-wider">
                <span>☕</span> MIGRANT&apos;S BREW LOUNGE
              </span>
              <span className="text-xs text-slate-600 font-bold tracking-wide">Public Assistance &amp; Client Serving Queue</span>
            </div>
          </div>
        </div>

        {/* Right: Actions & Large Digital Clock */}
        <div className="flex items-center gap-5">
          {/* Audio Trigger Pill */}
          <button
            id="audioToggleBtn"
            onClick={toggleAudio}
            className={
              audioOn
                ? 'flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-black shadow-sm cursor-pointer'
                : 'flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-50 border border-blue-300 text-blue-700 hover:bg-blue-100 transition text-xs font-black shadow-sm cursor-pointer'
            }
          >
            <span id="audioIcon">{audioOn ? '🔊' : '🔈'}</span>
            <span id="audioText">{audioOn ? 'Audio Chime Active' : 'Enable Audio Chime'}</span>
          </button>

          {/* Fullscreen Button */}
          <button
            onClick={toggleFullscreen}
            className="p-2.5 rounded-xl bg-slate-100 border border-slate-300 text-slate-700 hover:bg-slate-200 transition font-bold cursor-pointer"
            title="Toggle Fullscreen"
          >
            ⛶
          </button>

          {/* Live Clock & Date */}
          <div className="text-right border-l-2 border-slate-200 pl-5">
            <div id="liveClock" className="font-mono text-3xl font-black text-slate-900 tracking-wider">{state?.server_time || '--:--:--'}</div>
            <div id="liveDate" className="text-xs text-slate-500 font-bold">{state?.server_date || 'Loading date...'}</div>
          </div>
        </div>
      </header>

      {/* Main Dual Counter Serving Display (Flat Light UI) */}
      <main className="max-w-7xl mx-auto px-6 py-6 w-full my-auto flex-1 flex flex-col justify-center">
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
          <CounterCard cfg={CARDS[0]} data={state?.counter1} pulsing={pulse === 1} />
          <CounterCard cfg={CARDS[1]} data={state?.counter2} pulsing={pulse === 2} />
          <CounterCard cfg={CARDS[2]} data={state?.counter3} pulsing={pulse === 3} />
        </div>
      </main>

      {/* Bottom Upcoming Queue Strip & Ticker (Flat White) */}
      <footer className="bg-white border-t-2 border-slate-200">

        {/* Next in line queue badges (Separated by PA & Cash, ordered 2P:1R) */}
        <div className="max-w-7xl mx-auto px-8 py-2.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 overflow-hidden">
          <div className="flex flex-col sm:flex-row sm:items-center gap-3 flex-1 min-w-0">
            {/* PA Upcoming */}
            <div className="flex items-center gap-2 flex-1 min-w-0">
              <span className="text-[11px] font-black uppercase tracking-wider text-white bg-[#0038A8] px-2.5 py-1.5 rounded-lg whitespace-nowrap shrink-0">
                🔵 PA NEXT:
              </span>
              <div id="upcomingPaStrip" className="flex items-center gap-2 overflow-x-auto py-0.5">
                <UpcomingStrip items={state?.upcoming_pa || []} badgeBg="bg-[#0038A8]" />
              </div>
            </div>

            {/* Cash Upcoming */}
            <div className="flex items-center gap-2 lg:border-l-2 lg:border-slate-200 lg:pl-3 flex-1 min-w-0">
              <span className="text-[11px] font-black uppercase tracking-wider text-white bg-[#047857] px-2.5 py-1.5 rounded-lg whitespace-nowrap shrink-0">
                💵 CASH NEXT:
              </span>
              <div id="upcomingCashStrip" className="flex items-center gap-2 overflow-x-auto py-0.5">
                <UpcomingStrip items={state?.upcoming_cash || []} badgeBg="bg-[#047857]" />
              </div>
            </div>
          </div>

          <div className="hidden lg:flex items-center gap-2 whitespace-nowrap text-xs text-slate-700 font-bold shrink-0">
            <span>Served Today:</span>
            <span id="totalServedDisplay" className="font-black text-white bg-blue-700 px-3 py-1 rounded-full shadow-sm">{state?.total_served ?? 0}</span>
          </div>
        </div>

        {/* Permanent Priority Lane Notice Bar */}
        <div className="bg-amber-50 border-t border-amber-200 px-8 py-1.5 text-center text-xs font-extrabold text-amber-900 flex items-center justify-center gap-2">
          <span>⭐</span>
          <span>PRIORITY LANE NOTICE: Persons with Disability (PWD), Senior Citizens, and Pregnant Women are prioritized in queue (2 Priority : 1 Regular).</span>
        </div>

        {/* Marquee Ticker (Flat Navy Bar) */}
        <div className="bg-slate-900 py-2.5 overflow-hidden whitespace-nowrap text-xs font-bold text-white flex">
          <div className="animate-marquee flex gap-12 items-center">
            <span className="flex items-center gap-2 text-amber-300">☕ <b>MIGRANT&apos;S BREW:</b> Welcome to PACD! Please enjoy complimentary brewed coffee and refreshments while waiting for your ticket number.</span>
            <span className="text-slate-500">•</span>
            <span className="text-amber-200">⭐ <b>PRIORITY LANE:</b> PWD, Senior Citizens, and Pregnant Women receive priority service within the same queue.</span>
            <span className="text-slate-500">•</span>
            <span className="text-blue-300">🔵 <b>COUNTER 1 (BLUE)</b> &amp; 🔴 <b>COUNTER 2 (RED)</b> serve PA Queue • 💵 <b>CASH COUNTER</b> serves Cash Queue only.</span>
            <span className="text-slate-500">•</span>
            <span className="text-slate-200">🤝 <b>PACD (Public Assistance and Complaints Desk):</b> Dedicated to providing prompt, courteous, and compassionate public service.</span>
          </div>
        </div>

      </footer>
    </div>
  )
}
