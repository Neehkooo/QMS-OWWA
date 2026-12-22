import { useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { usePolling } from '../lib/usePolling'
import { pad2, priorityLabel, fmtTime, counterLabel } from '../lib/format'

function CounterCard({ counterId, ticket, accent }) {
  const serving = ticket && ticket.id
  return (
    <div className={`rounded-2xl border-2 ${serving ? accent : 'border-slate-200'} bg-white shadow-sm overflow-hidden`}>
      <div className={`px-4 py-2 text-white font-black text-sm uppercase tracking-wider ${serving ? 'bg-blue-800' : 'bg-slate-500'}`}>
        {counterLabel(counterId)}
      </div>
      <div className="p-4 text-center">
        <div className={`text-6xl md:text-7xl font-black leading-none ${serving ? 'text-blue-900' : 'text-slate-300'}`}>
          {serving ? pad2(ticket.ticket_num) : '--'}
        </div>
        <div className={`mt-2 text-base md:text-lg font-black truncate ${serving ? 'text-slate-900' : 'text-slate-400'}`}>
          {serving ? (ticket.full_name || ticket.first_name) : 'PLEASE WAIT'}
        </div>
        {serving && Number(ticket.is_priority) === 1 ? (
          <div className="inline-block mt-2 text-[11px] font-black bg-amber-400 text-amber-950 px-2 py-0.5 rounded">
            ★ PRIORITY – {priorityLabel(ticket.priority_type, ticket.priority_note)}
          </div>
        ) : null}
        <div className="mt-2 text-[11px] font-bold text-slate-500">
          {serving ? `Called: ${fmtTime(ticket.called_at)}` : 'Status: Standby'}
        </div>
      </div>
    </div>
  )
}

function UpcomingList({ title, items, color }) {
  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
      <div className={`text-[11px] font-black uppercase tracking-widest ${color}`}>{title}</div>
      {items && items.length > 0 ? (
        <div className="flex flex-wrap gap-2 mt-2">
          {items.map((t) => (
            <span key={t.id}
              className={`px-2.5 py-1 rounded-lg text-sm font-black border ${Number(t.is_priority) === 1 ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-slate-50 border-slate-200 text-slate-800'}`}>
              {pad2(t.ticket_num)}
            </span>
          ))}
        </div>
      ) : (
        <div className="text-xs text-slate-400 mt-2">No waiting tickets.</div>
      )}
    </div>
  )
}

export default function Display() {
  const [state, setState] = useState(null)
  const [audioOn, setAudioOn] = useState(false)
  const lastEventId = useRef(null)
  const firstLoad = useRef(true)

  async function load() {
    const r = await api.getDisplayState()
    if (!r.success) return
    setState(r)

    const ev = r.latest_event
    if (ev && ev.id !== lastEventId.current) {
      lastEventId.current = ev.id
      if (!firstLoad.current && audioOn && (ev.event_type === 'called' || ev.event_type === 'recalled')) {
        window.queueAudio?.announce(ev.ticket_num, ev.first_name, ev.counter_id,
          Number(ev.is_priority) === 1, ev.priority_type || '')
      }
    }
    firstLoad.current = false
  }
  usePolling(load, 2500, [audioOn])

  function enableAudio() {
    const ok = window.queueAudio?.enableAudio()
    setAudioOn(Boolean(ok))
    if (ok) window.queueAudio?.playChime()
  }

  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-blue-900 text-white no-print">
        <div className="max-w-7xl mx-auto px-4 py-2 flex items-center gap-3">
          <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-8 w-8 rounded-full bg-white p-1 object-contain" />
          <div className="flex-1 text-xs font-black uppercase tracking-widest text-blue-100">
            OWWA Region 1 · PACD &amp; Migrant&apos;s Brew · TV Display
          </div>
          <button onClick={enableAudio}
            className={`text-xs font-black px-3 py-1.5 rounded-lg ${audioOn ? 'bg-emerald-500 text-white' : 'bg-white text-blue-900'}`}>
            {audioOn ? '🔊 Audio Chime Active' : '🔇 Click to Enable Audio'}
          </button>
          <Link to="/" className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-1.5">Home</Link>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-4">
        <div className="flex flex-wrap items-end justify-between gap-3 mb-4">
          <div>
            <div className="text-xs font-black uppercase tracking-widest text-blue-700">Now Serving</div>
            <div className="text-2xl font-black text-slate-900">{state?.server_date || '—'}</div>
          </div>
          <div className="flex items-center gap-3">
            <div className="text-2xl font-black text-slate-900 tabular-nums">{state?.server_time || '--:--:--'}</div>
            <div className="bg-blue-700 text-white rounded-full px-3 py-1 text-sm font-black">
              Served today: {state?.total_served ?? 0}
            </div>
          </div>
        </div>

        <div className="grid gap-4 md:grid-cols-3">
          <CounterCard counterId={1} ticket={state?.counter1} accent="border-blue-600" />
          <CounterCard counterId={2} ticket={state?.counter2} accent="border-blue-600" />
          <CounterCard counterId={3} ticket={state?.counter3} accent="border-amber-500" />
        </div>

        <div className="grid gap-4 md:grid-cols-2 mt-4">
          <UpcomingList title="PA · Upcoming · Counter 1 & 2" items={state?.upcoming_pa} color="text-blue-700" />
          <UpcomingList title="Cash · Upcoming · Counter 3" items={state?.upcoming_cash} color="text-amber-700" />
        </div>
      </main>
    </div>
  )
}
