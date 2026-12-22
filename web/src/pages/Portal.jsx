import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'

function OfficerTag({ id, name, tone }) {
  if (name) {
    return (
      <div className={`mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold ${tone}`}>
        <span>👤 Officer:</span>
        <span className="font-black text-slate-900">{name}</span>
      </div>
    )
  }
  return (
    <div className={`mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold ${tone}`}>
      <span>👤 Officer:</span>
      <span className="text-slate-400 font-normal">Click to sign in</span>
    </div>
  )
}

export default function Portal() {
  const [state, setState] = useState({ waiting_count: 0, served_count: 0, officers: {} })

  useEffect(() => {
    let stopped = false
    const load = async () => {
      const r = await api.getPortalState()
      if (!stopped && r.success) setState(r)
    }
    load()
    const timer = setInterval(load, 10000)
    return () => {
      stopped = true
      clearInterval(timer)
    }
  }, [])

  const officers = state.officers || {}
  const officer = (id) => officers[String(id)] || ''
  const serverUrl = `${window.location.origin}/`

  return (
    <div className="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

      {/* Tricolor Flag Line at top of page */}
      <div className="tricolor-stripe"></div>

      {/* Official Flat Header */}
      <header className="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
        <div className="max-w-7xl mx-auto px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">

          {/* Logos & Title */}
          <div className="flex items-center space-x-4">
            <div className="flex items-center space-x-3">
              <img src="/assets/images/BP-LOGO.png" alt="Bagong Pilipinas" className="h-12 w-auto object-contain" />
              <img src="/assets/images/owwa-logo.png" alt="OWWA Logo" className="h-12 w-auto object-contain" />
            </div>
            <div className="border-l-2 border-slate-200 pl-4">
              <div className="text-[11px] font-black uppercase tracking-wider text-red-600">Republic of the Philippines</div>
              <h1 className="text-base md:text-lg font-black tracking-tight text-slate-900">
                OVERSEAS WORKERS WELFARE ADMINISTRATION
              </h1>
              <div className="flex items-center gap-2 mt-0.5">
                <span className="text-xs font-black text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">PACD</span>
                <span className="text-slate-300">•</span>
                <span className="text-xs font-black text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded border border-amber-200 flex items-center gap-1">
                  <span>☕</span> MIGRANT&apos;S BREW
                </span>
                <span className="text-slate-300">•</span>
                <span className="text-[10px] px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 font-extrabold uppercase tracking-wider">
                  Alagang OWWA
                </span>
              </div>
            </div>
          </div>

          {/* Header Controls */}
          <div className="flex items-center gap-2.5">
            <Link to="/admin" className="flex items-center gap-1.5 text-xs bg-slate-900 hover:bg-slate-800 text-white font-bold px-3.5 py-2 rounded-xl transition shadow-xs">
              <span>🔒</span>
              <span>Admin Portal</span>
            </Link>
            <div className="hidden sm:flex items-center gap-2 text-xs bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-300 text-slate-700 font-medium">
              <span className="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
              <span>Server:</span>
              <span className="font-mono text-blue-700 font-black select-all">{serverUrl}</span>
            </div>
          </div>
        </div>
      </header>

      {/* Main Content */}
      <main className="max-w-6xl mx-auto px-6 py-10 w-full my-auto">

        {/* Title & Live Status */}
        <div className="text-center mb-10">
          {/* Migrant's Brew Callout Banner */}
          <div className="inline-flex items-center gap-2.5 px-4 py-2 rounded-full flat-brew-badge text-xs font-bold mb-4 shadow-sm">
            <span className="text-base">☕</span>
            <span>Enjoy complimentary coffee &amp; refreshments at <b>Migrant&apos;s Brew</b> while waiting for your ticket at PACD!</span>
          </div>

          <h2 className="text-3xl md:text-4xl font-black tracking-tight text-slate-900 mt-1 mb-2">
            <span className="text-blue-700">PACD</span> Client Assistance <span className="text-red-600">Terminal</span>
          </h2>
          <p className="text-slate-600 max-w-xl mx-auto text-sm md:text-base font-medium">
            Select the appropriate terminal for your station or office display.
          </p>

          {/* Live Status Pills (Flat White, Blue & Red) */}
          <div className="flex items-center justify-center gap-4 mt-6">
            {/* Waiting Pill (Blue) */}
            <div className="flex items-center gap-3 px-6 py-3 rounded-2xl bg-white border-2 border-blue-600 shadow-sm">
              <span className="font-black text-3xl text-blue-700">{state.waiting_count ?? 0}</span>
              <div className="text-left leading-tight">
                <span className="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Currently</span>
                <span className="text-xs font-black uppercase text-blue-900">Waiting at PACD</span>
              </div>
            </div>
            {/* Served Pill (Red) */}
            <div className="flex items-center gap-3 px-6 py-3 rounded-2xl bg-white border-2 border-red-600 shadow-sm">
              <span className="font-black text-3xl text-red-600">{state.served_count ?? 0}</span>
              <div className="text-left leading-tight">
                <span className="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Today</span>
                <span className="text-xs font-black uppercase text-red-900">Clients Served</span>
              </div>
            </div>
          </div>
        </div>

        {/* Terminal Cards Grid (Flat Light UI) */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

          {/* 1. Guard Kiosk (PACD Entrance) */}
          <Link to="/guard" className="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-slate-200 hover:border-blue-600">
            <div>
              <div className="w-12 h-12 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-700 text-2xl mb-4 font-black">
                🛡️
              </div>
              <div className="text-xs font-black text-blue-700 uppercase tracking-wider mb-1">PACD Entrance / Guard</div>
              <h3 className="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">Guard Registration Kiosk</h3>
              <p className="text-slate-600 text-sm leading-relaxed">
                Register clients and issue queue tickets at the PACD entrance.
              </p>
            </div>
            <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-blue-700">
              <span>Open Kiosk</span>
              <span className="group-hover:translate-x-1.5 transition-transform">→</span>
            </div>
          </Link>

          {/* 2. Staff Counter 1 (ROYAL BLUE) */}
          <Link to="/staff/1" className="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-blue-600">
            <div>
              <div className="w-12 h-12 rounded-xl bg-blue-700 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                💻
              </div>
              <div className="text-xs font-black text-blue-700 uppercase tracking-wider mb-1">Serving Station 1</div>
              <h3 className="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">Counter 1 (Blue Station)</h3>
              <p className="text-slate-600 text-sm leading-relaxed">
                Staff 1 terminal with Call Next, Recall, and Complete Transaction controls.
              </p>
              <OfficerTag id={1} name={officer(1)} tone="bg-blue-50 border-blue-200 text-blue-900" />
            </div>
            <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-blue-700">
              <span>Open Counter 1</span>
              <span className="group-hover:translate-x-1.5 transition-transform">→</span>
            </div>
          </Link>

          {/* 3. Staff Counter 2 (PHILIPPINE RED) */}
          <Link to="/staff/2" className="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-red-600">
            <div>
              <div className="w-12 h-12 rounded-xl bg-red-600 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                💻
              </div>
              <div className="text-xs font-black text-red-600 uppercase tracking-wider mb-1">Serving Station 2</div>
              <h3 className="text-xl font-black text-slate-900 mb-2 group-hover:text-red-600 transition-colors">Counter 2 (Red Station)</h3>
              <p className="text-slate-600 text-sm leading-relaxed">
                Staff 2 terminal with atomic first-come, first-served queue assignment.
              </p>
              <OfficerTag id={2} name={officer(2)} tone="bg-red-50 border-red-200 text-red-900" />
            </div>
            <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-red-600">
              <span>Open Counter 2</span>
              <span className="group-hover:translate-x-1.5 transition-transform">→</span>
            </div>
          </Link>

          {/* 4. Staff Cash Counter (EMERALD GREEN) */}
          <Link to="/staff/3" className="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-emerald-600">
            <div>
              <div className="w-12 h-12 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                💵
              </div>
              <div className="text-xs font-black text-emerald-700 uppercase tracking-wider mb-1">Serving Station 3</div>
              <h3 className="text-xl font-black text-slate-900 mb-2 group-hover:text-emerald-700 transition-colors">Cash Counter (Cashier)</h3>
              <p className="text-slate-600 text-sm leading-relaxed">
                Cashier terminal for collections, payment verification, and check releases.
              </p>
              <OfficerTag id={3} name={officer(3)} tone="bg-emerald-50 border-emerald-200 text-emerald-900" />
            </div>
            <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-emerald-700">
              <span>Open Cash Counter</span>
              <span className="group-hover:translate-x-1.5 transition-transform">→</span>
            </div>
          </Link>

          {/* 5. TV Display Screen (Waiting Area & Migrant's Brew) */}
          <Link to="/display" className="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-slate-300 hover:border-slate-500">
            <div>
              <div className="w-12 h-12 rounded-xl bg-slate-900 text-white flex items-center justify-center text-2xl mb-4 font-black shadow-sm">
                📺
              </div>
              <div className="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 flex items-center gap-2">
                <span className="text-blue-700">PACD Waiting Area</span>
                <span>•</span>
                <span className="text-amber-800">☕ Migrant&apos;s Brew Lounge</span>
              </div>
              <h3 className="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">
                Now Serving TV Display Screen
              </h3>
              <p className="text-slate-600 text-sm leading-relaxed">
                High contrast 3-counter display with audio chime and automated voice announcements for Counter 1 (Blue), Counter 2 (Red), and Cash Counter.
              </p>
            </div>
            <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-900">
              <span>Launch TV Display</span>
              <span className="group-hover:translate-x-1.5 transition-transform">→</span>
            </div>
          </Link>

          {/* 5. Audit & Reports */}
          <Link to="/reports" className="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-slate-200 hover:border-slate-400">
            <div>
              <div className="w-12 h-12 rounded-xl bg-slate-100 border border-slate-300 text-slate-700 flex items-center justify-center text-2xl mb-4 font-black">
                ⏱️
              </div>
              <div className="text-xs font-black text-slate-600 uppercase tracking-wider mb-1">Queue Audit &amp; Timestamps</div>
              <h3 className="text-xl font-black text-slate-900 mb-2 group-hover:text-blue-700 transition-colors">Daily Queue Logs</h3>
              <p className="text-slate-600 text-sm leading-relaxed">
                Audit waiting times, counter service duration, and ticket timestamp logs.
              </p>
            </div>
            <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-700">
              <span>Open Queue Logs</span>
              <span className="group-hover:translate-x-1.5 transition-transform">→</span>
            </div>
          </Link>

          {/* 6. PSD Head Official PACD Monitoring & Statistical Reports */}
          <Link to="/psd-reports" className="group flat-card-interactive rounded-2xl p-6 flex flex-col justify-between border-2 border-emerald-600 md:col-span-2 lg:col-span-3 bg-gradient-to-r from-emerald-50/50 via-white to-blue-50/30">
            <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
              <div className="flex items-start gap-4">
                <div className="w-14 h-14 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-3xl font-black shadow-sm shrink-0">
                  🏛️
                </div>
                <div>
                  <div className="flex items-center gap-2 mb-1">
                    <span className="text-xs font-black text-emerald-800 uppercase tracking-wider">Programs and Services Division (PSD)</span>
                    <span className="text-[10px] font-black px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300">Official Matrix</span>
                    <span className="text-[10px] font-black px-2 py-0.5 rounded bg-blue-100 text-blue-800 border border-blue-300">Google Sheets Sync</span>
                  </div>
                  <h3 className="text-xl md:text-2xl font-black text-slate-900 group-hover:text-emerald-700 transition-colors">
                    PSD Head PACD Monitoring &amp; Statistical Reports
                  </h3>
                  <p className="text-slate-600 text-sm leading-relaxed max-w-3xl mt-1 font-medium">
                    Official OWWA Region 1 breakdown matrix: Educational Scholarships (SESP, SUP, EDSP), Social Protection (WAP, Balik-Pinas, Medplus), Repatriation, Membership Promotion, and Others. Includes <b>Daily, Weekly, Monthly, Quarterly, Semi-Annual, and Annual tallies</b> with 1-click Google Sheets sync.
                  </p>
                </div>
              </div>

              <div className="shrink-0 flex items-center gap-2 py-2.5 px-5 rounded-xl bg-emerald-700 group-hover:bg-emerald-800 text-white font-black text-sm shadow-sm transition">
                <span>Open PSD Matrix</span>
                <span className="group-hover:translate-x-1.5 transition-transform">→</span>
              </div>
            </div>
          </Link>

        </div>
      </main>

      {/* Footer */}
      <footer className="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500 font-medium">
        <p>Overseas Workers Welfare Administration (OWWA) • PACD &amp; Migrant&apos;s Brew Client Queuing System</p>
      </footer>
    </div>
  )
}
