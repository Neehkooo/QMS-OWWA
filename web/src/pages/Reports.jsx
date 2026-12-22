import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { todayISO, pad2, pad3 } from '../lib/format'
import { toCsv, downloadFile } from '../lib/csv'

function durationToMins(text) {
  if (!text || text === '—') return ''
  const m = String(text).match(/(\d+)m\s+(\d+)s/)
  if (!m) return ''
  return (((Number(m[1]) * 60) + Number(m[2])) / 60).toFixed(1)
}

function statusBadge(status) {
  if (status === 'completed') return 'px-2.5 py-0.5 rounded text-xs font-black bg-emerald-100 text-emerald-800 border border-emerald-300'
  if (status === 'serving') return 'px-2.5 py-0.5 rounded text-xs font-black bg-blue-100 text-blue-800 border border-blue-300'
  if (status === 'waiting') return 'px-2.5 py-0.5 rounded text-xs font-black bg-amber-100 text-amber-800 border border-amber-300'
  return 'px-2.5 py-0.5 rounded text-xs font-black bg-red-100 text-red-800 border border-red-300'
}

function statusLabel(status) {
  if (status === 'completed') return 'Completed'
  if (status === 'serving') return 'Serving'
  if (status === 'waiting') return 'Waiting'
  return 'Cancelled'
}

export default function Reports() {
  const today = todayISO()
  const [dateFrom, setDateFrom] = useState(today)
  const [dateTo, setDateTo] = useState(today)
  const [filterCounter, setFilterCounter] = useState('')
  const [filterStatus, setFilterStatus] = useState('')
  const [stats, setStats] = useState(null)
  const [logs, setLogs] = useState([])
  const [applied, setApplied] = useState({ from: today, to: today, counter: '', status: '' })

  async function loadReports(filters = applied) {
    const r = await api.getAuditReports({
      date_from: filters.from,
      date_to: filters.to,
      counter_id: filters.counter,
      status: filters.status,
    })
    if (r.success) {
      setStats(r.stats)
      setLogs(r.logs || [])
    }
  }

  useEffect(() => {
    loadReports(applied)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  function applyFilters() {
    const next = { from: dateFrom, to: dateTo, counter: filterCounter, status: filterStatus }
    setApplied(next)
    loadReports(next)
  }

  function resetFilters() {
    setDateFrom(today)
    setDateTo(today)
    setFilterCounter('')
    setFilterStatus('')
    const next = { from: today, to: today, counter: '', status: '' }
    setApplied(next)
    loadReports(next)
  }

  function exportCsv() {
    const rows = [[
      'Log ID', 'Date', 'Ticket #', 'Client First Name', 'Counter', 'Companions',
      'Status', 'Times Called', 'Issued Time', 'Called Time', 'Completed Time',
      'Wait Duration (mins)', 'Service Duration (mins)',
    ]]
    const sorted = [...logs].sort((a, b) => a.id - b.id)
    for (const l of sorted) {
      rows.push([
        l.id, l.queue_date, pad3(l.ticket_num), l.first_name, l.counter_id === '—' ? 'N/A' : l.counter_id,
        l.companion_count, String(l.status).toUpperCase(), l.called_count,
        l.queue_date ? `${l.queue_date} ${l.created_time}` : '',
        l.called_time === '—' ? '' : `${l.queue_date} ${l.called_time}`,
        l.completed_time === '—' ? '' : `${l.queue_date} ${l.completed_time}`,
        durationToMins(l.wait_duration), durationToMins(l.serve_duration),
      ])
    }
    downloadFile(`QMS_Audit_${applied.from}_to_${applied.to}.csv`, toCsv(rows))
  }

  const s = stats || {}
  const inputCls = 'bg-white border-2 border-slate-300 text-slate-900 font-bold rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-blue-700'

  return (
    <div className="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

      {/* Top Tricolor Flag Stripe */}
      <div className="tricolor-stripe"></div>

      {/* Official Flat Header */}
      <header className="bg-white border-b border-slate-200 px-6 py-3.5 flex items-center justify-between shadow-sm">
        <div className="flex items-center space-x-4">
          <Link to="/" className="w-10 h-10 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-200 font-bold transition">
            ←
          </Link>
          <div className="flex items-center space-x-3">
            <img src="/assets/images/owwa-logo.png" alt="OWWA Logo" className="h-11 w-auto object-contain" />
            <div className="border-l-2 border-slate-200 pl-3">
              <h1 className="text-base font-black text-slate-900 flex items-center gap-2">
                OWWA PACD Audit &amp; Daily Logs <span className="text-[10px] font-black px-2 py-0.5 rounded bg-blue-700 text-white">PACD</span>
                <span className="text-[10px] font-black px-2 py-0.5 rounded flat-brew-badge">☕ Migrant&apos;s Brew</span>
              </h1>
              <p className="text-xs text-slate-500 font-semibold">Client Attendance &amp; Service Duration Auditing</p>
            </div>
          </div>
        </div>

        <div className="flex items-center gap-3">
          <Link to="/psd-reports" className="py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition flex items-center gap-2 shadow-sm">
            <span>🏛️</span>
            <span>PSD Head Matrix Reports</span>
          </Link>
          <button onClick={exportCsv} className="py-2.5 px-4 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-black transition flex items-center gap-2 shadow-sm cursor-pointer">
            <span>📥</span>
            <span>Export CSV / Excel</span>
          </button>
          <button onClick={() => window.print()} className="py-2.5 px-4 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold transition flex items-center gap-2 cursor-pointer shadow-sm">
            <span>🖨️</span>
            <span>Print Report</span>
          </button>
        </div>
      </header>

      {/* Main Content (Flat Light UI) */}
      <main className="max-w-7xl mx-auto px-6 py-8 w-full flex-1">

        {/* Summary Stat Cards */}
        <div className="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3.5 mb-8">

          <div className="flat-card rounded-2xl p-5 border-2 border-slate-200">
            <span className="text-xs uppercase font-black text-slate-400 tracking-wider">Total Queued</span>
            <div id="statTotalQueued" className="text-3xl font-black text-slate-900 mt-1">{s.total_queued ?? 0}</div>
            <span className="text-[11px] text-slate-500 font-medium">Tickets issued</span>
          </div>

          <div className="flat-card rounded-2xl p-5 border-2 border-slate-200">
            <span className="text-xs uppercase font-black text-slate-400 tracking-wider">Total Served</span>
            <div id="statTotalCompleted" className="text-3xl font-black text-emerald-600 mt-1">{s.total_completed ?? 0}</div>
            <span className="text-[11px] text-emerald-700 font-bold">Completed clients</span>
          </div>

          <div className="flat-card rounded-2xl p-5 border-2 border-blue-600 bg-blue-50/50">
            <span className="text-xs uppercase font-black text-blue-700 tracking-wider">🔵 Counter 1</span>
            <div id="statCounter1" className="text-3xl font-black text-blue-900 mt-1">{s.counter1_completed ?? 0}</div>
            <span className="text-[11px] text-blue-700 font-semibold">Blue Station</span>
          </div>

          <div className="flat-card rounded-2xl p-5 border-2 border-red-600 bg-red-50/50">
            <span className="text-xs uppercase font-black text-red-700 tracking-wider">🔴 Counter 2</span>
            <div id="statCounter2" className="text-3xl font-black text-red-900 mt-1">{s.counter2_completed ?? 0}</div>
            <span className="text-[11px] text-red-700 font-semibold">Red Station</span>
          </div>

          <div className="flat-card rounded-2xl p-5 border-2 border-emerald-600 bg-emerald-50/50">
            <span className="text-xs uppercase font-black text-emerald-700 tracking-wider">💵 Cash Counter</span>
            <div id="statCounter3" className="text-3xl font-black text-emerald-900 mt-1">{s.counter3_completed ?? 0}</div>
            <span className="text-[11px] text-emerald-700 font-semibold">Cashier Station</span>
          </div>

          <div className="flat-card rounded-2xl p-5 border-2 border-slate-200">
            <span className="text-xs uppercase font-black text-slate-400 tracking-wider">Avg Wait Time</span>
            <div id="statAvgWait" className="text-3xl font-black text-blue-700 mt-1">{s.avg_wait_mins ?? 0}m</div>
            <span className="text-[11px] text-slate-500 font-medium">Before called</span>
          </div>

          <div className="flat-card rounded-2xl p-5 border-2 border-slate-200">
            <span className="text-xs uppercase font-black text-slate-400 tracking-wider">No-Show / Cancel</span>
            <div id="statCancelled" className="text-3xl font-black text-red-600 mt-1">{s.total_cancelled ?? 0}</div>
            <span className="text-[11px] text-slate-500 font-medium">Unattended</span>
          </div>

        </div>

        {/* Filter Bar */}
        <div className="flat-card rounded-2xl p-6 border-2 border-slate-200 mb-8">
          <div className="flex flex-wrap items-end gap-4">

            <div>
              <label className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Date From</label>
              <input type="date" id="dateFrom" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} className={inputCls} />
            </div>

            <div>
              <label className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Date To</label>
              <input type="date" id="dateTo" value={dateTo} onChange={(e) => setDateTo(e.target.value)} className={inputCls} />
            </div>

            <div>
              <label className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Counter</label>
              <select id="filterCounter" value={filterCounter} onChange={(e) => setFilterCounter(e.target.value)} className={inputCls}>
                <option value="">All Counters</option>
                <option value="1">Counter 1 (Blue)</option>
                <option value="2">Counter 2 (Red)</option>
                <option value="3">Cash Counter (Cashier)</option>
              </select>
            </div>

            <div>
              <label className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">Status</label>
              <select id="filterStatus" value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)} className={inputCls}>
                <option value="">All Statuses</option>
                <option value="completed">Completed</option>
                <option value="serving">Serving</option>
                <option value="waiting">Waiting</option>
                <option value="cancelled">Cancelled (No-Show)</option>
              </select>
            </div>

            <div className="flex gap-2">
              <button onClick={applyFilters} className="py-2.5 px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-sm font-black transition cursor-pointer shadow-sm">
                Apply Filters
              </button>
              <button onClick={resetFilters} className="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-sm font-bold transition cursor-pointer">
                Reset
              </button>
            </div>

          </div>
        </div>

        {/* Audit Table */}
        <div className="flat-card rounded-2xl border-2 border-slate-200 overflow-hidden shadow-sm">
          <div className="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <h3 className="text-base font-black text-slate-900 flex items-center gap-2">
              <span>PACD Client Audit Logs</span>
              <span id="logCountBadge" className="text-xs px-2.5 py-0.5 rounded-full bg-blue-700 text-white font-bold">{logs.length} records</span>
            </h3>
            <span className="text-xs text-slate-500 font-medium">Exact timestamps and service durations recorded automatically.</span>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm text-slate-700">
              <thead className="bg-slate-100 text-xs uppercase tracking-wider text-slate-600 border-b border-slate-200">
                <tr>
                  <th className="py-3.5 px-4 font-black">Ticket #</th>
                  <th className="py-3.5 px-4 font-black">Client Name</th>
                  <th className="py-3.5 px-4 font-black">Counter</th>
                  <th className="py-3.5 px-4 font-black">Status</th>
                  <th className="py-3.5 px-4 font-black">Time Issued</th>
                  <th className="py-3.5 px-4 font-black">Time Called</th>
                  <th className="py-3.5 px-4 font-black">Time Completed</th>
                  <th className="py-3.5 px-4 font-black">Wait Time</th>
                  <th className="py-3.5 px-4 font-black">Service Duration</th>
                </tr>
              </thead>
              <tbody id="logsTableBody" className="divide-y divide-slate-200">
                {logs.length === 0 ? (
                  <tr>
                    <td colSpan={9} className="py-8 text-center text-slate-400 text-xs font-medium">No records found for the selected date/filter.</td>
                  </tr>
                ) : logs.map((row) => {
                  let counterColor = 'text-slate-700'
                  if (row.counter_id === 'Counter 1') counterColor = 'text-blue-700'
                  else if (row.counter_id === 'Counter 2') counterColor = 'text-red-600'
                  else if (row.counter_id === 'Cash Counter') counterColor = 'text-emerald-700'

                  const laneBadge = row.service_type === 'CASH'
                    ? <span className="ml-1.5 text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300 font-black">CASH</span>
                    : <span className="ml-1.5 text-[10px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 border border-blue-300 font-black">PA</span>

                  const prioBadge = Number(row.is_priority) === 1
                    ? <span className="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-400 font-black">★ {row.priority_type || 'PRIORITY'}</span>
                    : null

                  return (
                    <tr key={row.id} className="hover:bg-slate-50 transition">
                      <td className="py-3.5 px-4 font-mono font-black text-slate-900">#{pad2(row.ticket_num)}</td>
                      <td className="py-3.5 px-4 font-black text-slate-900 uppercase">{row.first_name}{laneBadge}{prioBadge}</td>
                      <td className={`py-3.5 px-4 font-black ${counterColor}`}>{row.counter_id}</td>
                      <td className="py-3.5 px-4"><span className={statusBadge(row.status)}>{statusLabel(row.status)}</span></td>
                      <td className="py-3.5 px-4 text-xs font-medium text-slate-500">{row.created_time}</td>
                      <td className="py-3.5 px-4 text-xs font-medium text-slate-500">{row.called_time}</td>
                      <td className="py-3.5 px-4 text-xs font-medium text-slate-500">{row.completed_time}</td>
                      <td className="py-3.5 px-4 text-xs font-mono font-bold text-blue-700">{row.wait_duration}</td>
                      <td className="py-3.5 px-4 text-xs font-mono font-bold text-emerald-700">{row.serve_duration}</td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        </div>

      </main>

      {/* Footer */}
      <footer className="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration (OWWA) • PACD &amp; Migrant&apos;s Brew Client Audit System
      </footer>
    </div>
  )
}
