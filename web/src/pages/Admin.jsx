import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { nowStamp, counterLabel } from '../lib/format'
import { downloadFile } from '../lib/csv'

const TOKEN_KEY = 'qms_admin_token'

const inputCls =
  'w-full text-sm font-semibold border-2 border-slate-300 rounded-xl px-3 py-2.5 focus:border-blue-700 focus:outline-none bg-white'

function Stat({ label, value, tone = 'text-slate-900' }) {
  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
      <div className={`text-2xl font-black ${tone}`}>{value}</div>
      <div className="text-[10px] font-black uppercase tracking-wider text-slate-500 mt-0.5">{label}</div>
    </div>
  )
}

export default function Admin() {
  const [token, setToken] = useState(() => localStorage.getItem(TOKEN_KEY) || '')
  const [hasAdmin, setHasAdmin] = useState(null)
  const [stats, setStats] = useState(null)
  const [form, setForm] = useState({ username: '', full_name: '', password: '' })
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [busy, setBusy] = useState('')

  const [resetEnabled, setResetEnabled] = useState(true)
  const [resetTime, setResetTime] = useState('08:00')
  const [officerEdits, setOfficerEdits] = useState({})
  const [wipePassword, setWipePassword] = useState('')
  const [restorePassword, setRestorePassword] = useState('')
  const [restoreFile, setRestoreFile] = useState(null)
  const [restoreData, setRestoreData] = useState(null)
  const [gsheetId, setGsheetId] = useState('')

  useEffect(() => {
    api.admin.status().then((r) => {
      if (r.success) setHasAdmin(Boolean(r.has_admin))
    })
    api.getSettings().then((r) => {
      if (r.success && r.settings?.gsheet_id) setGsheetId(r.settings.gsheet_id)
    })
  }, [])

  useEffect(() => {
    if (token) loadStats(token)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  function clearSession() {
    localStorage.removeItem(TOKEN_KEY)
    setToken('')
    setStats(null)
  }

  async function loadStats(t) {
    const r = await api.admin.stats(t)
    if (r.unauthorized) {
      clearSession()
      return
    }
    if (r.success) {
      setStats(r.stats)
      setResetEnabled(Boolean(r.stats.auto_reset.enabled))
      setResetTime(r.stats.auto_reset.time || '08:00')
      const edits = {}
      for (const c of r.stats.counters || []) edits[c.id] = c.duty_officer || ''
      setOfficerEdits(edits)
    } else {
      setError(r.message || 'Could not load admin data.')
    }
  }

  async function submitAuth(e) {
    e.preventDefault()
    setError('')
    setMessage('')
    setBusy('auth')
    const r = hasAdmin
      ? await api.admin.login({ username: form.username, password: form.password })
      : await api.admin.register({ username: form.username, full_name: form.full_name, password: form.password })
    setBusy('')
    if (r.success) {
      localStorage.setItem(TOKEN_KEY, r.token)
      setToken(r.token)
      setMessage(r.message || 'Signed in.')
      setForm({ username: '', full_name: '', password: '' })
      loadStats(r.token)
    } else {
      setError(r.message || 'Could not sign in.')
    }
  }

  async function logout() {
    if (token) await api.admin.logout(token)
    clearSession()
    setMessage('')
  }

  async function run(label, fn) {
    setBusy(label)
    setError('')
    setMessage('')
    const r = await fn()
    setBusy('')
    if (r.unauthorized) {
      clearSession()
      setError('Your session ended. Please log in again.')
      return r
    }
    if (r.success) {
      setMessage(r.message || 'Saved.')
      if (token) loadStats(token)
    } else {
      setError(r.message || 'The action failed.')
    }
    return r
  }

  async function downloadBackup() {
    setBusy('backup')
    setError('')
    const r = await api.admin.backup(token)
    setBusy('')
    if (r.unauthorized) { clearSession(); return }
    if (!r.success) { setError(r.message || 'Backup failed.'); return }
    downloadFile(`qms_backup_${nowStamp()}.json`, JSON.stringify(r.backup, null, 2), 'application/json')
    setMessage('Backup file downloaded.')
  }

  async function onRestoreFileChange(e) {
    const file = e.target.files?.[0] || null
    setRestoreFile(file)
    setRestoreData(null)
    if (!file) return
    if (file.name.toLowerCase().endsWith('.gz')) {
      setError('This is a compressed backup (.gz). Restore it from the PHP admin page, or use an uncompressed .json backup here.')
      return
    }
    try {
      const text = await file.text()
      setRestoreData(JSON.parse(text))
      setError('')
    } catch {
      setError('This file is not readable JSON.')
      setRestoreFile(null)
    }
  }

  async function restoreBackup() {
    if (!restoreData) { setError('Please choose a backup file to restore.'); return }
    if (!restorePassword) { setError('Enter your admin password to restore a backup.'); return }
    if (!window.confirm('Restore this backup? All current data in the backup tables will be replaced.')) return
    const r = await run('restore', () => api.admin.restore(token, restorePassword, restoreData))
    if (r.success) {
      setRestorePassword('')
      setRestoreFile(null)
      setRestoreData(null)
    }
  }

  if (!token) {
    return (
      <div className="min-h-screen bg-slate-100">
        <header className="bg-blue-900 text-white">
          <div className="max-w-6xl mx-auto px-4 py-3 flex items-center gap-3">
            <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-9 w-9 rounded-full bg-white p-1 object-contain" />
            <div className="flex-1 font-black">Admin</div>
            <Link to="/" className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-1.5">Home</Link>
          </div>
        </header>
        <main className="max-w-md mx-auto px-4 py-10">
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h1 className="font-black text-lg text-slate-900">
              {hasAdmin ? 'Administrator Login' : 'Create Administrator Account'}
            </h1>
            <p className="text-xs text-slate-500 mt-1">
              {hasAdmin ? 'Sign in with your admin account.' : 'No admin exists yet. Create the first account.'}
            </p>
            <form onSubmit={submitAuth} className="grid gap-3 mt-4">
              <label className="block">
                <span className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">Username</span>
                <input className={inputCls} value={form.username} onChange={(e) => setForm({ ...form, username: e.target.value })} autoComplete="username" />
              </label>
              {!hasAdmin ? (
                <label className="block">
                  <span className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">Full Name</span>
                  <input className={inputCls} value={form.full_name} onChange={(e) => setForm({ ...form, full_name: e.target.value })} />
                </label>
              ) : null}
              <label className="block">
                <span className="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">Password</span>
                <input type="password" className={inputCls} value={form.password}
                  onChange={(e) => setForm({ ...form, password: e.target.value })} autoComplete="current-password" />
              </label>
              {error ? <div className="text-sm font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2">{error}</div> : null}
              {message ? <div className="text-sm font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2">{message}</div> : null}
              <button type="submit" disabled={busy === 'auth'}
                className="w-full py-3 rounded-xl bg-blue-700 text-white font-black hover:bg-blue-800 disabled:opacity-60">
                {busy === 'auth' ? 'Please wait...' : hasAdmin ? 'Log In' : 'Create Account'}
              </button>
            </form>
          </div>
        </main>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-blue-900 text-white">
        <div className="max-w-6xl mx-auto px-4 py-3 flex items-center gap-3">
          <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-9 w-9 rounded-full bg-white p-1 object-contain" />
          <div className="flex-1">
            <div className="text-[10px] font-bold uppercase tracking-widest text-blue-200">OWWA Region 1 · PACD &amp; Migrant&apos;s Brew</div>
            <div className="font-black leading-tight">Admin</div>
          </div>
          {stats?.current_admin?.full_name ? (
            <span className="text-xs font-bold bg-white/10 rounded-lg px-3 py-1.5">👤 {stats.current_admin.full_name}</span>
          ) : null}
          <Link to="/" className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-1.5">Home</Link>
          <button onClick={logout} className="text-xs font-bold bg-white text-blue-900 hover:bg-blue-50 rounded-lg px-3 py-1.5">Log Out</button>
        </div>
      </header>

      <main className="max-w-6xl mx-auto px-4 py-5 space-y-5">
        {error ? <div className="text-sm font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2">{error}</div> : null}
        {message ? <div className="text-sm font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2">{message}</div> : null}

        {stats ? (
          <>
            <div className="grid gap-3 grid-cols-2 md:grid-cols-3 lg:grid-cols-6">
              <Stat label="Tickets Today" value={stats.tickets_today} />
              <Stat label="Waiting Today" value={stats.waiting_today} tone="text-blue-700" />
              <Stat label="Served Today" value={stats.served_today} tone="text-emerald-700" />
              <Stat label="Services Today" value={stats.services_today} />
              <Stat label="All-Time Tickets" value={stats.all_time_tickets} />
              <Stat label="All-Time Services" value={stats.all_time_services} />
            </div>

            <section className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <h2 className="font-black text-slate-900">Counter Stations</h2>
              <p className="text-xs text-slate-500 mb-3">Set the duty officer for each station.</p>
              <div className="grid gap-3 md:grid-cols-3">
                {(stats.counters || []).map((c) => (
                  <div key={c.id} className="rounded-xl border border-slate-200 p-3">
                    <div className="font-black text-sm text-slate-900">{counterLabel(c.id)}</div>
                    <input className={`${inputCls} mt-2`} placeholder="Duty officer name"
                      value={officerEdits[c.id] ?? ''}
                      onChange={(e) => setOfficerEdits({ ...officerEdits, [c.id]: e.target.value })} />
                    <button
                      onClick={() => run(`officer-${c.id}`, () => api.admin.setDutyOfficer(token, c.id, officerEdits[c.id] || ''))}
                      disabled={Boolean(busy)}
                      className="mt-2 w-full py-2 rounded-xl bg-blue-700 text-white text-xs font-black hover:bg-blue-800 disabled:opacity-60">
                      Save Officer
                    </button>
                  </div>
                ))}
              </div>
              <button onClick={() => run('reset-officers', () => api.admin.resetDutyOfficers(token))} disabled={Boolean(busy)}
                className="mt-3 px-4 py-2.5 rounded-xl border-2 border-slate-300 text-slate-800 text-xs font-black hover:border-slate-500 disabled:opacity-60">
                Reset All Duty Officers
              </button>
            </section>

            <section className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <h2 className="font-black text-slate-900">Daily 8:00 AM Auto-Reset</h2>
              <p className="text-xs text-slate-500 mb-3">
                Last reset: {stats.auto_reset.last_date || '—'} {stats.auto_reset.last_time ? `· ${stats.auto_reset.last_time}` : ''}
              </p>
              <div className="flex flex-wrap items-end gap-3">
                <label className="flex items-center gap-2 text-sm font-black text-slate-800 pb-2">
                  <input type="checkbox" className="h-4 w-4" checked={resetEnabled} onChange={(e) => setResetEnabled(e.target.checked)} />
                  Enabled
                </label>
                <label className="block">
                  <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Reset Time</span>
                  <input type="time" className={`${inputCls} w-36`} value={resetTime} onChange={(e) => setResetTime(e.target.value)} />
                </label>
                <button onClick={() => run('auto-reset-save', () => api.admin.saveAutoReset(token, resetEnabled, resetTime))}
                  disabled={Boolean(busy)}
                  className="px-4 py-2.5 rounded-xl bg-blue-700 text-white text-sm font-black hover:bg-blue-800 disabled:opacity-60">
                  Save Auto-Reset
                </button>
                <button onClick={() => {
                  if (window.confirm('Run the Daily 8:00 AM Reset now?'))
                    run('8am', () => api.admin.trigger8amReset(token))
                }} disabled={Boolean(busy)}
                  className="px-4 py-2.5 rounded-xl border-2 border-amber-400 text-amber-800 text-sm font-black hover:bg-amber-50 disabled:opacity-60">
                  Run 8:00 AM Reset Now
                </button>
              </div>
            </section>

            <section className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <h2 className="font-black text-slate-900">Queue Maintenance</h2>
              <div className="flex flex-wrap gap-3 mt-3">
                <button onClick={() => {
                  if (window.confirm("Reset today's queue and service logs? Ticket numbering starts again at #1 today."))
                    run('reset-today', () => api.admin.resetToday(token))
                }} disabled={Boolean(busy)}
                  className="px-4 py-2.5 rounded-xl bg-rose-600 text-white text-sm font-black hover:bg-rose-700 disabled:opacity-60">
                  Reset Today&apos;s Queue
                </button>
                <button onClick={() => run('clear-test', () => api.admin.clearTestData(token))} disabled={Boolean(busy)}
                  className="px-4 py-2.5 rounded-xl border-2 border-slate-300 text-slate-800 text-sm font-black hover:border-slate-500 disabled:opacity-60">
                  Clear Sample Test Data
                </button>
              </div>

              <div className="mt-5 border-t border-slate-200 pt-4">
                <h3 className="font-black text-sm text-slate-900">Factory Reset</h3>
                <p className="text-xs text-slate-500 mb-2">Deletes all queue tickets and service logs. This cannot be undone.</p>
                <div className="flex flex-wrap gap-2">
                  <input type="password" className={`${inputCls} max-w-xs`} placeholder="Admin password to confirm"
                    value={wipePassword} onChange={(e) => setWipePassword(e.target.value)} />
                  <button onClick={() => {
                    if (window.confirm('Factory reset deletes ALL ticket and service data. Continue?'))
                      run('wipe', () => api.admin.wipeAllData(token, wipePassword)).then((r) => { if (r?.success) setWipePassword('') })
                  }} disabled={Boolean(busy)}
                    className="px-4 py-2.5 rounded-xl bg-rose-700 text-white text-sm font-black hover:bg-rose-800 disabled:opacity-60">
                    Factory Reset
                  </button>
                </div>
              </div>
            </section>

            <section className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <h2 className="font-black text-slate-900">Backup &amp; Restore</h2>
              <p className="text-xs text-slate-500 mt-1">
                The backup has all queue tickets, service logs, the 34-service catalog, settings, counters, duty officers and events. Admin logins are not in the file.
              </p>

              <div className="mt-4">
                <button onClick={downloadBackup} disabled={Boolean(busy)}
                  className="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-black hover:bg-slate-800 disabled:opacity-60">
                  {busy === 'backup' ? 'Preparing...' : 'Download Backup File'}
                </button>
              </div>

              <div className="mt-4 border-t border-slate-200 pt-4">
                <h3 className="font-black text-sm text-slate-900">Restore From Backup</h3>
                <p className="text-xs text-slate-500 mb-2">Choose an uncompressed <code>.json</code> QMS backup file. Enter your admin password to confirm.</p>
                <div className="flex flex-wrap items-center gap-2">
                  <input type="file" accept=".json,application/json" onChange={onRestoreFileChange} className="text-xs" />
                  <input type="password" className={`${inputCls} max-w-xs`} placeholder="Admin password to confirm"
                    value={restorePassword} onChange={(e) => setRestorePassword(e.target.value)} />
                  <button onClick={restoreBackup} disabled={Boolean(busy) || !restoreData}
                    className="px-4 py-2.5 rounded-xl bg-rose-700 text-white text-sm font-black hover:bg-rose-800 disabled:opacity-50">
                    {busy === 'restore' ? 'Restoring...' : 'Restore Backup'}
                  </button>
                </div>
                {restoreFile && restoreData ? (
                  <div className="text-[11px] text-slate-500 mt-1">
                    Selected: {restoreFile.name} · generated {restoreData.generated_at || 'unknown'} by {restoreData.generated_by || 'unknown'}
                  </div>
                ) : null}
              </div>
            </section>

            <section className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <h2 className="font-black text-slate-900">Google Sheet ID</h2>
              <p className="text-xs text-slate-500 mb-2">
                Used by the PHP/WAMP server for Google Sheets sync. The Google sync button itself stays on the PHP admin page.
              </p>
              <div className="flex flex-wrap gap-2">
                <input className={`${inputCls} max-w-lg`} value={gsheetId} onChange={(e) => setGsheetId(e.target.value)} />
                <button onClick={async () => {
                  const r = await api.saveSetting('gsheet_id', gsheetId)
                  if (r.success) { setMessage(r.message || 'Saved.'); setError('') }
                  else { setError(r.message || 'Could not save.') }
                }} className="px-4 py-2.5 rounded-xl bg-blue-700 text-white text-sm font-black hover:bg-blue-800">
                  Save Sheet ID
                </button>
              </div>
            </section>

            <section className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
              <h2 className="font-black text-slate-900">Administrators</h2>
              <div className="overflow-x-auto mt-2">
                <table className="w-full text-xs">
                  <thead className="bg-slate-100 text-slate-600">
                    <tr>
                      {['Username', 'Full Name', 'Created', 'Last Login'].map((h) => (
                        <th key={h} className="px-3 py-2 text-left font-black uppercase tracking-wider text-[10px]">{h}</th>
                      ))}
                    </tr>
                  </thead>
                  <tbody>
                    {(stats.admins || []).map((a) => (
                      <tr key={a.id} className="border-t border-slate-100">
                        <td className="px-3 py-2 font-black text-slate-800">{a.username}</td>
                        <td className="px-3 py-2">{a.full_name}</td>
                        <td className="px-3 py-2">{a.created_at || '—'}</td>
                        <td className="px-3 py-2">{a.last_login || '—'}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </section>
          </>
        ) : !error ? (
          <div className="text-sm text-slate-500">Loading admin data...</div>
        ) : null}
      </main>
    </div>
  )
}
