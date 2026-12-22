import { useEffect, useState } from 'react'
import { useParams, Link } from 'react-router-dom'
import { api } from '../lib/api'
import { usePolling } from '../lib/usePolling'
import { pad2, priorityLabel, fmtTime, counterLabel } from '../lib/format'

const inputCls =
  'w-full text-sm font-semibold border-2 border-slate-300 rounded-xl px-3 py-2.5 focus:border-blue-700 focus:outline-none bg-white'

function StaffPicker() {
  return (
    <div className="min-h-screen bg-slate-100 flex items-center justify-center p-4">
      <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 w-full max-w-md">
        <h1 className="font-black text-lg text-slate-900 mb-1">Choose this counter</h1>
        <p className="text-xs text-slate-500 mb-4">Open the screen for this station.</p>
        <div className="grid gap-3">
          {[1, 2, 3].map((id) => (
            <Link key={id} to={`/staff/${id}`}
              className="rounded-xl border-2 border-slate-200 hover:border-blue-500 px-4 py-3 font-black text-slate-900">
              {counterLabel(id)} <span className="text-xs font-bold text-slate-500">{id === 3 ? '· Cash lane' : '· PA lane'}</span>
            </Link>
          ))}
          <Link to="/" className="text-center text-xs font-bold text-blue-700 pt-2">Back to home</Link>
        </div>
      </div>
    </div>
  )
}

function CounterStation({ counterId }) {
  const [state, setState] = useState(null)
  const [notice, setNotice] = useState('')
  const [busy, setBusy] = useState('')
  const [officers, setOfficers] = useState([])
  const [checkInName, setCheckInName] = useState('')
  const [checkInError, setCheckInError] = useState('')
  const [catalog, setCatalog] = useState(null)
  const [showServices, setShowServices] = useState(false)
  const [picked, setPicked] = useState({})
  const [gender, setGender] = useState('Male')
  const [ofw, setOfw] = useState('Land-Based')
  const [remarks, setRemarks] = useState('')
  const [modalError, setModalError] = useState('')

  async function load() {
    const r = await api.getStaffState(counterId)
    if (r.success) setState(r)
  }
  usePolling(load, 2500, [counterId])

  async function loadOfficers() {
    const r = await api.getDutyOfficers()
    if (r.success) setOfficers(r.officers || [])
  }
  useEffect(() => { loadOfficers() }, [])

  const current = state?.current && state.current.id ? state.current : null
  const dutyOfficer = state?.duty_officer || ''
  const needCheckIn = Boolean(state) && !dutyOfficer

  async function checkIn() {
    setCheckInError('')
    const name = checkInName.trim()
    if (!name) {
      setCheckInError('Select or type your name to check in.')
      return
    }
    const r = await api.setDutyOfficer(counterId, name)
    if (r.success) {
      setCheckInName('')
      await load()
      loadOfficers()
    } else {
      setCheckInError(r.message || 'Could not save the duty officer.')
    }
  }

  async function callNext() {
    if (busy) return
    setBusy('call')
    setNotice('')
    window.queueAudio?.enableAudio()
    const r = await api.callNext(counterId)
    if (r.success) {
      window.queueAudio?.playChime()
      setNotice(`Now serving ticket #${pad2(r.data.ticket_num)} — ${r.data.first_name}`)
    } else {
      setNotice(r.message || 'Could not call the next client.')
    }
    setBusy('')
    load()
  }

  async function recall() {
    if (busy) return
    setBusy('recall')
    const r = await api.recall(counterId)
    if (r.success) {
      window.queueAudio?.playChime()
      setNotice(r.message || 'Recalled.')
    } else {
      setNotice(r.message || 'Could not recall.')
    }
    setBusy('')
    load()
  }

  async function cancelCurrent() {
    if (!current) return
    if (!window.confirm(`Mark ticket #${pad2(current.ticket_num)} (${current.first_name}) as No-Show / Cancelled?`)) return
    setBusy('cancel')
    const r = await api.cancel(counterId)
    setNotice(r.message || '')
    setBusy('')
    load()
  }

  async function openServices() {
    if (!current) {
      setNotice('No active client. Call the next client first.')
      return
    }
    setGender(current.gender === 'Female' ? 'Female' : 'Male')
    setOfw(current.ofw_category === 'Sea-Based' ? 'Sea-Based' : 'Land-Based')
    setPicked({})
    setRemarks('')
    setModalError('')
    setShowServices(true)
    if (!catalog) {
      const r = await api.getServiceCatalog()
      if (r.success) setCatalog(r)
      else setModalError(r.message || 'Could not load the service catalog.')
    }
  }

  function toggleService(item) {
    setPicked((p) => {
      const copy = { ...p }
      if (copy[item.id]) delete copy[item.id]
      else copy[item.id] = { ...item, action_type: 'Inquired' }
      return copy
    })
  }

  function setAction(id, action) {
    setPicked((p) => ({ ...p, [id]: { ...p[id], action_type: action } }))
  }

  async function submitServices() {
    setModalError('')
    const services = Object.values(picked).map((s) => ({
      service_id: s.id,
      service_category: s.category,
      service_name: s.service_name,
      action_type: s.action_type,
    }))
    setBusy('complete')
    const r = await api.completeWithServices({
      counter_id: counterId,
      queue_id: current?.id || 0,
      duty_officer: dutyOfficer || 'Duty Officer',
      remarks,
      gender,
      ofw_category: ofw,
      services,
    })
    setBusy('')
    if (r.success) {
      setShowServices(false)
      setNotice(r.message || 'Transaction completed.')
      load()
    } else {
      setModalError(r.message || 'Could not complete the transaction.')
    }
  }

  const grouped = catalog?.grouped || {}
  const pickedCount = Object.keys(picked).length

  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-blue-900 text-white">
        <div className="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center gap-3">
          <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-9 w-9 rounded-full bg-white p-1 object-contain" />
          <div className="flex-1">
            <div className="text-[10px] font-bold uppercase tracking-widest text-blue-200">OWWA Region 1 · PACD &amp; Migrant&apos;s Brew</div>
            <div className="font-black leading-tight">{counterLabel(counterId)}</div>
          </div>
          <div className="text-xs font-bold bg-amber-400 text-amber-950 rounded-lg px-3 py-1.5">
            👤 Duty Officer: {dutyOfficer || 'Not checked in'}
          </div>
          <button onClick={() => { setCheckInName(''); setCheckInError(''); setState({ ...state, duty_officer: '' }) }}
            className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-1.5">
            Change Officer
          </button>
          <Link to="/" className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-1.5">Home</Link>
        </div>
      </header>

      <main className="max-w-6xl mx-auto px-4 py-5 grid gap-5 lg:grid-cols-3">
        <section className="lg:col-span-2 space-y-4">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div className="flex items-center justify-between">
              <div className="text-[11px] font-black uppercase tracking-widest text-blue-700">Now Serving</div>
              {current && Number(current.is_priority) === 1 ? (
                <span className="text-[11px] font-black bg-amber-400 text-amber-950 px-2 py-1 rounded">
                  ★ PRIORITY · {priorityLabel(current.priority_type, current.priority_note)}
                </span>
              ) : null}
            </div>

            {current ? (
              <>
                <div className="flex items-end gap-4 mt-2">
                  <div className="text-6xl font-black text-blue-900 leading-none">{pad2(current.ticket_num)}</div>
                  <div className="pb-1">
                    <div className="text-lg font-black text-slate-900">{current.full_name || current.first_name}</div>
                    <div className="text-xs text-slate-500">
                      {current.gender} · {current.ofw_category}
                      {Number(current.companion_count) > 0 ? ` · ${current.companion_count} companion(s)` : ''}
                      {current.contact_num ? ` · ${current.contact_num}` : ''}
                    </div>
                  </div>
                </div>
                <div className="text-xs text-slate-500 mt-2">
                  Called at {fmtTime(current.called_at)} · Called {current.called_count} time(s)
                </div>
              </>
            ) : (
              <div className="py-6 text-center text-slate-500">
                <div className="text-3xl font-black text-slate-300">--</div>
                <div className="text-sm font-bold mt-1">No client at this station.</div>
                <div className="text-xs mt-1">
                  Click <b className="text-slate-800">Call Next Client</b> to call the next waiting client in line.
                </div>
              </div>
            )}
          </div>

          {notice ? (
            <div className="text-sm font-bold text-blue-900 bg-blue-50 border border-blue-200 rounded-xl px-3 py-2">{notice}</div>
          ) : null}

          <div className="grid gap-3 sm:grid-cols-2">
            <button onClick={callNext} disabled={Boolean(busy)}
              className="rounded-2xl bg-blue-700 text-white font-black py-4 px-4 hover:bg-blue-800 disabled:opacity-60 text-base">
              {busy === 'call' ? 'Calling...' : 'Call Next Client'}
            </button>
            <button onClick={recall} disabled={Boolean(busy) || !current}
              className="rounded-2xl bg-amber-500 text-amber-950 font-black py-4 px-4 hover:bg-amber-400 disabled:opacity-50 text-base">
              {busy === 'recall' ? 'Recalling...' : 'Recall / Ring Again'}
            </button>
            <button onClick={openServices} disabled={Boolean(busy) || !current}
              className="rounded-2xl bg-emerald-600 text-white font-black py-4 px-4 hover:bg-emerald-700 disabled:opacity-50 text-base">
              Record Services &amp; Complete
            </button>
            <button onClick={cancelCurrent} disabled={Boolean(busy) || !current}
              className="rounded-2xl bg-rose-600 text-white font-black py-4 px-4 hover:bg-rose-700 disabled:opacity-50 text-base">
              {busy === 'cancel' ? 'Saving...' : 'Mark as No-Show / Cancel'}
            </button>
          </div>
        </section>

        <aside className="space-y-4">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <div className="flex items-center justify-between">
              <h3 className="font-black text-slate-900">Upcoming in this lane</h3>
              <span className="text-xs font-black text-white bg-blue-700 rounded-full px-2.5 py-0.5">{state?.total_waiting ?? 0}</span>
            </div>
            {(state?.next_list || []).length === 0 ? (
              <div className="text-xs text-slate-400 py-4 text-center">No waiting tickets.</div>
            ) : (
              <ul className="mt-3 space-y-1.5">
                {(state?.next_list || []).map((t) => (
                  <li key={t.id} className="flex items-center gap-2 text-sm">
                    <span className="font-black text-blue-800 w-8">{pad2(t.ticket_num)}</span>
                    <span className="flex-1 truncate text-slate-700 font-semibold text-xs">{t.first_name}</span>
                    {Number(t.is_priority) === 1 ? <span className="text-[10px] font-black text-amber-700">★ {t.priority_type}</span> : null}
                  </li>
                ))}
              </ul>
            )}
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 text-center">
              <div className="text-2xl font-black text-slate-900">{state?.served_today ?? 0}</div>
              <div className="text-[10px] font-black uppercase tracking-wider text-slate-500">Served Today</div>
            </div>
            <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 text-center">
              <div className="text-2xl font-black text-slate-900">{state?.avg_service_mins ?? 0}<span className="text-xs font-bold text-slate-500">m</span></div>
              <div className="text-[10px] font-black uppercase tracking-wider text-slate-500">Avg Service</div>
            </div>
          </div>
        </aside>
      </main>

      {needCheckIn ? (
        <div className="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl">
            <h3 className="text-base font-black text-slate-900">Duty Officer Station Check-in</h3>
            <p className="text-xs text-slate-500 mt-1">{counterLabel(counterId)} · Enter your name to open this station.</p>
            <label className="block mt-4 text-xs font-black uppercase tracking-wider text-slate-700">
              Select Duty Officer <span className="text-red-500">*</span>
            </label>
            <input list="qms-officers" className={`${inputCls} mt-1.5`} placeholder="Type or pick a name"
              value={checkInName} onChange={(e) => setCheckInName(e.target.value)} />
            <datalist id="qms-officers">
              {officers.map((o) => <option key={o.id} value={o.name}>{o.designation || ''}</option>)}
            </datalist>
            {checkInError ? <div className="text-xs font-bold text-red-700 mt-2">{checkInError}</div> : null}
            <button onClick={checkIn} className="mt-4 w-full rounded-xl bg-blue-700 text-white font-black py-3 hover:bg-blue-800">
              Check In
            </button>
          </div>
        </div>
      ) : null}

      {showServices && current ? (
        <div className="fixed inset-0 z-50 bg-slate-900/60 flex items-start justify-center p-4 overflow-y-auto">
          <div className="bg-white rounded-2xl w-full max-w-3xl p-5 shadow-xl my-6">
            <div className="flex items-start justify-between gap-3">
              <div>
                <h3 className="text-base font-black text-slate-900">
                  Record PACD Services · Ticket #{pad2(current.ticket_num)} · {current.full_name || current.first_name}
                </h3>
                <p className="text-xs text-slate-500">Check all services given to this client, then complete the transaction.</p>
              </div>
              <button onClick={() => setShowServices(false)} className="text-slate-400 hover:text-slate-700 text-2xl leading-none">×</button>
            </div>

            <div className="grid gap-3 sm:grid-cols-2 mt-4">
              <label className="block">
                <span className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">Gender</span>
                <select className={inputCls} value={gender} onChange={(e) => setGender(e.target.value)}>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                </select>
              </label>
              <label className="block">
                <span className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">OFW Category</span>
                <select className={inputCls} value={ofw} onChange={(e) => setOfw(e.target.value)}>
                  <option value="Land-Based">Land-Based</option>
                  <option value="Sea-Based">Sea-Based</option>
                </select>
              </label>
            </div>

            <div className="mt-4 border border-slate-200 rounded-xl max-h-80 overflow-y-auto p-3">
              {Object.keys(grouped).length === 0 ? (
                <div className="text-xs text-slate-400 py-4 text-center">Loading services...</div>
              ) : (
                Object.entries(grouped).map(([category, items]) => (
                  <div key={category} className="mb-4 last:mb-0">
                    <div className="text-[11px] font-black uppercase tracking-wider text-blue-800 mb-1.5">{category}</div>
                    <div className="space-y-1">
                      {items.map((item) => {
                        const on = Boolean(picked[item.id])
                        return (
                          <div key={item.id} className={`flex items-center gap-2 rounded-lg px-2 py-1 ${on ? 'bg-emerald-50' : ''}`}>
                            <input type="checkbox" className="h-4 w-4" checked={on} onChange={() => toggleService(item)} />
                            <span className="flex-1 text-xs font-semibold text-slate-800">{item.service_name}</span>
                            {on ? (
                              <select className="text-[11px] font-bold border border-slate-300 rounded-lg px-1.5 py-1"
                                value={picked[item.id].action_type}
                                onChange={(e) => setAction(item.id, e.target.value)}>
                                <option value="Inquired">Inquired</option>
                                <option value="Offered">Offered</option>
                                <option value="Availed">Availed</option>
                              </select>
                            ) : null}
                          </div>
                        )
                      })}
                    </div>
                  </div>
                ))
              )}
            </div>

            <label className="block mt-4">
              <span className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">Remarks</span>
              <textarea rows={2} className={inputCls} value={remarks} onChange={(e) => setRemarks(e.target.value)}
                placeholder="Optional notes" />
            </label>

            {modalError ? (
              <div className="text-sm font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2 mt-3">{modalError}</div>
            ) : null}

            <div className="flex flex-wrap items-center justify-between gap-3 mt-4">
              <div className="text-xs font-bold text-slate-500">{pickedCount} service(s) selected</div>
              <div className="flex gap-2">
                <button onClick={() => setShowServices(false)}
                  className="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-700">Cancel</button>
                <button onClick={submitServices} disabled={Boolean(busy)}
                  className="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-black hover:bg-emerald-700 disabled:opacity-60">
                  {busy === 'complete' ? 'Saving...' : 'Complete Transaction'}
                </button>
              </div>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  )
}

export default function Staff() {
  const { counter } = useParams()
  const id = Number(counter)
  if (![1, 2, 3].includes(id)) return <StaffPicker />
  return <CounterStation counterId={id} />
}
