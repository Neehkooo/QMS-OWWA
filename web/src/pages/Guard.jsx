import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { usePolling } from '../lib/usePolling'
import { pad2, todayISO } from '../lib/format'

function formatPriorityLabel(type, note) {
  if (!type) return 'PRIORITY'
  if (type === 'SENIOR') return 'SENIOR CITIZEN'
  if (type === 'PREGNANT') return 'PREGNANT WOMAN'
  if (type === 'OTHER') return note ? `OTHER (${note.toUpperCase()})` : 'PRIORITY (OTHER)'
  return type
}

function formatPhilippineMobile(val) {
  let digits = String(val || '').replace(/\D/g, '')
  if (digits.startsWith('639') && digits.length >= 12) {
    digits = '0' + digits.substring(2)
  } else if (digits.startsWith('9')) {
    digits = '0' + digits
  }
  digits = digits.substring(0, 11)
  let formatted = ''
  if (digits.length <= 4) formatted = digits
  else if (digits.length <= 7) formatted = `${digits.substring(0, 4)}-${digits.substring(4)}`
  else formatted = `${digits.substring(0, 4)}-${digits.substring(4, 7)}-${digits.substring(7)}`
  return { formatted, digits }
}

const radioBase = 'flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl border-2 cursor-pointer font-bold text-xs select-none transition'
const radioOn = 'border-blue-600 bg-blue-50 text-blue-800'

export default function Guard() {
  const today = todayISO()

  const [autoPrint, setAutoPrint] = useState(() => localStorage.getItem('kiosk_auto_print') === '1')
  const [clock, setClock] = useState(new Date().toLocaleTimeString())
  const [recent, setRecent] = useState(null)
  const [dailyIssued, setDailyIssued] = useState('--')

  const [fullName, setFullName] = useState('')
  const [contact, setContact] = useState('')
  const [contactMeta, setContactMeta] = useState({
    len: 0,
    msg: 'Format: 09XX-XXX-XXXX (11 digits)',
    msgCls: 'text-slate-400 font-semibold',
    border: 'border-slate-300',
  })
  const [physicalNum, setPhysicalNum] = useState('')
  const [gender, setGender] = useState('Male')
  const [ofwCat, setOfwCat] = useState('Land-Based')
  const [prio, setPrio] = useState('NONE')
  const [prioNote, setPrioNote] = useState('')
  const [companions, setCompanions] = useState('0')

  const [pendingPayload, setPendingPayload] = useState(null)
  const [submitting, setSubmitting] = useState(false)
  const [ticket, setTicket] = useState(null)
  const [printData, setPrintData] = useState(null)
  const [editTarget, setEditTarget] = useState(null)
  const [editLane, setEditLane] = useState('PA')
  const [editPrio, setEditPrio] = useState('NONE')
  const [editPrioNote, setEditPrioNote] = useState('')

  const nameRef = useRef(null)
  const recentMap = useRef(new Map())

  useEffect(() => {
    const timer = setInterval(() => setClock(new Date().toLocaleTimeString()), 1000)
    setClock(new Date().toLocaleTimeString())
    return () => clearInterval(timer)
  }, [])

  function toggleAutoPrint() {
    setAutoPrint((prev) => {
      const next = !prev
      localStorage.setItem('kiosk_auto_print', next ? '1' : '0')
      return next
    })
  }

  function onContactChange(raw) {
    const { formatted, digits } = formatPhilippineMobile(raw)
    setContact(formatted)

    if (digits.length === 0) {
      setContactMeta({ len: 0, msg: 'Format: 09XX-XXX-XXXX (11 digits)', msgCls: 'text-slate-400 font-semibold', border: 'border-slate-300' })
    } else if (digits.length === 11) {
      if (digits.startsWith('09') || digits.startsWith('08')) {
        setContactMeta({ len: 11, msg: '✓ Valid Philippine Mobile Number', msgCls: 'text-emerald-600 font-bold', border: 'border-emerald-500' })
      } else {
        setContactMeta({ len: 11, msg: '⚠ Must start with 09 (e.g. 0917-123-4567)', msgCls: 'text-red-500 font-bold', border: 'border-red-400' })
      }
    } else {
      const left = 11 - digits.length
      setContactMeta({ len: digits.length, msg: `Enter ${left} more digit${left > 1 ? 's' : ''}`, msgCls: 'text-amber-600 font-semibold', border: 'border-amber-400' })
    }
  }

  function resetContact() {
    setContact('')
    setContactMeta({ len: 0, msg: 'Format: 09XX-XXX-XXXX (11 digits)', msgCls: 'text-slate-400 font-semibold', border: 'border-slate-300' })
  }

  function adjustCompanions(delta) {
    const val = Math.max(0, Math.min(20, (parseInt(companions, 10) || 0) + delta))
    setCompanions(String(val))
  }

  async function refresh() {
    const [disp, audit] = await Promise.all([api.getDisplayState(), api.getAuditReports({})])
    if (disp.success) {
      const items = (disp.recent_waiting || disp.upcoming || []).slice(0, 5)
      recentMap.current = new Map(items.map((t) => [Number(t.id), t]))
      setRecent(items)
    }
    if (audit.success) setDailyIssued(audit.stats.total_queued)
  }
  usePolling(refresh, 3000)

  function handleIssueTicket(e) {
    e.preventDefault()
    const name = fullName.trim()
    if (!name) {
      nameRef.current?.focus()
      return
    }

    const contactVal = contact.trim()
    const digits = contactVal.replace(/\D/g, '')
    if (contactVal && digits.length > 0) {
      if (digits.length !== 11 || (!digits.startsWith('09') && !digits.startsWith('08'))) {
        alert('Please enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 0917-123-4567), or leave it blank.')
        return
      }
    }

    const isPriority = prio !== 'NONE' ? 1 : 0
    setPendingPayload({
      full_name: name,
      contact_num: contactVal,
      ticket_num: physicalNum.trim(),
      companion_count: companions.trim() || '0',
      gender,
      ofw_category: ofwCat,
      is_priority: isPriority,
      priority_type: isPriority ? prio : '',
      priority_note: isPriority && prio === 'OTHER' ? prioNote.trim() : '',
    })
    if (document.activeElement) document.activeElement.blur()
  }

  function populatePrintSlip(data) {
    const comps = Number(data.companion_count) || 0
    const companionPrint = comps > 0 ? ` • ${comps} Companion(s)` : ''
    const contactPrint = data.contact_num ? ` • 📞 ${data.contact_num}` : ''
    const timeStr = data.created_at || new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
    const dateStr = data.queue_date || today
    setPrintData({
      num: '#' + pad2(data.ticket_num),
      name: data.full_name || data.first_name || 'CLIENT',
      lane: data.service_type === 'CASH' ? 'CASH COUNTER (STATION 3)' : 'PA COUNTER (COUNTERS 1 & 2)',
      isPriority: Number(data.is_priority) === 1,
      priorityText: `★ PRIORITY – ${formatPriorityLabel(data.priority_type, data.priority_note)}`,
      details: `${data.gender || 'Male'} • ${data.ofw_category || 'Land-Based'}${companionPrint}${contactPrint}`,
      timestamp: `${dateStr} ${timeStr}`,
    })
  }

  async function submitTicketWithLane(serviceType) {
    if (!pendingPayload || submitting) return
    setSubmitting(true)
    const r = await api.issueTicket({ ...pendingPayload, service_type: serviceType })
    setSubmitting(false)

    if (r.success) {
      setPendingPayload(null)
      setTicket(r.data)
      populatePrintSlip(r.data)

      // Reset form after successful registration
      setFullName('')
      resetContact()
      setPhysicalNum('')
      setCompanions('0')
      setPrio('NONE')
      setPrioNote('')

      refresh()

      if (autoPrint) {
        setTimeout(() => window.print(), 300)
      }
    } else {
      alert(r.message || 'Error issuing ticket')
    }
  }

  function closeModal() {
    setTicket(null)
    nameRef.current?.focus()
  }

  function openEditWaitingModal(t) {
    setEditTarget(t)
    setEditLane(t.service_type === 'CASH' ? 'CASH' : 'PA')
    const prioVal = Number(t.is_priority) === 1 && t.priority_type ? t.priority_type : 'NONE'
    setEditPrio(prioVal)
    setEditPrioNote(t.priority_note || '')
  }

  async function saveEditWaitingTicket() {
    if (!editTarget) return
    const isPriority = editPrio !== 'NONE' ? 1 : 0
    const r = await api.updateWaitingTicket({
      queue_id: editTarget.id,
      service_type: editLane,
      is_priority: isPriority,
      priority_type: isPriority ? editPrio : '',
      priority_note: isPriority && editPrio === 'OTHER' ? editPrioNote.trim() : '',
    })
    if (r.success) {
      setEditTarget(null)
      refresh()
    } else {
      alert(r.message || 'Unable to update ticket.')
    }
  }

  function reprintTicketById(id) {
    const t = recentMap.current.get(Number(id))
    if (!t) return
    populatePrintSlip({
      ticket_num: t.ticket_num,
      first_name: t.first_name,
      full_name: t.full_name || t.first_name,
      service_type: t.service_type || 'PA',
      is_priority: t.is_priority || 0,
      priority_type: t.priority_type || null,
      priority_note: t.priority_note || null,
      gender: 'OFW Client',
      ofw_category: t.service_type === 'CASH' ? 'Cash Queue' : 'PA Queue',
      queue_date: today,
      created_at: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    })
    setTimeout(() => window.print(), 100)
  }

  // Keyboard shortcuts, same as guard.php
  useEffect(() => {
    function onKey(e) {
      if (pendingPayload) {
        if (e.key === 'Escape') setPendingPayload(null)
        else if (e.key === '1') submitTicketWithLane('PA')
        else if (e.key === '2') submitTicketWithLane('CASH')
        return
      }
      if (editTarget) {
        if (e.key === 'Escape') setEditTarget(null)
        return
      }
      if (ticket) {
        if (e.key === 'p' || e.key === 'P') {
          window.print()
        } else if (e.key === 'Escape' || e.key === 'Enter') {
          e.preventDefault()
          setTicket(null)
          nameRef.current?.focus()
        }
      }
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  })

  const isPriority = prio !== 'NONE'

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
                PACD Entrance Kiosk <span className="text-[10px] font-black px-2 py-0.5 rounded bg-blue-700 text-white">PACD</span>
                <span className="text-[10px] font-black px-2 py-0.5 rounded flat-brew-badge">☕ Migrant&apos;s Brew</span>
              </h1>
              <p className="text-xs text-slate-500 font-semibold">Public Assistance &amp; Client Registration</p>
            </div>
          </div>
        </div>

        <div className="flex items-center gap-3">
          {/* Auto-Print Toggle Button */}
          <button
            type="button"
            id="autoPrintBtn"
            onClick={toggleAutoPrint}
            className={
              autoPrint
                ? 'flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer bg-emerald-100 hover:bg-emerald-200 border-emerald-300 text-emerald-800'
                : 'flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer bg-slate-100 hover:bg-slate-200 border-slate-300 text-slate-700'
            }
            title="Toggle automatic ticket printing upon client registration"
          >
            <span id="autoPrintIcon">🖨️</span>
            <span id="autoPrintLabel">{autoPrint ? 'Auto-Print: ON' : 'Auto-Print: OFF'}</span>
          </button>

          <div id="clockDisplay" className="font-mono text-sm text-slate-800 font-black bg-slate-50 px-3.5 py-1.5 rounded-xl border border-slate-300">
            {clock}
          </div>
        </div>
      </header>

      {/* Main Form Area (Flat Light UI) */}
      <main id="kioskMain" className="max-w-4xl mx-auto px-6 py-8 w-full my-auto grid grid-cols-1 md:grid-cols-5 gap-8 items-start">

        {/* Left: Input Card (3 cols) */}
        <div id="kioskFormCard" className="md:col-span-3 flat-card rounded-2xl p-8 border-2 border-slate-200">

          {/* Migrant's Brew note */}
          <div className="flex items-center gap-2.5 p-3 rounded-xl flat-brew-badge text-xs font-bold mb-6">
            <span className="text-lg">☕</span>
            <span>Client Reminder: Free coffee and refreshments are available at <b>Migrant&apos;s Brew</b> while waiting.</span>
          </div>

          <div className="mb-6">
            <span className="text-xs font-black text-blue-700 uppercase tracking-widest">PACD Registration</span>
            <h2 className="text-2xl md:text-3xl font-black text-slate-900 mt-1">Issue Queue Ticket</h2>
            <p className="text-slate-500 text-sm mt-1">Enter client&apos;s full details for PACD recording.</p>
          </div>

          <form id="ticketForm" onSubmit={handleIssueTicket} className="space-y-4">
            <div>
              <label htmlFor="fullName" className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">
                Client Full Name <span className="text-red-500">*</span>
              </label>
              <input
                type="text"
                id="fullName"
                name="full_name"
                required
                autoComplete="off"
                autoFocus
                ref={nameRef}
                value={fullName}
                onChange={(e) => setFullName(e.target.value.toUpperCase())}
                placeholder="e.g. JUAN DELA CRUZ"
                className="w-full text-xl font-black uppercase tracking-wide bg-white text-slate-900 placeholder-slate-400 px-4 py-3 rounded-xl border-2 border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 focus:outline-none transition-all"
              />
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label htmlFor="contactNum" className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                  <span>Contact Number (Optional)</span>
                  <span className="text-[10px] text-blue-700 font-bold">PH Standard (09XX)</span>
                </label>
                <div className="relative">
                  <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-base">
                    🇵🇭
                  </div>
                  <input
                    type="tel"
                    inputMode="numeric"
                    id="contactNum"
                    name="contact_num"
                    autoComplete="tel"
                    placeholder="09XX-XXX-XXXX"
                    maxLength="13"
                    value={contact}
                    onChange={(e) => onContactChange(e.target.value)}
                    className={`w-full font-mono font-bold bg-white text-slate-900 placeholder-slate-400 pl-10 pr-3.5 py-2.5 rounded-xl border-2 ${contactMeta.border} focus:border-blue-700 focus:outline-none transition-all text-sm`}
                  />
                </div>
                <div id="contactValidationMsg" className="text-[11px] text-slate-400 mt-1 font-semibold flex items-center justify-between">
                  <span className={contactMeta.msgCls}>{contactMeta.msg}</span>
                  <span id="contactDigitCounter" className="text-[10px] font-mono text-slate-400">{contactMeta.len}/11</span>
                </div>
              </div>

              <div>
                <label htmlFor="physicalTicketNum" className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                  <span>Physical Number Card</span>
                  <span className="text-[10px] text-blue-700 font-bold">Leave blank for auto</span>
                </label>
                <input
                  type="number"
                  id="physicalTicketNum"
                  name="ticket_num"
                  placeholder="e.g. 1, 2, 3..."
                  value={physicalNum}
                  onChange={(e) => setPhysicalNum(e.target.value)}
                  className="w-full font-mono font-black bg-white text-blue-800 placeholder-slate-400 px-3.5 py-2.5 rounded-xl border-2 border-slate-300 focus:border-blue-700 focus:outline-none transition-all text-sm"
                />
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">
                  Sex / Gender <span className="text-red-500">*</span>
                </label>
                <div className="grid grid-cols-2 gap-2">
                  <label className={`${radioBase} ${gender === 'Male' ? radioOn : 'border-slate-300'}`}>
                    <input type="radio" name="gender" value="Male" checked={gender === 'Male'} onChange={() => setGender('Male')} className="hidden" />
                    <span>👨 Male</span>
                  </label>
                  <label className={`${radioBase} ${gender === 'Female' ? 'border-pink-600 bg-pink-50 text-pink-800' : 'border-slate-300'}`}>
                    <input type="radio" name="gender" value="Female" checked={gender === 'Female'} onChange={() => setGender('Female')} className="hidden" />
                    <span>👩 Female</span>
                  </label>
                </div>
              </div>

              <div>
                <label className="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1.5">
                  OFW Classification <span className="text-red-500">*</span>
                </label>
                <div className="grid grid-cols-2 gap-2">
                  <label className={`${radioBase} font-black ${ofwCat === 'Land-Based' ? 'border-blue-700 bg-blue-600 text-white' : 'border-slate-300'}`}>
                    <input type="radio" name="ofw_category" value="Land-Based" checked={ofwCat === 'Land-Based'} onChange={() => setOfwCat('Land-Based')} className="hidden" />
                    <span>✈️ Land-Based</span>
                  </label>
                  <label className={`${radioBase} font-black ${ofwCat === 'Sea-Based' ? 'border-emerald-700 bg-emerald-600 text-white' : 'border-slate-300'}`}>
                    <input type="radio" name="ofw_category" value="Sea-Based" checked={ofwCat === 'Sea-Based'} onChange={() => setOfwCat('Sea-Based')} className="hidden" />
                    <span>⚓ Sea-Based</span>
                  </label>
                </div>
              </div>
            </div>

            {/* Priority Lane (Optional) */}
            <div className="bg-amber-50/70 border-2 border-amber-200 rounded-xl p-3.5 space-y-2.5">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <label className="text-xs font-black text-amber-900 uppercase tracking-wider flex items-center gap-1.5">
                  <span>⭐</span>
                  <span>Priority Lane (Optional)</span>
                </label>
                <span className="text-[10px] font-bold text-amber-800 bg-amber-100 border border-amber-300 px-2 py-0.5 rounded-full">
                  Verify client ID or condition before tagging
                </span>
              </div>
              <div className="grid grid-cols-2 sm:grid-cols-5 gap-2">
                {[
                  ['NONE', 'None'],
                  ['PWD', '♿ PWD'],
                  ['SENIOR', '👴 Senior'],
                  ['PREGNANT', '🤰 Pregnant'],
                  ['OTHER', '★ Other'],
                ].map(([value, label]) => (
                  <label
                    key={value}
                    className={`flex items-center justify-center gap-1 py-2 px-2 rounded-xl border-2 bg-white cursor-pointer font-bold text-xs select-none transition ${value === 'OTHER' ? 'col-span-2 sm:col-span-1' : ''} ${
                      prio === value
                        ? value === 'NONE'
                          ? 'border-slate-700 bg-slate-800 text-white'
                          : 'border-amber-600 bg-amber-500 text-white'
                        : value === 'NONE'
                          ? 'border-slate-300'
                          : 'border-amber-300'
                    }`}
                  >
                    <input
                      type="radio"
                      name="priority_type"
                      value={value}
                      checked={prio === value}
                      onChange={() => { setPrio(value); if (value !== 'OTHER') setPrioNote('') }}
                      className="hidden"
                    />
                    <span>{label}</span>
                  </label>
                ))}
              </div>
              {prio === 'OTHER' ? (
                <div id="priorityNoteWrap" className="pt-1">
                  <input
                    type="text"
                    id="priorityNoteInput"
                    maxLength={100}
                    placeholder="Specify reason (e.g. Carrying Infant, Injured, Solo Parent)"
                    value={prioNote}
                    onChange={(e) => setPrioNote(e.target.value)}
                    className="w-full text-xs font-bold bg-white text-slate-900 placeholder-slate-400 px-3 py-2 rounded-lg border-2 border-amber-300 focus:border-amber-600 focus:outline-none"
                  />
                </div>
              ) : null}
            </div>

            {/* Companions Box (Default 0) */}
            <div className="bg-slate-50 border-2 border-slate-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <label htmlFor="companionCount" className="block text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                  <span>👥</span>
                  <span>How many companions?</span>
                </label>
                <p className="text-[11px] text-slate-500 font-medium mt-0.5">Family members or companions accompanying the OFW</p>
              </div>

              <div className="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  onClick={() => adjustCompanions(-1)}
                  className="w-10 h-10 rounded-xl bg-white border-2 border-slate-300 text-slate-700 font-black text-lg hover:bg-slate-100 active:scale-95 transition flex items-center justify-center cursor-pointer shadow-xs select-none"
                >
                  -
                </button>
                <input
                  type="number"
                  id="companionCount"
                  name="companion_count"
                  value={companions}
                  min="0"
                  max="20"
                  onChange={(e) => setCompanions(e.target.value)}
                  className="w-16 text-center text-lg font-black bg-white text-slate-900 border-2 border-slate-300 rounded-xl py-2 focus:border-blue-700 focus:outline-none"
                />
                <button
                  type="button"
                  onClick={() => adjustCompanions(1)}
                  className="w-10 h-10 rounded-xl bg-white border-2 border-slate-300 text-slate-700 font-black text-lg hover:bg-slate-100 active:scale-95 transition flex items-center justify-center cursor-pointer shadow-xs select-none"
                >
                  +
                </button>
              </div>
            </div>

            <div className="text-xs text-slate-500 font-medium pt-1 flex items-center justify-between">
              <span>Press <kbd className="px-2 py-0.5 bg-slate-100 rounded border border-slate-300 text-slate-700 font-mono font-bold">Enter</kbd> to submit</span>
              <span className="text-emerald-700 font-bold flex items-center gap-1"><span>🖨️</span> Thermal Print Ready</span>
            </div>

            <button
              type="submit"
              id="submitBtn"
              className="w-full py-4 px-6 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white font-black text-lg tracking-wide active:scale-[0.99] transition-all flex items-center justify-center gap-3 cursor-pointer shadow-sm"
            >
              <span>🎫 ASSIGN &amp; REGISTER CLIENT</span>
            </button>
          </form>
        </div>

        {/* Right: Real-time Stats & Recent Feed (2 cols) */}
        <div id="kioskStatsCard" className="md:col-span-2 space-y-6">

          {/* Quick Daily Counter */}
          <div className="flat-card rounded-2xl p-6 border-2 border-slate-200 flex items-center justify-between">
            <div>
              <p className="text-xs uppercase font-black text-slate-400 tracking-wider">Total Issued Today</p>
              <h3 id="dailyIssuedCount" className="text-4xl font-black text-blue-700 mt-1">{dailyIssued}</h3>
            </div>
            <div className="w-14 h-14 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center text-blue-700 text-2xl font-black">
              📋
            </div>
          </div>

          {/* Recent Tickets Stream */}
          <div className="flat-card rounded-2xl p-6 border-2 border-slate-200">
            <h4 className="text-sm font-black text-slate-900 mb-4 flex items-center justify-between">
              <span className="text-slate-800">Recent Tickets</span>
              <span className="text-xs font-bold text-slate-400">Latest 5</span>
            </h4>
            <div id="recentTicketsList" className="space-y-2.5">
              {recent === null ? (
                <div className="text-xs text-slate-400 text-center py-4 font-medium">Loading tickets...</div>
              ) : recent.length === 0 ? (
                <div className="text-xs text-slate-400 text-center py-4 font-medium">No clients currently waiting in queue.</div>
              ) : recent.map((t) => {
                const isCash = t.service_type === 'CASH'
                const isPrio = Number(t.is_priority) === 1
                const numBg = isCash ? 'bg-[#047857]' : 'bg-blue-700'
                return (
                  <div key={t.id} className="flex items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div className="flex items-center gap-2.5 min-w-0">
                      <span className={`w-8 h-8 rounded-lg ${numBg} text-white font-black flex items-center justify-center text-sm shrink-0`}>
                        #{pad2(t.ticket_num)}
                      </span>
                      <div className="min-w-0">
                        <div className="font-black text-slate-800 text-sm truncate">{t.first_name}</div>
                        <div className="flex flex-wrap items-center gap-1 mt-0.5">
                          {isCash ? (
                            <span className="text-[10px] px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 font-black">CASH</span>
                          ) : (
                            <span className="text-[10px] px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-300 font-black">PA</span>
                          )}
                          {isPrio ? (
                            <span className="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-400 font-black">
                              ★ {formatPriorityLabel(t.priority_type, t.priority_note)}
                            </span>
                          ) : null}
                        </div>
                      </div>
                    </div>
                    <div className="flex items-center gap-1.5 shrink-0">
                      <button
                        type="button"
                        onClick={() => openEditWaitingModal(t)}
                        title="Change Counter Type or Priority"
                        className="p-1 px-2 rounded-lg bg-white hover:bg-slate-200 border border-slate-300 text-slate-700 text-xs font-bold transition cursor-pointer"
                      >
                        ✎
                      </button>
                      <button
                        type="button"
                        onClick={() => reprintTicketById(t.id)}
                        title="Reprint Ticket Slip"
                        className="p-1 px-2 rounded-lg bg-white hover:bg-slate-200 border border-slate-300 text-slate-700 text-xs font-bold transition cursor-pointer"
                      >
                        🖨️
                      </button>
                    </div>
                  </div>
                )
              })}
            </div>
          </div>

        </div>

      </main>

      {/* Modal: Select Counter Type (PA Counter vs Cash Counter) */}
      {pendingPayload ? (
        <div id="counterTypeModal" className="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
          <div className="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
            <div className="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
              <div>
                <h3 className="text-base font-black tracking-tight">Select Counter Type</h3>
                <p className="text-xs text-slate-300 font-medium">Choose the serving lane for this client</p>
              </div>
              <button type="button" onClick={() => setPendingPayload(null)} className="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
            </div>
            <div className="p-6 space-y-4">
              {/* Client Summary */}
              <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                <div className="min-w-0">
                  <div className="text-[10px] uppercase font-black tracking-wider text-slate-400">Client Name</div>
                  <div id="ctSummaryName" className="text-base font-black text-slate-900 uppercase truncate">{pendingPayload.full_name}</div>
                </div>
                <div id="ctSummaryPriority" className="shrink-0">
                  {Number(pendingPayload.is_priority) === 1 ? (
                    <span className="text-[11px] font-black px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-400">
                      ★ PRIORITY – {formatPriorityLabel(pendingPayload.priority_type, pendingPayload.priority_note)}
                    </span>
                  ) : (
                    <span className="text-[11px] font-bold px-2.5 py-1 rounded-full bg-slate-200 text-slate-700">Regular Queue</span>
                  )}
                </div>
              </div>

              {/* Lane Buttons */}
              <div className="grid grid-cols-1 gap-3">
                <button
                  type="button"
                  id="btnSelectPA"
                  disabled={submitting}
                  onClick={() => submitTicketWithLane('PA')}
                  className={`w-full p-4 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white text-left transition shadow-sm active:scale-[0.99] cursor-pointer flex items-center justify-between gap-3 ${submitting ? 'opacity-50' : ''}`}
                >
                  <div className="flex items-center gap-3">
                    <span className="w-11 h-11 rounded-xl bg-white/15 flex items-center justify-center text-2xl shrink-0">🔵</span>
                    <div>
                      <div className="text-base font-black tracking-wide">PA COUNTER</div>
                      <div className="text-xs text-blue-100 font-semibold">Counter 1 &amp; Counter 2 • Public Assistance &amp; Claims</div>
                    </div>
                  </div>
                  <span className="text-xs font-black px-2 py-1 rounded bg-white/20">Press 1</span>
                </button>

                <button
                  type="button"
                  id="btnSelectCASH"
                  disabled={submitting}
                  onClick={() => submitTicketWithLane('CASH')}
                  className={`w-full p-4 rounded-xl bg-[#047857] hover:bg-emerald-800 text-white text-left transition shadow-sm active:scale-[0.99] cursor-pointer flex items-center justify-between gap-3 ${submitting ? 'opacity-50' : ''}`}
                >
                  <div className="flex items-center gap-3">
                    <span className="w-11 h-11 rounded-xl bg-white/15 flex items-center justify-center text-2xl shrink-0">💵</span>
                    <div>
                      <div className="text-base font-black tracking-wide">CASH COUNTER</div>
                      <div className="text-xs text-emerald-100 font-semibold">Cashier Station • Collections &amp; Check Releases</div>
                    </div>
                  </div>
                  <span className="text-xs font-black px-2 py-1 rounded bg-white/20">Press 2</span>
                </button>
              </div>

              <button
                type="button"
                onClick={() => setPendingPayload(null)}
                className="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 font-bold text-xs transition cursor-pointer"
              >
                Cancel &amp; Return to Form (Esc)
              </button>
            </div>
          </div>
        </div>
      ) : null}

      {/* Modal: Quick Edit Waiting Ticket (Lane / Priority) */}
      {editTarget ? (
        <div id="editWaitingModal" className="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
          <div className="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full shadow-2xl overflow-hidden">
            <div className="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
              <div>
                <h3 className="text-base font-black">Edit Waiting Ticket</h3>
                <p id="ewTicketSubtitle" className="text-xs text-slate-300 font-medium">
                  #{pad2(editTarget.ticket_num)} • {editTarget.full_name || editTarget.first_name}
                </p>
              </div>
              <button type="button" onClick={() => setEditTarget(null)} className="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
            </div>
            <div className="p-6 space-y-4">
              <div>
                <label className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Counter Type</label>
                <div className="grid grid-cols-2 gap-2">
                  <label className={`flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-black text-xs select-none transition ${editLane === 'PA' ? 'border-blue-700 bg-blue-600 text-white' : ''}`}>
                    <input type="radio" name="ew_service_type" value="PA" checked={editLane === 'PA'} onChange={() => setEditLane('PA')} className="hidden" />
                    <span>🔵 PA Counter</span>
                  </label>
                  <label className={`flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl border-2 border-slate-300 cursor-pointer font-black text-xs select-none transition ${editLane === 'CASH' ? 'border-emerald-700 bg-emerald-600 text-white' : ''}`}>
                    <input type="radio" name="ew_service_type" value="CASH" checked={editLane === 'CASH'} onChange={() => setEditLane('CASH')} className="hidden" />
                    <span>💵 Cash Counter</span>
                  </label>
                </div>
              </div>
              <div>
                <label className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Priority Lane</label>
                <select
                  id="ewPrioritySelect"
                  value={editPrio}
                  onChange={(e) => setEditPrio(e.target.value)}
                  className="w-full text-xs font-bold border-2 border-slate-300 rounded-xl px-3 py-2.5 focus:border-blue-700 focus:outline-none bg-white"
                >
                  <option value="NONE">Regular (None)</option>
                  <option value="PWD">★ PRIORITY — PWD</option>
                  <option value="SENIOR">★ PRIORITY — Senior Citizen</option>
                  <option value="PREGNANT">★ PRIORITY — Pregnant Woman</option>
                  <option value="OTHER">★ PRIORITY — Other</option>
                </select>
              </div>
              {editPrio === 'OTHER' ? (
                <div id="ewNoteWrap">
                  <label className="block text-[11px] font-bold text-slate-600 mb-1">Specify Other Priority</label>
                  <input
                    type="text"
                    id="ewPriorityNote"
                    maxLength={100}
                    placeholder="e.g. Carrying Infant"
                    value={editPrioNote}
                    onChange={(e) => setEditPrioNote(e.target.value)}
                    className="w-full text-xs font-bold border-2 border-slate-300 rounded-xl px-3 py-2 focus:border-blue-700 focus:outline-none"
                  />
                </div>
              ) : null}
              <div className="flex items-center gap-2 pt-2">
                <button type="button" onClick={() => setEditTarget(null)} className="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Cancel</button>
                <button type="button" onClick={saveEditWaitingTicket} className="flex-1 py-2.5 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer">Save Changes</button>
              </div>
            </div>
          </div>
        </div>
      ) : null}

      {/* Modal: Issued Ticket Display (Flat Light UI) */}
      {ticket ? (
        <div id="ticketModal" className="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
          <div className="bg-white border-2 border-slate-300 rounded-2xl p-8 max-w-sm w-full text-center shadow-xl">
            <div className="w-16 h-16 mx-auto rounded-full bg-emerald-50 border-2 border-emerald-500 text-emerald-600 flex items-center justify-center text-3xl mb-3 font-black">
              ✓
            </div>

            <span className="text-xs uppercase tracking-widest text-blue-700 font-black">PACD Client Registered</span>

            <div className="my-4 py-4 px-3 rounded-xl bg-slate-50 border border-slate-200">
              <div id="modalBadgesRow" className="flex flex-wrap items-center justify-center gap-1.5 mb-2">
                {ticket.service_type === 'CASH' ? (
                  <span className="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">💵 CASH COUNTER</span>
                ) : (
                  <span className="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-300">🔵 PA COUNTER</span>
                )}
                {Number(ticket.is_priority) === 1 ? (
                  <span className="text-[11px] font-black px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-400">
                    ★ PRIORITY – {formatPriorityLabel(ticket.priority_type, ticket.priority_note)}
                  </span>
                ) : null}
              </div>
              <div className="text-[11px] text-slate-400 font-bold uppercase tracking-wider mb-1">Queue Number</div>
              <div id="modalTicketNum" className="text-6xl font-black tracking-tight text-blue-800">#{pad2(ticket.ticket_num)}</div>
              <div id="modalClientName" className="text-xl font-black uppercase text-slate-900 mt-1">{ticket.full_name || ticket.first_name}</div>
              <div id="modalClientDetails" className="text-xs font-bold text-slate-500 mt-1">
                {ticket.gender} • {ticket.ofw_category}
                {ticket.contact_num ? ` • 📞 ${ticket.contact_num}` : ''}
                {Number(ticket.companion_count) > 0 ? ` • 👥 ${ticket.companion_count} companion${Number(ticket.companion_count) > 1 ? 's' : ''}` : ''}
              </div>
            </div>

            {/* Physical card prompt */}
            <div id="physicalPromptContainer" className="p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs font-black text-blue-900 mb-3 flex items-center justify-center gap-2">
              <span className="text-base">🏷️</span>
              <span>Physical Number: <b id="promptPhysicalNum" className="underline">#{pad2(ticket.ticket_num)}</b></span>
            </div>

            <div className="p-2.5 rounded-xl flat-brew-badge text-[11px] font-bold mb-4 flex items-center justify-center gap-1.5">
              <span>☕</span>
              <span>Enjoy a cup of coffee at <b>Migrant&apos;s Brew</b> while waiting!</span>
            </div>

            {/* Print & Close Controls */}
            <div className="grid grid-cols-2 gap-2.5">
              <button
                type="button"
                onClick={() => { populatePrintSlip(ticket); setTimeout(() => window.print(), 100) }}
                className="py-3 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition shadow-sm flex items-center justify-center gap-1.5 cursor-pointer"
              >
                <span>🖨️</span>
                <span>Print Slip (P)</span>
              </button>
              <button
                type="button"
                onClick={closeModal}
                className="py-3 px-3 rounded-xl bg-[#0038A8] hover:bg-blue-800 text-white font-black text-xs transition shadow-sm cursor-pointer"
              >
                <span>✓</span>
                <span>Done (Enter)</span>
              </button>
            </div>
          </div>
        </div>
      ) : null}

      {/* Dedicated Thermal Ticket Print Slip Area (Only printed by printer) */}
      <div id="ticketPrintArea">
        <div style={{ textAlign: 'center', fontFamily: "'Courier New', Courier, monospace", fontSize: '11px', lineHeight: 1.3, maxWidth: '270px', margin: '0 auto', color: '#000' }}>
          <div style={{ fontSize: '10px', fontWeight: 'bold', textTransform: 'uppercase' }}>Republic of the Philippines</div>
          <div style={{ fontSize: '12px', fontWeight: 900, textTransform: 'uppercase', marginTop: '2px' }}>Overseas Workers Welfare Administration</div>
          <div style={{ fontSize: '11px', fontWeight: 'bold', marginTop: '1px' }}>REGION 1 • PACD</div>
          <div style={{ fontSize: '10px', fontWeight: 'bold', marginTop: '1px' }}>☕ Migrant&apos;s Brew Lounge</div>

          <div style={{ borderBottom: '1px dashed #000', margin: '6px 0' }}></div>

          <div style={{ fontSize: '10px', textTransform: 'uppercase', fontWeight: 'bold', letterSpacing: '1px' }}>QUEUE TICKET NUMBER</div>
          <div id="printPriorityBanner" style={{ display: printData?.isPriority ? 'block' : 'none', fontSize: '12px', fontWeight: 900, border: '2px solid #000', padding: '3px 6px', margin: '5px auto 2px auto', textTransform: 'uppercase' }}>
            {printData?.priorityText || '★ PRIORITY LANE ★'}
          </div>
          <div id="printLaneBanner" style={{ fontSize: '11px', fontWeight: 900, textTransform: 'uppercase', marginTop: '3px' }}>{printData?.lane || 'PA COUNTER'}</div>
          <div id="printTicketNum" style={{ fontSize: '46px', fontWeight: 900, lineHeight: 1, margin: '6px 0', letterSpacing: '2px' }}>{printData?.num || '#00'}</div>
          <div id="printClientName" style={{ fontSize: '14px', fontWeight: 900, textTransform: 'uppercase', wordBreak: 'break-word' }}>{printData?.name || 'CLIENT NAME'}</div>
          <div id="printClientDetails" style={{ fontSize: '10px', fontWeight: 'bold', marginTop: '3px' }}>{printData?.details || 'Male • Land-Based'}</div>
          <div id="printTimestamp" style={{ fontSize: '10px', marginTop: '3px' }}>{printData?.timestamp || `${today}`}</div>

          <div style={{ borderBottom: '1px dashed #000', margin: '6px 0' }}></div>

          <div style={{ fontSize: '10px', fontWeight: 'bold', lineHeight: 1.3 }}>Please wait for your number to be called on the TV display screen.</div>
          <div style={{ fontSize: '10px', marginTop: '3px' }}>Enjoy complimentary coffee &amp; refreshments at Migrant&apos;s Brew while waiting!</div>

          <div style={{ borderBottom: '1px dashed #000', margin: '6px 0' }}></div>

          <div style={{ fontSize: '9px', fontWeight: 'bold', textTransform: 'uppercase', letterSpacing: '0.5px' }}>Alagang OWWA • Serving Our OFWs</div>
        </div>
      </div>

      {/* Footer */}
      <footer className="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration • PACD &amp; Migrant&apos;s Brew Registration
      </footer>
    </div>
  )
}
