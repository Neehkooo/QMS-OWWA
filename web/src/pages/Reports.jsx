import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { todayISO, pad3, priorityLabel } from '../lib/format'
import { toCsv, downloadFile } from '../lib/csv'

const inputCls =
  'text-sm font-semibold border-2 border-slate-300 rounded-xl px-3 py-2 focus:border-blue-700 focus:outline-none bg-white'

function Stat({ label, value, tone = 'text-slate-900' }) {
  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
      <div className={`text-2xl font-black ${tone}`}>{value}</div>
      <div className="text-[10px] font-black uppercase tracking-wider text-slate-500 mt-0.5">{label}</div>
    </div>
  )
}

function durationToMins(text) {
  if (!text || text === '—') return ''
  const m = String(text).match(/(\d+)m\s+(\d+)s/)
  if (!m) return ''
  return (((Number(m[1]) * 60) + Number(m[2])) / 60).toFixed(1)
}

export default function Reports() {
  const [from, setFrom] = useState(todayISO())
  const [to, setTo] = useState(todayISO())
  const [counter, setCounter] = useState('')
  const [status, setStatus] = useState('')
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  async function load() {
    setLoading(true)
    setError('')
    const r = await api.getAuditReports({ date_from: from, date_to: to, counter_id: counter, status })
    setLoading(false)
    if (r.success) setData(r)
    else setError(r.message || 'Could not load the report.')
  }

  useEffect(() => { load() /* eslint-disable-next-line react-hooks/exhaustive-deps */ }, [])

  function exportCsv() {
    if (!data) return
    const rows = [[
      'Log ID', 'Date', 'Ticket #', 'Client First Name', 'Counter', 'Companions',
      'Status', 'Times Called', 'Issued Time', 'Called Time', 'Completed Time',
      'Wait Duration (mins)', 'Service Duration (mins)',
    ]]
    const sorted = [...data.logs].sort((a, b) => a.id - b.id)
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
    downloadFile(`QMS_Audit_${from}_to_${to}.csv`, toCsv(rows))
  }

  const s = data?.stats
  const logs = data?.logs || []

  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-blue-900 text-white no-print">
        <div className="max-w-7xl mx-auto px-4 py-3 flex items-center gap-3">
          <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-9 w-9 rounded-full bg-white p-1 object-contain" />
          <div className="flex-1">
            <div className="text-[10px] font-bold uppercase tracking-widest text-blue-200">OWWA Region 1 · PACD &amp; Migrant&apos;s Brew</div>
            <div className="font-black leading-tight">Audit Reports</div>
          </div>
          <Link to="/" className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-1.5">Home</Link>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-5 space-y-5">
        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-wrap items-end gap-3 no-print">
          <label className="block">
            <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Date From</span>
            <input type="date" className={inputCls} value={from} onChange={(e) => setFrom(e.target.value)} />
          </label>
          <label className="block">
            <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Date To</span>
            <input type="date" className={inputCls} value={to} onChange={(e) => setTo(e.target.value)} />
          </label>
          <label className="block">
            <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Counter</span>
            <select className={inputCls} value={counter} onChange={(e) => setCounter(e.target.value)}>
              <option value="">All counters</option>
              <option value="1">Counter 1</option>
              <option value="2">Counter 2</option>
              <option value="3">Cash Counter</option>
            </select>
          </label>
          <label className="block">
            <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Status</span>
            <select className={inputCls} value={status} onChange={(e) => setStatus(e.target.value)}>
              <option value="">All status</option>
              <option value="waiting">Waiting</option>
              <option value="serving">Serving</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </label>
          <button onClick={load} disabled={loading}
            className="px-4 py-2.5 rounded-xl bg-blue-700 text-white text-sm font-black hover:bg-blue-800 disabled:opacity-60">
            {loading ? 'Loading...' : 'Refresh Report'}
          </button>
          <button onClick={exportCsv} disabled={!data}
            className="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-black hover:bg-slate-800 disabled:opacity-50">
            Export CSV
          </button>
        </div>

        {error ? (
          <div className="text-sm font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2">{error}</div>
        ) : null}

        {s ? (
          <div className="grid gap-3 grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
            <Stat label="Total Queued" value={s.total_queued} />
            <Stat label="Completed" value={s.total_completed} tone="text-emerald-700" />
            <Stat label="Waiting" value={s.total_waiting} tone="text-blue-700" />
            <Stat label="Cancelled" value={s.total_cancelled} tone="text-rose-700" />
            <Stat label="Avg Wait" value={`${s.avg_wait_mins}m`} />
            <Stat label="Counter 1 Completed" value={s.counter1_completed} />
            <Stat label="Counter 2 Completed" value={s.counter2_completed} />
            <Stat label="Cash Counter Completed" value={s.counter3_completed} />
            <Stat label="Avg Service" value={`${s.avg_serve_mins}m`} />
            <Stat label="Rows Listed" value={logs.length} />
          </div>
        ) : null}

        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-xs">
              <thead className="bg-slate-100 text-slate-600">
                <tr>
                  {['Ticket #', 'Client', 'Counter', 'Lane', 'Comp.', 'Priority', 'Status', 'Called', 'Issued', 'Called At', 'Completed', 'Wait', 'Service'].map((h) => (
                    <th key={h} className="px-3 py-2.5 text-left font-black uppercase tracking-wider text-[10px] whitespace-nowrap">{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {logs.length === 0 ? (
                  <tr><td colSpan={13} className="px-3 py-8 text-center text-slate-400">No records for this filter.</td></tr>
                ) : logs.map((l) => (
                  <tr key={l.id} className="border-t border-slate-100">
                    <td className="px-3 py-2 font-black text-blue-800">{pad3(l.ticket_num)}</td>
                    <td className="px-3 py-2 font-bold text-slate-800 whitespace-nowrap">{l.first_name}</td>
                    <td className="px-3 py-2 whitespace-nowrap">{l.counter_id}</td>
                    <td className="px-3 py-2">{l.service_type}</td>
                    <td className="px-3 py-2">{l.companion_count}</td>
                    <td className="px-3 py-2 whitespace-nowrap">
                      {Number(l.is_priority) === 1 ? `★ ${priorityLabel(l.priority_type, l.priority_note)}` : '—'}
                    </td>
                    <td className="px-3 py-2">
                      <span className={`font-black uppercase text-[10px] px-1.5 py-0.5 rounded ${
                        l.status === 'completed' ? 'bg-emerald-100 text-emerald-800'
                        : l.status === 'serving' ? 'bg-blue-100 text-blue-800'
                        : l.status === 'cancelled' ? 'bg-rose-100 text-rose-800'
                        : 'bg-slate-100 text-slate-700'}`}>{l.status}</span>
                    </td>
                    <td className="px-3 py-2">{l.called_count}</td>
                    <td className="px-3 py-2 whitespace-nowrap">{l.created_time}</td>
                    <td className="px-3 py-2 whitespace-nowrap">{l.called_time}</td>
                    <td className="px-3 py-2 whitespace-nowrap">{l.completed_time}</td>
                    <td className="px-3 py-2 whitespace-nowrap">{l.wait_duration}</td>
                    <td className="px-3 py-2 whitespace-nowrap">{l.serve_duration}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  )
}
