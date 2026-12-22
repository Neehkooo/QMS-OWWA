import { useEffect, useRef, useState } from 'react'
import { useParams, Link } from 'react-router-dom'
import { api } from '../lib/api'
import { usePolling } from '../lib/usePolling'
import { pad2, todayISO, parseLocalStamp } from '../lib/format'

const THEMES = {
  1: {
    name: 'Counter 1',
    badge_label: '🔵 BLUE STATION',
    badge_bg: 'bg-blue-100 text-blue-900 border-blue-300',
    banner_bg: 'bg-[#0038A8]',
    border_color: 'border-[#0038A8]',
    btn_bg: 'bg-[#0038A8] hover:bg-blue-800 text-white',
    station_label: 'Blue Station',
  },
  2: {
    name: 'Counter 2',
    badge_label: '🔴 RED STATION',
    badge_bg: 'bg-red-100 text-red-900 border-red-300',
    banner_bg: 'bg-[#CE1126]',
    border_color: 'border-[#CE1126]',
    btn_bg: 'bg-[#CE1126] hover:bg-red-800 text-white',
    station_label: 'Red Station',
  },
  3: {
    name: 'Cash Counter',
    badge_label: '💵 CASHIER STATION',
    badge_bg: 'bg-emerald-100 text-emerald-900 border-emerald-300',
    banner_bg: 'bg-[#047857]',
    border_color: 'border-[#047857]',
    btn_bg: 'bg-[#047857] hover:bg-emerald-800 text-white',
    station_label: 'Cashier Station',
  },
}

const CATEGORY_ICONS = {
  'EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM': '🎓',
  'SOCIAL PROTECTION AND WELFARE SERVICES': '🛡️',
  'REPATRIATION RELATED SERVICES': '✈️',
  'MEMBERSHIP PROMOTION': '💳',
  OTHERS: '📌',
}

function formatPriorityLabel(type, note) {
  if (!type) return 'PRIORITY'
  if (type === 'SENIOR') return 'SENIOR CITIZEN'
  if (type === 'PREGNANT') return 'PREGNANT WOMAN'
  if (type === 'OTHER') return note ? `OTHER (${note.toUpperCase()})` : 'PRIORITY (OTHER)'
  return type
}

function StaffPicker() {
  return (
    <div className="min-h-screen bg-slate-100 text-slate-800 flex flex-col">
      <div className="tricolor-stripe"></div>
      <header className="bg-white border-b border-slate-200 px-6 py-3.5">
        <h1 className="text-base font-black text-slate-900">OWWA PACD Staff Stations</h1>
      </header>
      <main className="max-w-md mx-auto w-full p-6">
        <div className="flat-card rounded-2xl p-6 border-2 border-slate-200">
          <p className="text-xs text-slate-500 font-semibold mb-4">Select the counter for this terminal:</p>
          <div className="space-y-3">
            {[1, 2, 3].map((id) => (
              <Link key={id} to={`/staff/${id}`}
                className="block rounded-xl border-2 border-slate-200 hover:border-blue-500 px-4 py-3 font-black text-slate-900">
                {THEMES[id].name} <span className="text-xs font-bold text-slate-500">— {THEMES[id].station_label}</span>
              </Link>
            ))}
            <Link to="/" className="block text-center text-xs font-bold text-blue-700 pt-2">← Back to Portal</Link>
          </div>
        </div>
      </main>
    </div>
  )
}

function CounterStation({ counterId }) {
  const theme = THEMES[counterId]
  const today = todayISO()

  const [state, setState] = useState(null)
  const [clock, setClock] = useState(new Date().toLocaleTimeString())
  const [officers, setOfficers] = useState([])
  const [localOfficer, setLocalOfficer] = useState(() => {
    const d = localStorage.getItem('owwa_duty_officer_date_' + counterId)
    return d === today ? localStorage.getItem('owwa_duty_officer_counter_' + counterId) || '' : ''
  })
  const [officerModal, setOfficerModal] = useState(false)
  const [officerInput, setOfficerInput] = useState('')
  const [officerSelect, setOfficerSelect] = useState('')
  const [busy, setBusy] = useState('')

  // Service modal
  const [showServices, setShowServices] = useState(false)
  const [catalog, setCatalog] = useState(null)
  const [searchQuery, setSearchQuery] = useState('')
  const [selectedServices, setSelectedServices] = useState({})
  const [modalGender, setModalGender] = useState('Male')
  const [modalOfw, setModalOfw] = useState('Land-Based')
  const [modalOfficer, setModalOfficer] = useState('')
  const [customRemarks, setCustomRemarks] = useState('')

  // Stopwatch
  const [timerText, setTimerText] = useState('00:00')
  const timerRef = useRef(null)
  const timerKeyRef = useRef(null)

  useEffect(() => {
    const t = setInterval(() => setClock(new Date().toLocaleTimeString()), 1000)
    return () => clearInterval(t)
  }, [])

  function getOfficerName() {
    const checkinDate = localStorage.getItem('owwa_duty_officer_date_' + counterId)
    const local = checkinDate === today ? localStorage.getItem('owwa_duty_officer_counter_' + counterId) || '' : ''
    return local || localOfficer || state?.duty_officer || ''
  }

  async function loadState() {
    const r = await api.getStaffState(counterId)
    if (!r.success) return
    setState(r)
    if (r.duty_officer) {
      const cur = getOfficerName()
      if (!cur || cur === 'Not Logged In') {
        setModalOfficer(r.duty_officer)
      }
    }
  }
  usePolling(loadState, 2500, [counterId])

  useEffect(() => {
    let alive = true
    api.getDutyOfficers().then((r) => {
      if (alive && r.success) setOfficers(r.officers || [])
    })
    return () => { alive = false }
  }, [])

  const current = state?.current && state.current.id ? state.current : null

  // Ask for the duty officer on first open when nobody is signed in yet.
  const autoPrompted = useRef(false)
  useEffect(() => {
    if (!state || autoPrompted.current) return
    autoPrompted.current = true
    if (!state.duty_officer && !getOfficerName()) {
      promptDutyOfficerModal(true)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [state])

  // Stopwatch driven by current.called_at
  useEffect(() => {
    clearInterval(timerRef.current)
    if (!current || !current.called_at) {
      timerKeyRef.current = null
      setTimerText('00:00')
      return
    }
    const start = parseLocalStamp(current.called_at)
    timerKeyRef.current = current.id
    function tick() {
      if (!Number.isFinite(start)) {
        setTimerText('00:00')
        return
      }
      const diff = Math.max(0, Math.floor((Date.now() - start) / 1000))
      const mins = String(Math.floor(diff / 60)).padStart(2, '0')
      const secs = String(diff % 60).padStart(2, '0')
      setTimerText(`${mins}:${secs}`)
    }
    tick()
    timerRef.current = setInterval(tick, 1000)
    return () => clearInterval(timerRef.current)
  }, [current?.id, current?.called_at])

  // Initial duty officer check-in
  useEffect(() => {
    if (localOfficer) {
      setModalOfficer(localOfficer)
      api.setDutyOfficer(counterId, localOfficer)
    }
  }, [])

  function promptDutyOfficerModal(focus = false) {
    const cur = getOfficerName()
    setOfficerInput(cur)
    const match = officers.find((o) => o.name && o.name.trim().toUpperCase() === cur.trim().toUpperCase())
    setOfficerSelect(match ? match.name : '')
    setOfficerModal(true)
    if (focus) setTimeout(() => document.getElementById('officerCheckinInput')?.focus(), 150)
  }

  async function saveOfficerCheckin() {
    let name = (officerInput || officerSelect || '').trim().toUpperCase()
    if (!name) {
      alert('Please select or enter your Full Name before proceeding.')
      return
    }
    localStorage.setItem('owwa_duty_officer_counter_' + counterId, name)
    localStorage.setItem('owwa_duty_officer_date_' + counterId, today)
    localStorage.setItem('owwa_duty_officer', name)
    setLocalOfficer(name)
    setModalOfficer(name)
    await api.setDutyOfficer(counterId, name)
    setOfficerModal(false)
  }

  async function loadServiceCatalog() {
    if (catalog) return
    const r = await api.getServiceCatalog()
    if (r.success) setCatalog(r.grouped || {})
  }

  async function callNextClient() {
    if (!getOfficerName()) {
      promptDutyOfficerModal(true)
      return
    }
    if (busy) return
    setBusy('call')
    window.queueAudio?.enableAudio()
    const r = await api.callNext(counterId)
    if (r.success) {
      window.queueAudio?.playChime()
      setTimerText('00:00')
      loadState()
    } else {
      alert(r.message || 'Could not call the next client.')
    }
    setBusy('')
  }

  async function recallCurrentClient() {
    if (!getOfficerName()) {
      promptDutyOfficerModal(true)
      return
    }
    const r = await api.recall(counterId)
    if (r.success) {
      window.queueAudio?.playChime()
      loadState()
    } else {
      alert(r.message || 'Could not recall the client.')
    }
  }

  async function cancelClient() {
    if (!window.confirm('Are you sure you want to mark this client as No-Show / Cancelled?')) return
    const r = await api.cancel(counterId)
    if (r.success) loadState()
    else alert(r.message || 'Could not cancel the ticket.')
  }

  function openServiceModal() {
    if (!current) {
      alert('No client is currently being served at this counter.')
      return
    }
    if (!getOfficerName()) {
      promptDutyOfficerModal(true)
      return
    }
    setSelectedServices({})
    setSearchQuery('')
    setCustomRemarks('')
    setModalGender(current.gender === 'Female' ? 'Female' : 'Male')
    setModalOfw(current.ofw_category === 'Sea-Based' ? 'Sea-Based' : 'Land-Based')
    setModalOfficer(getOfficerName())
    setShowServices(true)
    loadServiceCatalog()
  }

  function toggleServiceSelection(item, catName, isChecked) {
    setSelectedServices((prev) => {
      const copy = { ...prev }
      if (isChecked) {
        copy[item.id] = {
          service_id: item.id,
          service_category: catName,
          service_name: item.service_name,
          action_type: 'Inquired',
        }
      } else {
        delete copy[item.id]
      }
      return copy
    })
  }

  function updateServiceAction(id, actionType) {
    setSelectedServices((prev) => ({ ...prev, [id]: { ...prev[id], action_type: actionType } }))
  }

  async function submitServiceRecord() {
    const officerName = (modalOfficer || getOfficerName()).trim()
    if (!officerName) {
      alert('Please enter your Full Name.')
      promptDutyOfficerModal(true)
      return
    }
    localStorage.setItem('owwa_duty_officer_counter_' + counterId, officerName)
    localStorage.setItem('owwa_duty_officer', officerName)
    setLocalOfficer(officerName)

    const remarks = customRemarks.trim()
    const servicesArray = Object.values(selectedServices).map((s) => ({ ...s }))
    if (servicesArray.length === 0 && remarks) {
      servicesArray.push({
        service_id: null,
        service_category: 'OTHERS',
        service_name: remarks,
        action_type: 'Inquired',
      })
    }

    setBusy('save')
    const r = await api.completeWithServices({
      counter_id: counterId,
      queue_id: current?.id || 0,
      duty_officer: officerName || 'Duty Officer',
      gender: modalGender,
      ofw_category: modalOfw,
      remarks,
      services: servicesArray,
    })
    setBusy('')
    if (r.success) {
      setShowServices(false)
      loadState()
    } else {
      alert(r.message || 'Error saving services.')
    }
  }

  async function quickComplete() {
    if (!window.confirm('Mark transaction as completed without logging specific programs?')) return
    setBusy('quick')
    const r = await api.complete(counterId)
    setBusy('')
    if (r.success) {
      setShowServices(false)
      loadState()
    } else {
      alert(r.message || 'Error completing the ticket.')
    }
  }

  useEffect(() => {
    function onKey(e) {
      if (e.key === 'Escape') setShowServices(false)
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [])

  const grouped = catalog || {}
  const q = searchQuery.toLowerCase().trim()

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
                OWWA PACD {theme.name}
                <span className={`text-xs px-2.5 py-0.5 rounded-md border ${theme.badge_bg} font-black`}>
                  {theme.badge_label}
                </span>
                <span className={`text-[11px] px-2 py-0.5 rounded-md font-black ${counterId === 3 ? 'bg-emerald-700 text-white' : 'bg-blue-700 text-white'}`}>
                  {counterId === 3 ? 'Cash Queue' : 'PA Queue'}
                </span>
              </h1>
              <p className="text-xs text-slate-500 font-semibold">
                {counterId === 3 ? 'Cashier Collections & Payment Verification Terminal' : "Public Assistance & Migrant's Brew Serving Terminal"}
              </p>
            </div>
          </div>
        </div>

        {/* Duty Officer, Station Switcher & Clock */}
        <div className="flex items-center flex-wrap gap-3">
          {/* Duty Officer Name Badge */}
          <div className="flex items-center gap-2 bg-amber-50 border border-amber-300 rounded-xl px-3.5 py-1.5 text-xs shadow-2xs">
            <span className="text-amber-800 font-bold">👤 Duty Officer:</span>
            <span id="headerOfficerName" title={getOfficerName() || 'Not Logged In'} className="font-black text-slate-900 max-w-[150px] truncate">
              {getOfficerName() || 'Not Logged In'}
            </span>
            <button type="button" onClick={() => promptDutyOfficerModal(true)} className="text-blue-700 hover:text-blue-900 underline font-black cursor-pointer text-[11px] ml-1">
              Change
            </button>
          </div>

          <Link to="/psd-reports" className="text-xs px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold transition flex items-center gap-1">
            <span>🏛️</span>
            <span>PSD Reports</span>
          </Link>

          {/* Station Switcher */}
          <div className="flex items-center gap-1 bg-slate-100 border border-slate-300 p-1 rounded-xl text-xs font-bold">
            <Link to="/staff/1" className={`px-2.5 py-1 rounded-lg transition ${counterId === 1 ? 'bg-blue-700 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'}`}>Counter 1</Link>
            <Link to="/staff/2" className={`px-2.5 py-1 rounded-lg transition ${counterId === 2 ? 'bg-red-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'}`}>Counter 2</Link>
            <Link to="/staff/3" className={`px-2.5 py-1 rounded-lg transition ${counterId === 3 ? 'bg-emerald-700 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'}`}>Cash Counter</Link>
          </div>
          <div id="liveClock" className="font-mono text-sm text-slate-800 font-black bg-slate-50 px-3.5 py-1.5 rounded-xl border border-slate-300">
            {clock}
          </div>
        </div>
      </header>

      {/* Main Workspace (Flat Light UI) */}
      <main className="max-w-6xl mx-auto px-6 py-8 w-full my-auto grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

        {/* Left: Now Serving Hero Card & Actions (2 cols) */}
        <div className="lg:col-span-2 space-y-6">

          {/* Active Client Display Card (Flat White with colored border) */}
          <div id="activeServingCard" className={`flat-card rounded-2xl overflow-hidden border-2 ${theme.border_color}`}>

            {/* Card Header */}
            <div className={`${theme.banner_bg} text-white px-6 py-3 flex items-center justify-between`}>
              <span className="text-xs font-black uppercase tracking-wider">Currently Serving at PACD</span>
              <span id="callCountBadge" className={`text-xs px-2.5 py-0.5 rounded bg-white text-slate-900 font-black ${current ? '' : 'hidden'}`}>
                Called {current?.called_count || 0}x
              </span>
            </div>

            <div className="p-8">
              {/* Empty State (When idle) */}
              <div id="idleState" className={current ? 'hidden' : 'py-10 text-center'}>
                <div className="w-16 h-16 mx-auto rounded-2xl bg-slate-100 border border-slate-300 flex items-center justify-center text-3xl mb-3 text-slate-400">
                  ☕
                </div>
                <h3 className="text-2xl font-black text-slate-800">Station Currently Idle</h3>
                <p className="text-slate-500 text-sm mt-1 max-w-sm mx-auto">
                  Click <b className="text-slate-900">&quot;Call Next Client&quot;</b> to call the next waiting client in line.
                </p>
              </div>

              {/* Serving State (When client active) */}
              <div id="servingState" className={current ? '' : 'hidden'}>
                <div className="flex flex-col md:flex-row items-center justify-between gap-6 py-2">
                  <div>
                    <div className="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                      <span>Ticket Number</span>
                      <span id="currentPriorityBadge" className={`text-[11px] px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-400 font-black ${current && Number(current.is_priority) === 1 ? '' : 'hidden'}`}>
                        {current && Number(current.is_priority) === 1
                          ? `★ PRIORITY – ${formatPriorityLabel(current.priority_type, current.priority_note)}`
                          : '★ PRIORITY'}
                      </span>
                    </div>
                    <div id="currentTicketNum" className="text-6xl md:text-7xl font-black tracking-tight text-slate-900 mt-1">
                      #{current ? pad2(current.ticket_num) : '00'}
                    </div>
                    <div id="currentClientName" className="text-2xl md:text-3xl font-black text-blue-700 uppercase mt-1">
                      {current ? (current.full_name || current.first_name) : 'CLIENT NAME'}
                    </div>
                    <div id="currentClientMeta" className="flex flex-wrap items-center gap-2 mt-2 text-xs font-bold">
                      <span id="currentClientGender" className="px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-800 border border-blue-200">
                        {current?.gender === 'Female' ? '👩 Female' : '👨 Male'}
                      </span>
                      <span id="currentClientCategory" className="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200">
                        {current?.ofw_category === 'Sea-Based' ? '⚓ Sea-Based' : '✈️ Land-Based'}
                      </span>
                      <span id="currentClientContact" className="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-300">
                        {current?.contact_num ? `📞 ${current.contact_num}` : '📞 No contact'}
                      </span>
                      <span id="currentClientCompanions" className={
                        Number(current?.companion_count) > 0
                          ? 'px-2.5 py-0.5 rounded-md bg-purple-100 text-purple-800 border border-purple-300 font-bold'
                          : 'px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-300'
                      }>
                        👥 {Number(current?.companion_count) || 0} Companion{(Number(current?.companion_count) || 0) === 1 ? '' : 's'}
                      </span>
                    </div>
                  </div>

                  {/* Live Service Timer */}
                  <div className="text-center md:text-right bg-slate-50 px-6 py-4 rounded-xl border border-slate-200">
                    <div className="text-xs font-bold uppercase text-slate-400 tracking-wider">Service Duration</div>
                    <div id="serviceTimer" className="font-mono text-3xl md:text-4xl font-black text-emerald-600 mt-1">{timerText}</div>
                    <span className="text-[11px] text-slate-400 font-medium">Stopwatch auto-started</span>
                  </div>
                </div>
              </div>
            </div>

          </div>

          {/* Action Controls (Flat Solid Buttons) */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">

            {/* Call Next (Big Primary Action) */}
            <button
              type="button"
              onClick={callNextClient}
              id="callNextBtn"
              disabled={busy === 'call'}
              className={`md:col-span-2 py-5 px-6 rounded-xl ${theme.btn_bg} font-black text-xl tracking-wide active:scale-[0.99] transition-all flex items-center justify-center gap-3 cursor-pointer shadow-sm disabled:opacity-50`}
            >
              <span className="text-2xl">📢</span>
              <span>CALL NEXT CLIENT</span>
            </button>

            {/* Recall / Ring Again */}
            <button
              type="button"
              onClick={recallCurrentClient}
              id="recallBtn"
              disabled={!current}
              className="py-4 px-6 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 border border-slate-300 font-black text-sm transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
            >
              <span>🔔</span>
              <span>Recall / Ring Again</span>
            </button>

            {/* Complete Transaction & Record PACD Services */}
            <button
              type="button"
              onClick={openServiceModal}
              id="completeBtn"
              disabled={!current}
              className="py-4 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer shadow-sm"
            >
              <span>📋</span>
              <span>Record Services &amp; Complete</span>
            </button>

            {/* No Show / Cancel */}
            <button
              type="button"
              onClick={cancelClient}
              id="cancelBtn"
              disabled={!current}
              className="md:col-span-2 py-3 px-4 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold text-xs transition-all flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
            >
              <span>❌</span>
              <span>Mark as No-Show / Cancel</span>
            </button>

          </div>

        </div>

        {/* Right: Upcoming Queue & Counter Audit Stats (1 col) */}
        <div className="space-y-6">

          {/* Station Audit Stats */}
          <div className="flat-card rounded-2xl p-6 border-2 border-slate-200">
            <h4 className="text-sm font-black text-slate-900 uppercase tracking-wider mb-4 flex items-center gap-2">
              <span>📊 {theme.name} Performance</span>
            </h4>

            <div className="grid grid-cols-2 gap-4">
              <div className="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <span className="text-xs text-slate-500 font-bold">Clients Served</span>
                <div id="statServedCount" className="text-2xl font-black text-slate-900 mt-1">{state?.served_today ?? 0}</div>
              </div>
              <div className="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <span className="text-xs text-slate-500 font-bold">Avg Service Time</span>
                <div id="statAvgTime" className="text-2xl font-black text-blue-700 mt-1">{state?.avg_service_mins ?? 0}m</div>
              </div>
            </div>

            <div className="mt-4 pt-4 border-t border-slate-200 flex items-center justify-between text-xs">
              <span className="text-slate-600 font-bold">Total Waiting:</span>
              <span id="statWaitingCount" className="font-black text-white px-3 py-0.5 rounded-full bg-blue-700">{state?.total_waiting ?? 0}</span>
            </div>
          </div>

          {/* Next in Queue List */}
          <div className="flat-card rounded-2xl p-6 border-2 border-slate-200">
            <div className="flex items-center justify-between mb-4">
              <h4 className="text-sm font-black text-slate-900 flex items-center gap-2">
                <span>⏳ Waiting in {counterId === 3 ? 'Cash Queue' : 'PA Queue'}</span>
              </h4>
              <span className="text-xs text-slate-500 font-bold" id="queueCountIndicator">{state?.total_waiting ?? 0} in line</span>
            </div>

            <div id="upcomingQueueList" className="space-y-2 max-h-80 overflow-y-auto pr-1">
              {!state ? (
                <div className="text-xs text-slate-400 text-center py-4 font-medium">Checking queue...</div>
              ) : (state.next_list || []).length > 0 ? (
                state.next_list.map((item, idx) => {
                  const isPrio = Number(item.is_priority) === 1
                  const rowClass = isPrio ? 'bg-amber-50/80 border-amber-300' : 'bg-slate-50 border-slate-200'
                  const numBadgeClass = isPrio ? 'bg-amber-500 text-white' : (counterId === 3 ? 'bg-[#047857] text-white' : 'bg-blue-700 text-white')
                  return (
                    <div key={item.id} className={`flex items-center justify-between gap-2 p-2.5 rounded-lg border ${rowClass}`}>
                      <div className="flex items-center gap-2.5 min-w-0">
                        <span className={`w-7 h-7 rounded ${numBadgeClass} font-black flex items-center justify-center text-xs shrink-0`}>
                          #{pad2(item.ticket_num)}
                        </span>
                        <div className="min-w-0">
                          <div className="font-bold text-slate-800 text-sm truncate">{item.first_name}</div>
                          {isPrio ? (
                            <span className="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-400 font-black">
                              ★ {formatPriorityLabel(item.priority_type, item.priority_note)}
                            </span>
                          ) : null}
                        </div>
                      </div>
                      <span className="text-xs text-slate-500 font-bold shrink-0">{idx === 0 ? 'Next in line' : 'Queue ' + (idx + 1)}</span>
                    </div>
                  )
                })
              ) : (
                <div className="text-xs text-slate-400 text-center py-6 font-medium">
                  {counterId === 3 ? 'No Cash Counter clients currently waiting.' : 'No PA Counter clients currently waiting.'}
                </div>
              )}
            </div>
          </div>

        </div>

      </main>

      {/* Modal: Duty Officer Check-In & Selection */}
      <div id="officerCheckinModal" className={`fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 ${officerModal ? '' : 'hidden'}`}>
        <div className="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
          <div className={`px-6 py-4 ${theme.banner_bg} text-white flex items-center justify-between`}>
            <div className="flex items-center gap-3">
              <span className="text-2xl">👤</span>
              <div>
                <h3 className="text-base font-black">Duty Officer Station Check-in</h3>
                <p className="text-xs opacity-90">{theme.name} ({theme.station_label})</p>
              </div>
            </div>
            <button type="button" onClick={() => setOfficerModal(false)} className="w-8 h-8 rounded-lg bg-white/20 hover:bg-white/30 text-white flex items-center justify-center font-black transition cursor-pointer text-sm">✕</button>
          </div>
          <div className="p-6 space-y-4">
            <p className="text-xs text-slate-600 leading-relaxed">
              Select your name from the official roster or type your <b>Full Name</b>. Your name will reflect on all client logs and PSD Head monitoring reports.
            </p>
            <div>
              <label className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">
                Select Duty Officer <span className="text-red-500">*</span>
              </label>
              <select
                id="officerSelectDropdown"
                value={officerSelect}
                onChange={(e) => { setOfficerSelect(e.target.value); if (e.target.value) setOfficerInput(e.target.value) }}
                className="w-full text-xs font-bold border-2 border-slate-300 rounded-xl px-3 py-2.5 mb-3 focus:border-blue-700 focus:outline-none bg-white cursor-pointer"
              >
                <option value="">-- Choose from Officer Roster ({officers.length} available) --</option>
                {officers.map((off) => (
                  <option key={off.id} value={off.name}>
                    {off.name}{off.designation ? ` — ${off.designation}` : ''}
                  </option>
                ))}
              </select>

              <label className="block text-[11px] font-bold text-slate-600 mb-1">
                Or Type / Search Name:
              </label>
              <input
                type="text"
                id="officerCheckinInput"
                list="dutyOfficersDatalist"
                placeholder="Type name here (e.g. VIRNA AGBAYANI)"
                value={officerInput}
                onChange={(e) => setOfficerInput(e.target.value.toUpperCase())}
                onKeyDown={(e) => { if (e.key === 'Enter') saveOfficerCheckin() }}
                className="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none uppercase"
              />
              <datalist id="dutyOfficersDatalist">
                {officers.map((off) => <option key={off.id} value={off.name}>{off.designation || ''}</option>)}
              </datalist>
            </div>
            <div className="pt-2 flex items-center gap-2">
              {getOfficerName() ? (
                <button
                  type="button"
                  onClick={() => setOfficerModal(false)}
                  className="py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer"
                >
                  Cancel
                </button>
              ) : null}
              <button
                type="button"
                onClick={saveOfficerCheckin}
                className={`flex-1 py-3 rounded-xl ${theme.btn_bg} font-black text-xs transition cursor-pointer shadow-sm`}
              >
                ✓ Confirm &amp; Start Serving
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* Modal: Record PACD Services & Complete Transaction */}
      <div id="serviceModal" className={`fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 ${showServices && current ? '' : 'hidden'}`}>
        <div className="bg-white border-2 border-slate-300 rounded-2xl max-w-2xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">

          {/* Modal Header */}
          <div className="px-6 py-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
            <div className="flex items-center gap-3">
              <span className="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-xl font-black">📋</span>
              <div>
                <h3 className="text-base font-black tracking-tight flex items-center gap-2">
                  <span>Record PACD Services &amp; Complete</span>
                  <span id="modalTicketBadge" className="text-xs px-2.5 py-0.5 rounded bg-blue-500 text-white font-bold">#{current ? pad2(current.ticket_num) : '00'}</span>
                </h3>
                <p className="text-xs text-slate-400 font-medium">Select programs/services inquired, offered, or availed by the client.</p>
              </div>
            </div>
            <button type="button" onClick={() => setShowServices(false)} className="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
          </div>

          {/* Modal Body (Scrollable) */}
          <div className="p-6 overflow-y-auto space-y-5 flex-1">

            {/* Client Details & Demographics Verification */}
            <div className="p-4 rounded-xl bg-slate-50 border border-slate-200">
              <div className="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-3">
                <div>
                  <span className="text-[10px] uppercase font-black tracking-wider text-slate-400">Client Name</span>
                  <h4 id="modalClientFullName" className="text-lg font-black text-slate-900 uppercase">
                    {current ? (current.full_name || current.first_name) : '--'}
                  </h4>
                  <div id="modalClientContact" className="text-xs text-slate-500 font-semibold">
                    {current?.contact_num ? `📞 ${current.contact_num}` : '📞 No contact specified'}
                  </div>
                  <div id="modalClientCompanions" className="text-xs text-purple-700 font-bold mt-0.5">
                    👥 {Number(current?.companion_count) || 0} Companion{(Number(current?.companion_count) || 0) === 1 ? '' : 's'}
                  </div>
                </div>

                {/* Officer Input */}
                <div className="w-full md:w-56">
                  <label className="block text-[10px] uppercase font-black tracking-wider text-slate-500 mb-1">Duty Officer</label>
                  <input
                    type="text"
                    id="modalDutyOfficer"
                    list="dutyOfficersDatalist"
                    placeholder="e.g. Officer Name"
                    value={modalOfficer}
                    onChange={(e) => setModalOfficer(e.target.value.toUpperCase())}
                    className="w-full text-xs font-bold bg-white border border-slate-300 rounded-lg px-2.5 py-1.5 focus:border-blue-700 focus:outline-none uppercase"
                  />
                </div>
              </div>

              {/* Gender & OFW Category Toggles (Pre-filled, staff can adjust) */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-200">
                <div>
                  <span className="block text-[10px] uppercase font-black tracking-wider text-slate-500 mb-1">Sex / Gender</span>
                  <div className="grid grid-cols-2 gap-2">
                    <label className="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-800 transition">
                      <input type="radio" name="modal_gender" value="Male" checked={modalGender === 'Male'} onChange={() => setModalGender('Male')} className="hidden" />
                      <span>👨 Male</span>
                    </label>
                    <label className="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-pink-600 has-[:checked]:bg-pink-50 has-[:checked]:text-pink-800 transition">
                      <input type="radio" name="modal_gender" value="Female" checked={modalGender === 'Female'} onChange={() => setModalGender('Female')} className="hidden" />
                      <span>👩 Female</span>
                    </label>
                  </div>
                </div>

                <div>
                  <span className="block text-[10px] uppercase font-black tracking-wider text-slate-500 mb-1">OFW Classification</span>
                  <div className="grid grid-cols-2 gap-2">
                    <label className="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-blue-700 has-[:checked]:bg-blue-600 has-[:checked]:text-white transition">
                      <input type="radio" name="modal_ofw_cat" value="Land-Based" checked={modalOfw === 'Land-Based'} onChange={() => setModalOfw('Land-Based')} className="hidden" />
                      <span>✈️ Land-Based</span>
                    </label>
                    <label className="flex items-center justify-center gap-1.5 py-1.5 px-2 rounded-lg border border-slate-300 cursor-pointer font-bold text-xs select-none has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-600 has-[:checked]:text-white transition">
                      <input type="radio" name="modal_ofw_cat" value="Sea-Based" checked={modalOfw === 'Sea-Based'} onChange={() => setModalOfw('Sea-Based')} className="hidden" />
                      <span>⚓ Sea-Based</span>
                    </label>
                  </div>
                </div>
              </div>
            </div>

            {/* Program Selector Header with Quick Search */}
            <div>
              <div className="flex items-center justify-between mb-2">
                <label className="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center gap-2">
                  <span>Services &amp; Programs Availed / Inquired</span>
                  <span id="selectedCountBadge" className="text-[11px] px-2 rounded-full bg-blue-700 text-white font-black">
                    {Object.keys(selectedServices).length} selected
                  </span>
                </label>
                <span className="text-[11px] text-slate-500 font-medium">Multiple selection allowed</span>
              </div>

              {/* Search Input */}
              <div className="relative mb-3">
                <input
                  type="text"
                  id="programSearchInput"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  placeholder="🔍 Type to filter programs (e.g. SESP, Balik-Pinas, WAP, E-Card, Repatriation)..."
                  className="w-full text-xs font-bold bg-white border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none transition"
                />
              </div>

              {/* Program Categories & Checkboxes Container */}
              <div id="programListContainer" className="space-y-4 max-h-72 overflow-y-auto pr-1 border border-slate-200 rounded-xl p-3 bg-slate-50/50">
                {!catalog ? (
                  <div className="text-xs text-slate-400 text-center py-6 font-medium">Loading programs catalog...</div>
                ) : (() => {
                  const groups = Object.entries(grouped)
                    .map(([catName, items]) => [
                      catName,
                      (items || []).filter((it) => !q || String(it.service_name).toLowerCase().includes(q) || catName.toLowerCase().includes(q)),
                    ])
                    .filter(([, items]) => items.length > 0)
                  if (groups.length === 0) {
                    return (
                      <div className="text-xs text-slate-400 text-center py-6 font-medium">
                        No programs match &quot;{searchQuery}&quot;.
                      </div>
                    )
                  }
                  return groups.map(([catName, items]) => (
                    <div key={catName} className="program-category-group mb-3">
                      <div className="flex items-center gap-1.5 py-1 px-2 mb-1.5 rounded-md bg-slate-200/80 text-slate-800 font-black text-[11px] uppercase tracking-wide">
                        <span>{CATEGORY_ICONS[catName] || '📂'}</span>
                        <span>{catName}</span>
                        <span className="ml-auto text-[10px] text-slate-500 font-bold">({items.length})</span>
                      </div>
                      <div className="space-y-1 pl-1">
                        {items.map((item) => {
                          const sel = selectedServices[item.id]
                          const isChecked = Boolean(sel)
                          const curAction = sel ? sel.action_type : 'Inquired'
                          return (
                            <div key={item.id} className={`p-2 rounded-lg border transition ${isChecked ? 'bg-blue-50/70 border-blue-400' : 'bg-white border-slate-200 hover:border-slate-300'}`}>
                              <div className="flex items-center justify-between gap-2">
                                <label className="flex items-center gap-2.5 cursor-pointer flex-1 select-none">
                                  <input
                                    type="checkbox"
                                    checked={isChecked}
                                    onChange={(e) => toggleServiceSelection(item, catName, e.target.checked)}
                                    className="w-4 h-4 text-blue-700 rounded border-slate-300 focus:ring-blue-500 cursor-pointer"
                                  />
                                  <span className="text-xs font-bold text-slate-800">{item.service_name}</span>
                                </label>

                                {isChecked ? (
                                  <div className="flex items-center gap-1 bg-white border border-blue-300 rounded-md p-0.5 text-[10px] font-bold">
                                    <button type="button" onClick={() => updateServiceAction(item.id, 'Inquired')}
                                      className={`px-1.5 py-0.5 rounded cursor-pointer ${curAction === 'Inquired' ? 'bg-blue-700 text-white' : 'text-slate-600'}`}>
                                      Inquired
                                    </button>
                                    <button type="button" onClick={() => updateServiceAction(item.id, 'Offered')}
                                      className={`px-1.5 py-0.5 rounded cursor-pointer ${curAction === 'Offered' ? 'bg-amber-600 text-white' : 'text-slate-600'}`}>
                                      Offered
                                    </button>
                                    <button type="button" onClick={() => updateServiceAction(item.id, 'Availed')}
                                      className={`px-1.5 py-0.5 rounded cursor-pointer ${curAction === 'Availed' ? 'bg-emerald-600 text-white' : 'text-slate-600'}`}>
                                      Availed
                                    </button>
                                  </div>
                                ) : null}
                              </div>
                            </div>
                          )
                        })}
                      </div>
                    </div>
                  ))
                })()}
              </div>
            </div>

            {/* Custom Service Input if Others */}
            <div className="p-3 rounded-xl bg-slate-50 border border-slate-200">
              <label className="block text-[10px] uppercase font-black tracking-wider text-slate-600 mb-1">
                Other Inquiries / Remarks (Optional)
              </label>
              <input
                type="text"
                id="modalCustomRemarks"
                value={customRemarks}
                onChange={(e) => setCustomRemarks(e.target.value)}
                placeholder="e.g. Inquired about legal assistance, document verification, etc."
                className="w-full text-xs font-semibold bg-white border border-slate-300 rounded-lg px-3 py-2 focus:border-blue-700 focus:outline-none"
              />
            </div>

          </div>

          {/* Modal Footer */}
          <div className="px-6 py-4 bg-slate-100 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <button
              type="button"
              onClick={quickComplete}
              disabled={busy === 'quick'}
              className="py-2.5 px-4 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-200 font-bold text-xs transition cursor-pointer disabled:opacity-50"
            >
              ⚡ Quick Complete (No Services)
            </button>

            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={() => setShowServices(false)}
                className="py-2.5 px-4 rounded-xl bg-white hover:bg-slate-200 border border-slate-300 font-bold text-xs text-slate-700 transition cursor-pointer"
              >
                Cancel
              </button>
              <button
                type="button"
                id="saveServiceBtn"
                onClick={submitServiceRecord}
                disabled={busy === 'save'}
                className="py-2.5 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition flex items-center gap-2 shadow-sm cursor-pointer disabled:opacity-50"
              >
                <span>💾</span>
                <span>Save &amp; Complete Ticket</span>
              </button>
            </div>
          </div>

        </div>
      </div>

      {/* Footer */}
      <footer className="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration • {theme.name} Online
      </footer>
    </div>
  )
}

export default function Staff() {
  const { counter } = useParams()
  const id = Number(counter)
  if (![1, 2, 3].includes(id)) return <StaffPicker />
  return <CounterStation key={id} counterId={id} />
}
