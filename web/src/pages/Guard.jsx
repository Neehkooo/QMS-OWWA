import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { usePolling } from '../lib/usePolling'
import { priorityLabel, pad2, fmtTime } from '../lib/format'

const PRIORITY_TYPES = [
  ['PWD', 'PWD'],
  ['SENIOR', 'Senior Citizen'],
  ['PREGNANT', 'Pregnant'],
  ['OTHER', 'Other'],
]

const emptyForm = {
  full_name: '',
  contact_num: '',
  companion_count: '',
  gender: 'Male',
  ofw_category: 'Land-Based',
  service_type: 'PA',
  is_priority: false,
  priority_type: 'PWD',
  priority_note: '',
}

function Field({ label, children }) {
  return (
    <label className="block">
      <span className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">{label}</span>
      {children}
    </label>
  )
}

const inputCls =
  'w-full text-sm font-semibold border-2 border-slate-300 rounded-xl px-3 py-2.5 focus:border-blue-700 focus:outline-none bg-white'

export default function Guard() {
  const [form, setForm] = useState(emptyForm)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [ticket, setTicket] = useState(null)
  const [recent, setRecent] = useState([])
  const [editing, setEditing] = useState(null)
  const [editForm, setEditForm] = useState(null)
  const [editError, setEditError] = useState('')

  const set = (key, value) => setForm((f) => ({ ...f, [key]: value }))

  async function loadRecent() {
    const r = await api.getDisplayState()
    if (r.success) setRecent(r.recent_waiting || [])
  }
  usePolling(loadRecent, 4000)

  async function submit(e) {
    e.preventDefault()
    setError('')
    if (!form.full_name.trim()) {
      setError('Please enter client name.')
      return
    }
    setBusy(true)
    const r = await api.issueTicket({
      full_name: form.full_name,
      contact_num: form.contact_num,
      companion_count: Number(form.companion_count) || 0,
      gender: form.gender,
      ofw_category: form.ofw_category,
      service_type: form.service_type,
      is_priority: form.is_priority ? 1 : 0,
      priority_type: form.is_priority ? form.priority_type : '',
      priority_note: form.is_priority && form.priority_type === 'OTHER' ? form.priority_note : '',
    })
    setBusy(false)
    if (r.success) {
      setTicket(r.data)
      setForm(emptyForm)
      loadRecent()
    } else {
      setError(r.message || 'Could not issue the ticket.')
    }
  }

  function openEdit(t) {
    setEditing(t)
    setEditError('')
    setEditForm({
      service_type: t.service_type || 'PA',
      is_priority: Number(t.is_priority) === 1,
      priority_type: t.priority_type || 'PWD',
      priority_note: t.priority_note || '',
    })
  }

  async function saveEdit() {
    if (!editing || !editForm) return
    const r = await api.updateWaitingTicket({
      queue_id: editing.id,
      service_type: editForm.service_type,
      is_priority: editForm.is_priority ? 1 : 0,
      priority_type: editForm.is_priority ? editForm.priority_type : '',
      priority_note: editForm.is_priority && editForm.priority_type === 'OTHER' ? editForm.priority_note : '',
    })
    if (r.success) {
      setEditing(null)
      setEditForm(null)
      loadRecent()
    } else {
      setEditError(r.message || 'Could not update the ticket.')
    }
  }

  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-blue-900 text-white no-print">
        <div className="max-w-6xl mx-auto px-4 py-3 flex items-center gap-3">
          <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-10 w-10 rounded-full bg-white p-1 object-contain" />
          <div className="flex-1">
            <div className="text-[10px] font-bold uppercase tracking-widest text-blue-200">Overseas Workers Welfare Administration · Region 1</div>
            <div className="font-black leading-tight">PACD &amp; Migrant&apos;s Brew Queuing System</div>
          </div>
          <Link to="/" className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-2">Home</Link>
        </div>
      </header>

      <main className="max-w-6xl mx-auto px-4 py-6 grid gap-6 lg:grid-cols-3">
        <section className="lg:col-span-2 no-print">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 md:p-6">
            <div className="text-[11px] font-black uppercase tracking-widest text-blue-700">Guard Kiosk</div>
            <h2 className="text-2xl md:text-3xl font-black text-slate-900 mt-1">Issue Queue Ticket</h2>
            <p className="text-xs text-slate-500 mt-1">Enter the client details, then give the printed slip.</p>

            {ticket ? (
              <div className="mt-6">
                <div id="ticket-slip" className="bg-blue-50 border-2 border-blue-700 rounded-2xl p-6 text-center">
                  <div className="text-[10px] font-black uppercase tracking-widest text-blue-700">OWWA Region 1 · PACD &amp; Migrant&apos;s Brew</div>
                  <div className="text-xs text-slate-500 mt-1">Queue Ticket</div>
                  <div className="text-6xl font-black text-blue-900 my-3">{pad2(ticket.ticket_num)}</div>
                  <div className="text-lg font-black text-slate-900">{ticket.full_name}</div>
                  <div className="text-xs text-slate-600 mt-1">
                    {ticket.service_type === 'CASH' ? 'Cash Counter' : 'Counter 1 & 2 (PA)'}
                    {ticket.companion_count > 0 ? ` · ${ticket.companion_count} companion(s)` : ''}
                  </div>
                  {ticket.is_priority ? (
                    <div className="inline-block mt-2 text-[11px] font-black bg-amber-400 text-amber-950 px-2 py-1 rounded">
                      ★ PRIORITY · {priorityLabel(ticket.priority_type, ticket.priority_note)}
                    </div>
                  ) : null}
                  <div className="text-[11px] text-slate-500 mt-3">
                    Issued {ticket.created_at} · Waiting in this lane: {ticket.waiting_count}
                  </div>
                </div>

                <div className="flex flex-wrap gap-3 mt-4 no-print">
                  <button onClick={() => window.print()} className="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-black hover:bg-slate-800">
                    Print Ticket
                  </button>
                  <button onClick={() => setTicket(null)} className="px-4 py-2.5 rounded-xl bg-blue-700 text-white text-sm font-black hover:bg-blue-800">
                    Issue Another Ticket
                  </button>
                </div>
              </div>
            ) : (
              <form onSubmit={submit} className="mt-5 grid gap-4 md:grid-cols-2">
                <div className="md:col-span-2">
                  <Field label="Client Full Name *">
                    <input className={inputCls} placeholder="e.g. JUAN DELA CRUZ" value={form.full_name}
                      onChange={(e) => set('full_name', e.target.value.toUpperCase())} autoComplete="off" />
                  </Field>
                </div>

                <Field label="Contact Number">
                  <input className={inputCls} placeholder="09XX-XXX-XXXX" value={form.contact_num}
                    onChange={(e) => set('contact_num', e.target.value)} inputMode="tel" autoComplete="off" />
                </Field>

                <Field label="Companions">
                  <input className={inputCls} type="number" min="0" placeholder="e.g. 1, 2, 3..." value={form.companion_count}
                    onChange={(e) => set('companion_count', e.target.value)} />
                </Field>

                <Field label="Gender">
                  <select className={inputCls} value={form.gender} onChange={(e) => set('gender', e.target.value)}>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                  </select>
                </Field>

                <Field label="OFW Category">
                  <select className={inputCls} value={form.ofw_category} onChange={(e) => set('ofw_category', e.target.value)}>
                    <option value="Land-Based">Land-Based</option>
                    <option value="Sea-Based">Sea-Based</option>
                  </select>
                </Field>

                <div className="md:col-span-2">
                  <Field label="Counter Type">
                    <div className="grid gap-3 sm:grid-cols-2">
                      <button type="button" onClick={() => set('service_type', 'PA')}
                        className={`text-left rounded-xl border-2 px-4 py-3 ${form.service_type === 'PA' ? 'border-blue-700 bg-blue-50' : 'border-slate-300 bg-white'}`}>
                        <div className="font-black text-sm text-slate-900">PA · Public Assistance &amp; Claims</div>
                        <div className="text-[11px] text-slate-500">Counter 1 &amp; Counter 2</div>
                      </button>
                      <button type="button" onClick={() => set('service_type', 'CASH')}
                        className={`text-left rounded-xl border-2 px-4 py-3 ${form.service_type === 'CASH' ? 'border-amber-600 bg-amber-50' : 'border-slate-300 bg-white'}`}>
                        <div className="font-black text-sm text-slate-900">CASH · Cash Counter</div>
                        <div className="text-[11px] text-slate-500">Counter 3</div>
                      </button>
                    </div>
                  </Field>
                </div>

                <div className="md:col-span-2 rounded-xl border-2 border-slate-200 p-4">
                  <label className="flex items-center gap-2 text-sm font-black text-slate-800">
                    <input type="checkbox" checked={form.is_priority} onChange={(e) => set('is_priority', e.target.checked)} className="h-4 w-4" />
                    Priority client
                  </label>
                  {form.is_priority ? (
                    <div className="grid gap-3 sm:grid-cols-2 mt-3">
                      <Field label="Priority Category">
                        <select className={inputCls} value={form.priority_type} onChange={(e) => set('priority_type', e.target.value)}>
                          {PRIORITY_TYPES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                      </Field>
                      {form.priority_type === 'OTHER' ? (
                        <Field label="Reason">
                          <input className={inputCls} maxLength={100} placeholder="e.g. Carrying Infant"
                            value={form.priority_note} onChange={(e) => set('priority_note', e.target.value)} />
                        </Field>
                      ) : null}
                    </div>
                  ) : null}
                </div>

                {error ? (
                  <div className="md:col-span-2 text-sm font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2">{error}</div>
                ) : null}

                <div className="md:col-span-2">
                  <button disabled={busy} type="submit"
                    className="w-full py-3.5 rounded-xl bg-blue-700 text-white font-black text-base hover:bg-blue-800 disabled:opacity-60">
                    {busy ? 'Issuing ticket...' : 'Issue Queue Ticket'}
                  </button>
                </div>
              </form>
            )}
          </div>
        </section>

        <aside className="no-print">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <h3 className="font-black text-slate-900">Recent Waiting Tickets</h3>
            <p className="text-[11px] text-slate-500 mb-3">Late changes? Set the lane or priority before the counter calls it.</p>
            {recent.length === 0 ? (
              <div className="text-xs text-slate-400 py-6 text-center">No waiting tickets.</div>
            ) : (
              <ul className="space-y-2">
                {recent.map((t) => (
                  <li key={t.id} className="flex items-center gap-2 border border-slate-200 rounded-xl px-3 py-2">
                    <span className="font-black text-blue-800 w-8">{pad2(t.ticket_num)}</span>
                    <div className="flex-1 min-w-0">
                      <div className="text-xs font-bold truncate text-slate-800">{t.first_name}</div>
                      <div className="text-[10px] text-slate-500">
                        {t.service_type === 'CASH' ? 'Cash' : 'PA'} · {fmtTime(t.created_at)}
                        {Number(t.is_priority) === 1 ? ' · ★ ' + priorityLabel(t.priority_type, t.priority_note) : ''}
                      </div>
                    </div>
                    <button onClick={() => openEdit(t)} className="text-[11px] font-black text-blue-700 hover:underline">Edit</button>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </aside>
      </main>

      {editing && editForm ? (
        <div className="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4 no-print">
          <div className="bg-white rounded-2xl w-full max-w-md p-5 shadow-xl">
            <div className="flex items-center justify-between mb-3">
              <h3 className="font-black text-slate-900">Ticket #{pad2(editing.ticket_num)} · {editing.first_name}</h3>
              <button onClick={() => { setEditing(null); setEditForm(null) }} className="text-slate-400 hover:text-slate-700 text-xl leading-none">×</button>
            </div>
            <div className="grid gap-3">
              <Field label="Counter Type">
                <select className={inputCls} value={editForm.service_type}
                  onChange={(e) => setEditForm({ ...editForm, service_type: e.target.value })}>
                  <option value="PA">PA · Counter 1 &amp; 2</option>
                  <option value="CASH">CASH · Cash Counter</option>
                </select>
              </Field>
              <label className="flex items-center gap-2 text-sm font-black text-slate-800">
                <input type="checkbox" checked={editForm.is_priority}
                  onChange={(e) => setEditForm({ ...editForm, is_priority: e.target.checked })} className="h-4 w-4" />
                Priority client
              </label>
              {editForm.is_priority ? (
                <div className="grid gap-3 sm:grid-cols-2">
                  <Field label="Priority Category">
                    <select className={inputCls} value={editForm.priority_type}
                      onChange={(e) => setEditForm({ ...editForm, priority_type: e.target.value })}>
                      {PRIORITY_TYPES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                    </select>
                  </Field>
                  {editForm.priority_type === 'OTHER' ? (
                    <Field label="Reason">
                      <input className={inputCls} maxLength={100} value={editForm.priority_note}
                        onChange={(e) => setEditForm({ ...editForm, priority_note: e.target.value })} />
                    </Field>
                  ) : null}
                </div>
              ) : null}
              {editError ? <div className="text-xs font-bold text-red-700">{editError}</div> : null}
              <div className="flex gap-2 justify-end pt-1">
                <button onClick={() => { setEditing(null); setEditForm(null) }}
                  className="px-4 py-2 rounded-xl border border-slate-300 text-sm font-bold text-slate-700">Cancel</button>
                <button onClick={saveEdit} className="px-4 py-2 rounded-xl bg-blue-700 text-white text-sm font-black hover:bg-blue-800">Save</button>
              </div>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  )
}
