import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { nowStamp } from '../lib/format'
import { downloadFile } from '../lib/csv'
import { parseDutyOfficerFile } from '../lib/excel'

const TOKEN_KEY = 'qms_admin_token'

const authInputCls =
  'w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-blue-700 focus:outline-none'

function fmtStamp(v) {
  if (!v) return '-'
  const s = String(v)
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/)
  if (!m) return s
  const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]), Number(m[4]), Number(m[5]))
  return d.toLocaleString()
}

function totalRows(counts) {
  if (!counts || typeof counts !== 'object') return 0
  return Object.values(counts).reduce((a, b) => a + (Number(b) || 0), 0)
}

export default function Admin() {
  const [token, setToken] = useState(() => localStorage.getItem(TOKEN_KEY) || '')
  const [statusLoaded, setStatusLoaded] = useState(false)
  const [hasAdmin, setHasAdmin] = useState(false)
  const [adminName, setAdminName] = useState('')
  const [stats, setStats] = useState(null)
  const [statusError, setStatusError] = useState(false)

  // Auth forms
  const [reg, setReg] = useState({ full_name: '', username: '', password: '', confirm: '' })
  const [login, setLogin] = useState({ username: '', password: '' })
  const [authBusy, setAuthBusy] = useState(false)

  // Admin account credentials form
  const [cred, setCred] = useState({ full_name: '', username: '', current: '', next: '', confirm: '' })
  const [credBusy, setCredBusy] = useState(false)

  // Auto reset controls
  const [resetEnabled, setResetEnabled] = useState(true)
  const [resetTime, setResetTime] = useState('08:00')

  // Wipe / restore
  const [wipeModal, setWipeModal] = useState(false)
  const [wipePassword, setWipePassword] = useState('')
  const [restorePassword, setRestorePassword] = useState('')
  const [restoreFile, setRestoreFile] = useState(null)
  const [restoreData, setRestoreData] = useState(null)
  const [lastBackupInfo, setLastBackupInfo] = useState('No backup downloaded in this session yet')
  const [backups, setBackups] = useState([])
  const [roster, setRoster] = useState([])
  const rosterInputRef = useRef(null)

  const [busy, setBusy] = useState('')

  function checkAdminStatus(t) {
    api.admin.status().then((r) => {
      setStatusLoaded(true)
      setStatusError(!r.success)
      if (r.success) {
        setHasAdmin(Boolean(r.has_admin))
        if (r.admin_name) setAdminName(r.admin_name)
      }
      if (t) loadAdminStats(t)
    })
  }

  useEffect(() => {
    checkAdminStatus(token)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  function clearSession() {
    localStorage.removeItem(TOKEN_KEY)
    setToken('')
    setStats(null)
  }

  async function loadAdminStats(t = token) {
    if (!t) return
    const r = await api.admin.stats(t)
    if (r.unauthorized) {
      clearSession()
      return
    }
    if (r.success && r.stats) {
      const s = r.stats
      setStats(s)
      if (s.current_admin?.full_name) setAdminName(s.current_admin.full_name)
      if (s.current_admin) {
        setCred((prev) => ({
          ...prev,
          full_name: prev.full_name || s.current_admin.full_name || '',
          username: prev.username || s.current_admin.username || '',
        }))
      }
      if (s.auto_reset) {
        setResetEnabled(Boolean(s.auto_reset.enabled))
        setResetTime(s.auto_reset.time || '08:00')
      }
      loadBackups(t)
      loadRoster()
    }
  }

  async function loadRoster() {
    const r = await api.getDutyOfficers()
    if (r.success) setRoster(r.officers || [])
  }

  async function loadBackups(t = token) {
    if (!t) return
    const r = await api.admin.listBackups(t)
    if (r.unauthorized) { clearSession(); return }
    if (r.success) setBackups(r.backups || [])
  }

  async function handleRegister(e) {
    e.preventDefault()
    if (reg.password !== reg.confirm) {
      alert('Passwords do not match. Please re-enter.')
      return
    }
    setAuthBusy(true)
    const r = await api.admin.register({
      full_name: reg.full_name.trim(),
      username: reg.username.trim(),
      password: reg.password,
    })
    setAuthBusy(false)
    if (r.success) {
      alert('✓ ' + (r.message || 'Account created.'))
      if (r.token) {
        localStorage.setItem(TOKEN_KEY, r.token)
        setToken(r.token)
        loadAdminStats(r.token)
      }
      setReg({ full_name: '', username: '', password: '', confirm: '' })
      checkAdminStatus(r.token)
    } else {
      alert(r.message || 'Registration failed')
    }
  }

  async function handleLogin(e) {
    e.preventDefault()
    setAuthBusy(true)
    const r = await api.admin.login({ username: login.username.trim(), password: login.password })
    setAuthBusy(false)
    if (r.success) {
      localStorage.setItem(TOKEN_KEY, r.token)
      setToken(r.token)
      setLogin({ username: '', password: '' })
      checkAdminStatus(r.token)
    } else {
      alert(r.message || 'Login failed. Invalid username or password.')
    }
  }

  async function saveCredentials(e) {
    e.preventDefault()
    const fullName = cred.full_name.trim()
    const username = cred.username.trim()
    if (!fullName) { alert('Full name is required.'); return }
    if (username.length < 3) { alert('Username must be at least 3 characters.'); return }
    if (!cred.current) { alert('Enter your current password to confirm the change.'); return }
    if ((cred.next || cred.confirm) && cred.next.length < 6) { alert('New password must be at least 6 characters.'); return }
    if (cred.next !== cred.confirm) { alert('New passwords do not match. Please re-enter.'); return }

    setCredBusy(true)
    const r = await api.admin.updateCredentials(token, cred.current, fullName, username, cred.next)
    setCredBusy(false)
    if (r.unauthorized) {
      clearSession()
      alert('Your session ended. Please sign in again.')
      return
    }
    if (r.success) {
      alert('✓ ' + (r.message || 'Credentials updated.'))
      if (r.admin_name) setAdminName(r.admin_name)
      setCred((prev) => ({
        ...prev,
        full_name: r.admin_name || fullName,
        username: r.admin_user || username,
        current: '', next: '', confirm: '',
      }))
      loadAdminStats()
    } else {
      alert(r.message || 'Could not update credentials.')
    }
  }

  async function adminLogout() {
    if (!window.confirm('Are you sure you want to sign out from the Administrator Console?')) return
    if (token) await api.admin.logout(token)
    clearSession()
    setAdminName('')
    checkAdminStatus('')
  }

  async function run(label, fn) {
    setBusy(label)
    const r = await fn()
    setBusy('')
    if (r.unauthorized) {
      clearSession()
      alert('Your session ended. Please sign in again.')
      return r
    }
    if (r.success) {
      if (r.message) alert('✓ ' + r.message)
      loadAdminStats()
    } else {
      alert(r.message || 'Operation failed.')
    }
    return r
  }

  function trigger8amResetNow() {
    if (!window.confirm("Are you sure you want to trigger the 8:00 AM Reset right now?\n\nThis will:\n1. Reset today's ticket numbering back to Ticket #1\n2. Clear active serving counters to Idle\n3. Clear Duty Officer station check-ins\n4. Broadcast instant refresh to TV screens and staff stations")) return
    run('8am', () => api.admin.trigger8amReset(token))
  }

  async function saveAutoResetConfig(nextEnabled, nextTime) {
    const enabled = nextEnabled ? '1' : '0'
    const time = nextTime || '08:00'
    const r = await api.admin.saveAutoReset(token, enabled === '1', time)
    if (!r.success) {
      if (r.unauthorized) clearSession()
      else alert('Could not update auto-reset setting: ' + (r.message || ''))
    }
  }

  function onToggleReset(e) {
    const checked = e.target.checked
    setResetEnabled(checked)
    saveAutoResetConfig(checked, resetTime)
  }

  function onTimeChange(e) {
    const val = e.target.value || '08:00'
    setResetTime(val)
    saveAutoResetConfig(resetEnabled, val)
  }

  function clearTestData() {
    if (!window.confirm('Are you sure you want to remove the sample test data (Officer Ana, Officer Ben, and their test queue tickets)? Real transactions will be kept.')) return
    run('clear-test', () => api.admin.clearTestData(token))
  }

  function resetTodayQueue() {
    if (!window.confirm("Are you sure you want to RESET TODAY'S QUEUE tickets?\n\nThis will clear all tickets logged today and restart ticketing at Ticket #1 today.")) return
    run('reset-today', () => api.admin.resetToday(token))
  }

  async function assignDutyOfficer(counterId, currentOfficer) {
    const newName = window.prompt(`Enter or select Duty Officer name for Station ${counterId}:`, currentOfficer || '')
    if (newName === null) return
    const r = await api.admin.setDutyOfficer(token, counterId, newName.trim().toUpperCase())
    if (r.unauthorized) { clearSession(); return }
    if (r.success) loadAdminStats()
    else alert(r.message || 'Could not assign duty officer.')
  }

  function resetDutyOfficers() {
    if (!window.confirm('Clear all assigned Duty Officers from Counters? Staff will be required to check in when entering station.')) return
    run('reset-officers', () => api.admin.resetDutyOfficers(token))
  }

  function promptFactoryWipe() {
    setWipePassword('')
    setWipeModal(true)
    setTimeout(() => document.getElementById('wipeConfirmPassword')?.focus(), 100)
  }

  async function executeFactoryWipe() {
    if (!wipePassword) {
      alert('Please enter your administrator password to confirm.')
      return
    }
    const r = await run('wipe', () => api.admin.wipeAllData(token, wipePassword))
    if (r.success) {
      setWipeModal(false)
      setWipePassword('')
    }
  }

  async function downloadBackup() {
    setBusy('backup')
    const r = await api.admin.backup(token)
    setBusy('')
    if (r.unauthorized) { clearSession(); return }
    if (!r.success) { alert(r.message || 'Backup failed.'); return }
    downloadFile(`qms_backup_${nowStamp()}.json`, JSON.stringify(r.backup, null, 2), 'application/json')
    setLastBackupInfo('Last backup requested: ' + new Date().toLocaleString())
  }

  async function downloadAutoBackup(b) {
    setBusy('backup-' + b.id)
    const r = await api.admin.getBackup(token, b.id)
    setBusy('')
    if (r.unauthorized) { clearSession(); return }
    if (!r.success) { alert(r.message || 'Could not load that backup.'); return }
    downloadFile(`qms_backup_${b.stamp || b.id}.json`, JSON.stringify(r.backup, null, 2), 'application/json')
  }

  async function onRosterFileChange(e) {
    const file = e.target.files?.[0] || null
    e.target.value = ''
    if (!file) return
    setBusy('import')
    let officers = []
    try {
      officers = await parseDutyOfficerFile(file)
    } catch (err) {
      setBusy('')
      alert(err?.message || 'Could not read that file.')
      return
    }
    if (!officers.length) {
      setBusy('')
      alert('No duty officer names were found in that file. Put the names in the first column (and the designation in the second column).')
      return
    }
    const ok = window.confirm(`Import ${officers.length} duty officer name${officers.length === 1 ? '' : 's'} from "${file.name}"?\n\nNew names are added to the roster. Names already on the roster are kept.`)
    if (!ok) { setBusy(''); return }
    const r = await api.admin.importDutyOfficers(token, officers)
    setBusy('')
    if (r.unauthorized) {
      clearSession()
      alert('Your session ended. Please sign in again.')
      return
    }
    if (r.success) {
      alert('✓ ' + (r.message || 'Duty officers imported.'))
      loadRoster()
      loadAdminStats()
    } else {
      alert(r.message || 'Import failed.')
    }
  }

  async function onRestoreFileChange(e) {
    const file = e.target.files?.[0] || null
    setRestoreFile(file)
    setRestoreData(null)
    if (!file) return
    if (file.name.toLowerCase().endsWith('.gz')) {
      alert('This is a compressed backup (.gz). Restore it from the PHP admin page, or use an uncompressed .json backup here.')
      e.target.value = ''
      setRestoreFile(null)
      return
    }
    try {
      const text = await file.text()
      setRestoreData(JSON.parse(text))
    } catch {
      alert('This file is not readable JSON.')
      e.target.value = ''
      setRestoreFile(null)
    }
  }

  async function restoreBackup() {
    if (!restoreFile || !restoreData) {
      alert('Please choose a backup file (.json) to restore.')
      return
    }
    if (!restorePassword) {
      alert('Please enter your administrator password to confirm the restore.')
      document.getElementById('restorePassword')?.focus()
      return
    }
    if (!window.confirm(`Restore "${restoreFile.name}"?\n\nThis REPLACES all current queue tickets, PACD service logs, the service catalog, settings, counter assignments and duty officers with the contents of that file.\n\nAdministrator logins are not affected. This cannot be undone.`)) return
    const r = await run('restore', () => api.admin.restore(token, restorePassword, restoreData))
    if (r.success) {
      setRestorePassword('')
      setRestoreFile(null)
      setRestoreData(null)
      const input = document.getElementById('restoreFile')
      if (input) input.value = ''
    }
  }

  const s = stats
  const autoReset = s?.auto_reset || {}
  const autoEnabled = Boolean(autoReset.enabled ?? resetEnabled)
  const lastResetText = autoReset.last_time || (autoReset.last_date ? autoReset.last_date + ' (Completed)' : 'Never executed yet')

  return (
    <div className="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

      {/* Top Tricolor Stripe */}
      <div className="tricolor-stripe"></div>

      {/* Official Flat Header */}
      <header className="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
        <div className="max-w-7xl mx-auto px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">

          <div className="flex items-center space-x-4">
            <Link to="/" className="w-10 h-10 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-200 font-bold transition">
              ←
            </Link>
            <div className="flex items-center space-x-3">
              <img src="/assets/images/BP-LOGO.png" alt="Bagong Pilipinas" className="h-10 w-auto object-contain" />
              <img src="/assets/images/owwa-logo.png" alt="OWWA Logo" className="h-10 w-auto object-contain" />
              <div className="border-l-2 border-slate-200 pl-3">
                <h1 className="text-base font-black text-slate-900 flex items-center gap-2">
                  <span>OWWA Region 1 • PACD Administration</span>
                  <span className="text-[10px] font-black px-2 py-0.5 rounded bg-red-600 text-white uppercase tracking-wider">Admin</span>
                </h1>
                <p className="text-xs text-slate-500 font-semibold">System Maintenance, Duty Officer Management &amp; Reset Console</p>
              </div>
            </div>
          </div>

          {/* Header Right: Auth State */}
          <div id="headerAuthArea" className="flex items-center gap-3">
            <Link to="/psd-reports" className="py-2 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-300 transition flex items-center gap-1.5">
              <span>🏛️</span>
              <span>PSD Reports</span>
            </Link>
            <div id="headerUserBadge" className={`flex items-center gap-2 ${token ? '' : 'hidden'}`}>
              <span className="text-xs font-bold text-slate-700 bg-slate-100 border border-slate-300 px-3 py-1.5 rounded-xl flex items-center gap-1.5">
                <span className="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span id="headerAdminName">{adminName || 'Admin'}</span>
              </span>
              <button type="button" onClick={adminLogout} className="py-1.5 px-3 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-bold transition cursor-pointer">
                Sign Out
              </button>
            </div>
          </div>

        </div>
      </header>

      {/* Main Container */}
      <main className="max-w-6xl mx-auto px-6 py-8 w-full flex-1">

        {/* Loading State */}
        <div id="loadingState" className={`py-20 text-center ${statusLoaded ? 'hidden' : ''}`}>
          <div className="inline-block animate-spin text-3xl mb-3">⏳</div>
          <div className="text-sm font-bold text-slate-500">Connecting to Admin Security Service...</div>
        </div>

        {statusError ? (
          <div className="py-20 text-center">
            <div className="text-red-600 font-bold text-sm">Failed to connect to admin API service.</div>
            <button type="button" onClick={() => window.location.reload()} className="mt-3 px-4 py-2 bg-blue-700 text-white rounded-xl text-xs font-bold">Retry</button>
          </div>
        ) : null}

        {/* 1. Registration Screen (When No Admin Registered) */}
        <div id="registerSection" className={`max-w-md mx-auto my-6 ${statusLoaded && !hasAdmin && !token ? '' : 'hidden'}`}>
          <div className="bg-white rounded-3xl border-2 border-blue-600 shadow-xl p-8">
            <div className="w-14 h-14 rounded-2xl bg-blue-50 border-2 border-blue-200 text-blue-700 text-2xl flex items-center justify-center mb-5 mx-auto font-black shadow-xs">
              🛡️
            </div>
            <div className="text-center mb-6">
              <span className="text-[10px] font-black uppercase tracking-wider text-blue-700 bg-blue-50 px-3 py-1 rounded-full border border-blue-200">
                Initial System Setup
              </span>
              <h2 className="text-2xl font-black text-slate-900 mt-2">Create Admin Account</h2>
              <p className="text-xs text-slate-500 mt-1">
                No administrator account has been set up yet. Please register your primary Administrator profile to proceed.
              </p>
            </div>

            <form onSubmit={handleRegister} className="space-y-4">
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                  Full Name <span className="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  id="regFullName"
                  placeholder="e.g. Eugene Garcia"
                  required
                  value={reg.full_name}
                  onChange={(e) => setReg({ ...reg, full_name: e.target.value })}
                  className={authInputCls}
                />
              </div>

              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                  Username <span className="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  id="regUsername"
                  placeholder="e.g. admin or eugene"
                  required
                  autoComplete="username"
                  value={reg.username}
                  onChange={(e) => setReg({ ...reg, username: e.target.value })}
                  className={authInputCls}
                />
              </div>

              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                  Password (minimum 6 characters) <span className="text-red-500">*</span>
                </label>
                <input
                  type="password"
                  id="regPassword"
                  placeholder="••••••••"
                  required
                  minLength={6}
                  autoComplete="new-password"
                  value={reg.password}
                  onChange={(e) => setReg({ ...reg, password: e.target.value })}
                  className={authInputCls}
                />
              </div>

              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                  Confirm Password <span className="text-red-500">*</span>
                </label>
                <input
                  type="password"
                  id="regConfirmPassword"
                  placeholder="••••••••"
                  required
                  minLength={6}
                  autoComplete="new-password"
                  value={reg.confirm}
                  onChange={(e) => setReg({ ...reg, confirm: e.target.value })}
                  className={authInputCls}
                />
              </div>

              <button
                type="submit"
                id="regSubmitBtn"
                disabled={authBusy}
                className="w-full py-3 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-sm transition cursor-pointer shadow-md mt-2 flex items-center justify-center gap-2 disabled:opacity-50"
              >
                <span>✓</span>
                <span>{authBusy ? 'Registering...' : 'Register & Sign In'}</span>
              </button>
            </form>
          </div>
        </div>

        {/* 2. Login Screen (When Admin Exists but Not Logged In) */}
        <div id="loginSection" className={`max-w-md mx-auto my-10 ${statusLoaded && hasAdmin && !token ? '' : 'hidden'}`}>
          <div className="bg-white rounded-3xl border-2 border-slate-300 shadow-xl p-8">
            <div className="w-14 h-14 rounded-2xl bg-slate-100 border-2 border-slate-300 text-slate-700 text-2xl flex items-center justify-center mb-5 mx-auto font-black shadow-xs">
              🔒
            </div>
            <div className="text-center mb-6">
              <span className="text-[10px] font-black uppercase tracking-wider text-slate-500 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">
                Restricted Access
              </span>
              <h2 className="text-2xl font-black text-slate-900 mt-2">Administrator Sign In</h2>
              <p className="text-xs text-slate-500 mt-1">
                Please authenticate with your administrator credentials to manage duty officers and system reset operations.
              </p>
            </div>

            <form onSubmit={handleLogin} className="space-y-4">
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                  Username
                </label>
                <input
                  type="text"
                  id="loginUsername"
                  placeholder="e.g. admin"
                  required
                  autoComplete="username"
                  value={login.username}
                  onChange={(e) => setLogin({ ...login, username: e.target.value })}
                  className={authInputCls}
                />
              </div>

              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                  Password
                </label>
                <input
                  type="password"
                  id="loginPassword"
                  placeholder="••••••••"
                  required
                  autoComplete="current-password"
                  value={login.password}
                  onChange={(e) => setLogin({ ...login, password: e.target.value })}
                  className={authInputCls}
                />
              </div>

              <button
                type="submit"
                id="loginSubmitBtn"
                disabled={authBusy}
                className="w-full py-3 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-sm transition cursor-pointer shadow-md mt-2 flex items-center justify-center gap-2 disabled:opacity-50"
              >
                <span>🔑</span>
                <span>{authBusy ? 'Verifying...' : 'Sign In'}</span>
              </button>
            </form>
          </div>
        </div>

        {/* 3. Authenticated Admin Dashboard */}
        <div id="dashboardSection" className={`space-y-8 ${token ? '' : 'hidden'}`}>

          {/* Welcome Banner */}
          <div className="bg-white rounded-3xl border-2 border-slate-200 p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 shadow-sm">
            <div>
              <span className="text-[10px] font-black uppercase tracking-wider text-blue-700 bg-blue-50 px-2.5 py-0.5 rounded border border-blue-200">
                Admin Control Panel
              </span>
              <h2 className="text-2xl font-black text-slate-900 mt-1">
                Welcome, <span id="dashAdminName" className="text-blue-700">{adminName || 'Administrator'}</span>!
              </h2>
              <p className="text-xs text-slate-500 font-medium">
                System maintenance, reset actions, and active duty officer controls.
              </p>
            </div>
            <div className="flex items-center gap-2">
              <button type="button" onClick={() => loadAdminStats()} className="py-2 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 transition flex items-center gap-1.5 cursor-pointer">
                <span>🔄</span>
                <span>Refresh Metrics</span>
              </button>
            </div>
          </div>

          {/* System Metrics Cards */}
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
              <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">Today&apos;s Total Tickets</span>
              <div id="statTicketsToday" className="text-3xl font-black text-blue-700 mt-1">{s?.tickets_today ?? 0}</div>
              <span className="text-[11px] text-slate-500 font-medium">Clients registered today</span>
            </div>

            <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
              <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">Waiting at PACD</span>
              <div id="statWaitingToday" className="text-3xl font-black text-amber-600 mt-1">{s?.waiting_today ?? 0}</div>
              <span className="text-[11px] text-slate-500 font-medium">Clients in queue line</span>
            </div>

            <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
              <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">Services Logged Today</span>
              <div id="statServicesToday" className="text-3xl font-black text-emerald-600 mt-1">{s?.services_today ?? 0}</div>
              <span className="text-[11px] text-slate-500 font-medium">Programs availed/inquired</span>
            </div>

            <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
              <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">All-Time Tickets</span>
              <div id="statAllTimeTickets" className="text-3xl font-black text-slate-700 mt-1">{s?.all_time_tickets ?? 0}</div>
              <span className="text-[11px] text-slate-500 font-medium">Historical transaction count</span>
            </div>
          </div>

          {/* Active Station Status */}
          <div className="bg-white rounded-3xl border-2 border-slate-200 p-6 shadow-sm">
            <div className="flex items-center justify-between mb-4">
              <h3 className="text-base font-black text-slate-900 flex items-center gap-2">
                <span>🖥️</span>
                <span>Active Serving Stations &amp; Duty Officers</span>
              </h3>
              <button type="button" onClick={resetDutyOfficers} disabled={Boolean(busy)} className="py-1.5 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs border border-slate-300 transition cursor-pointer disabled:opacity-50">
                Clear All Duty Officers
              </button>
            </div>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4" id="countersList">
              {(s?.counters || []).map((c) => {
                const isOnline = Boolean(c.duty_officer)
                let themeClass = 'border-slate-300 bg-slate-50/40'
                let tagColor = 'text-slate-800'
                if (Number(c.id) === 1) {
                  themeClass = 'border-blue-300 bg-blue-50/40'
                  tagColor = 'text-blue-800'
                } else if (Number(c.id) === 2) {
                  themeClass = 'border-red-300 bg-red-50/40'
                  tagColor = 'text-red-800'
                } else if (Number(c.id) === 3) {
                  themeClass = 'border-emerald-300 bg-emerald-50/40'
                  tagColor = 'text-emerald-800'
                }
                return (
                  <div key={c.id} className={`p-4 rounded-2xl border ${themeClass} flex items-center justify-between`}>
                    <div>
                      <div className={`text-xs font-black uppercase ${tagColor}`}>{Number(c.id) === 3 ? 'Station 3' : 'Counter ' + c.id}</div>
                      <div className="text-base font-black text-slate-900">{c.name}</div>
                      <div className="text-xs text-slate-500 font-medium mt-1">
                        👤 Duty Officer: <b className="text-slate-800">{c.duty_officer || 'None (Not signed in)'}</b>
                      </div>
                      <button type="button" onClick={() => assignDutyOfficer(c.id, c.duty_officer || '')} className="text-[11px] text-blue-700 hover:text-blue-900 font-bold underline cursor-pointer mt-1 inline-block">
                        {c.duty_officer ? 'Change Officer' : '+ Assign Officer'}
                      </button>
                    </div>
                    <span className={`text-[10px] font-black uppercase px-2.5 py-1 rounded-full ${isOnline ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-slate-200 text-slate-600'}`}>
                      {isOnline ? 'Active' : 'Unassigned'}
                    </span>
                  </div>
                )
              })}
            </div>

            {/* Duty Officer Roster & Excel Import */}
            <div className="mt-6 pt-5 border-t border-slate-200 flex flex-col md:flex-row md:items-start justify-between gap-4">
              <div className="flex-1">
                <h4 className="text-sm font-black text-slate-900 flex items-center gap-2">
                  <span>📋</span>
                  <span>Duty Officer Roster &amp; Excel Import</span>
                  <span id="rosterCount" className="text-xs font-bold text-slate-500">({roster.length} names)</span>
                </h4>
                <p className="text-xs text-slate-500 mt-1">
                  These names appear in the <b>Select Duty Officer</b> list on staff stations. Import an Excel file (<b>.xlsx</b>) or CSV. Put the names in the first column, and the designation in the second column (optional).
                </p>
                <div id="dutyOfficerRosterList" className="mt-3 flex flex-wrap gap-1.5">
                  {roster.length === 0 ? (
                    <span className="text-xs text-slate-400 font-medium">No duty officers in the roster yet.</span>
                  ) : roster.map((off) => (
                    <span key={off.id} className="text-[11px] font-bold bg-slate-100 border border-slate-300 rounded-lg px-2.5 py-1 text-slate-700">
                      {off.name}{off.designation ? <span className="text-slate-500 font-semibold"> — {off.designation}</span> : null}
                    </span>
                  ))}
                </div>
              </div>
              <div className="shrink-0">
                <input
                  ref={rosterInputRef}
                  type="file"
                  id="rosterImportFile"
                  accept=".xlsx,.xls,.csv"
                  onChange={onRosterFileChange}
                  className="hidden"
                />
                <button
                  type="button"
                  onClick={() => rosterInputRef.current?.click()}
                  disabled={busy === 'import'}
                  className="py-2.5 px-4 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center gap-1.5 disabled:opacity-50"
                >
                  <span>📥</span>
                  <span>{busy === 'import' ? 'Importing...' : 'Import Excel / CSV'}</span>
                </button>
              </div>
            </div>
          </div>

          {/* Automated Daily 8:00 AM Reset Panel */}
          <div className="bg-white rounded-3xl border-2 border-indigo-200 p-6 shadow-sm">
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 pb-5">
              <div className="flex items-start gap-4">
                <div className="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-700 text-2xl flex items-center justify-center font-black shrink-0 shadow-xs">
                  ⏰
                </div>
                <div>
                  <div className="flex items-center gap-2">
                    <h3 className="text-base font-black text-slate-900">Automated Daily 8:00 AM Reset Schedule</h3>
                    <span id="autoResetStatusBadge" className={autoEnabled ? 'text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300' : 'text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700'}>
                      {autoEnabled ? '● Active' : '○ Disabled'}
                    </span>
                  </div>
                  <p className="text-xs text-slate-600 mt-1 max-w-2xl leading-relaxed">
                    Automatically resets the daily queue cycle every morning at <b>8:00 AM</b>:
                    starts queue ticketing at <b>Ticket #1</b>, clears active serving counters to Idle, and prompts duty officers to check in fresh for the day.
                  </p>
                </div>
              </div>

              {/* Test Trigger Button */}
              <div className="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  onClick={trigger8amResetNow}
                  id="btnTrigger8amNow"
                  disabled={busy === '8am'}
                  className="py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center gap-1.5 disabled:opacity-50"
                >
                  <span>⚡</span>
                  <span>Run 8:00 AM Reset Now (Test Run)</span>
                </button>
              </div>
            </div>

            {/* Settings Controls & Log Details */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6 pt-5">
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">
                  Automated Morning Reset
                </label>
                <div className="flex items-center gap-3">
                  <label className="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="chkAutoResetEnabled" checked={resetEnabled} onChange={onToggleReset} className="sr-only peer" />
                    <div className="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                  </label>
                  <span id="txtAutoResetState" className="text-xs font-bold text-slate-700">
                    {autoEnabled ? 'Enabled (Every Morning)' : 'Disabled'}
                  </span>
                </div>
              </div>

              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">
                  Scheduled Reset Time
                </label>
                <div className="flex items-center gap-2">
                  <input
                    type="time"
                    id="inputAutoResetTime"
                    value={resetTime}
                    onChange={onTimeChange}
                    className="bg-slate-50 border-2 border-slate-300 text-slate-900 font-bold text-xs rounded-xl px-3 py-1.5 focus:border-indigo-600 focus:outline-none"
                  />
                  <span className="text-xs text-slate-500 font-medium">(Default: 8:00 AM)</span>
                </div>
              </div>

              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">
                  Last Execution Timestamp
                </label>
                <div id="txtLastAutoResetTime" className="text-xs font-bold text-slate-800">
                  {lastResetText}
                </div>
                <span className="text-[11px] text-slate-400 font-medium">Automatic on first morning activity</span>
              </div>
            </div>
          </div>

          {/* Reset Operations Section */}
          <div className="space-y-4">
            <div className="border-b border-slate-200 pb-2">
              <h3 className="text-lg font-black text-slate-900 flex items-center gap-2">
                <span>🛠️</span>
                <span>Administrative Reset Controls</span>
              </h3>
              <p className="text-xs text-slate-500 font-medium">
                Use these tools to clean up test transactions or reset queues for daily operations.
              </p>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">

              {/* Card 1: Remove Test / Dummy Data */}
              <div className="bg-white rounded-3xl border-2 border-amber-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                <div>
                  <div className="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 text-2xl flex items-center justify-center font-black mb-4">
                    🧹
                  </div>
                  <h4 className="text-base font-black text-slate-900">Remove Sample Test Data</h4>
                  <p className="text-xs text-slate-600 leading-relaxed mt-2">
                    Safely deletes the dummy records generated during development (<b>Officer Ana</b>, <b>Officer Ben</b>, and sample test queue tickets). Real client transactions are kept intact.
                  </p>
                </div>
                <div className="mt-6 pt-4 border-t border-slate-100">
                  <button
                    type="button"
                    onClick={clearTestData}
                    id="btnClearTestData"
                    disabled={busy === 'clear-test'}
                    className="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5 disabled:opacity-50"
                  >
                    <span>🧹</span>
                    <span>Clean Up Test Records</span>
                  </button>
                </div>
              </div>

              {/* Card 2: Reset Today's Queue */}
              <div className="bg-white rounded-3xl border-2 border-blue-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                <div>
                  <div className="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-200 text-blue-700 text-2xl flex items-center justify-center font-black mb-4">
                    🔄
                  </div>
                  <h4 className="text-base font-black text-slate-900">Reset Today&apos;s Queue to #1</h4>
                  <p className="text-xs text-slate-600 leading-relaxed mt-2">
                    Clears today&apos;s queue tickets and sets active ticket line back to <b>Ticket #1</b>. Use this when starting fresh for the day or after morning trial tickets.
                  </p>
                </div>
                <div className="mt-6 pt-4 border-t border-slate-100">
                  <button
                    type="button"
                    onClick={resetTodayQueue}
                    id="btnResetToday"
                    disabled={busy === 'reset-today'}
                    className="w-full py-2.5 px-4 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5 disabled:opacity-50"
                  >
                    <span>🔄</span>
                    <span>Reset Today&apos;s Tickets</span>
                  </button>
                </div>
              </div>

              {/* Card 3: Danger Zone / Factory Reset */}
              <div className="bg-white rounded-3xl border-2 border-red-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                <div>
                  <div className="w-12 h-12 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-2xl flex items-center justify-center font-black mb-4">
                    ⚠️
                  </div>
                  <div className="flex items-center gap-2">
                    <h4 className="text-base font-black text-slate-900">Full Factory Wipe</h4>
                    <span className="text-[9px] font-black uppercase tracking-wider bg-red-600 text-white px-2 py-0.5 rounded">Danger</span>
                  </div>
                  <p className="text-xs text-slate-600 leading-relaxed mt-2">
                    Wipes <b>ALL</b> queue tickets and PACD service records across all dates, resetting sequences so the first live ticket is <b>Ticket #1</b>. Preserves the 34-program catalog and Google Sheet settings.
                  </p>
                </div>
                <div className="mt-6 pt-4 border-t border-slate-100">
                  <button
                    type="button"
                    onClick={promptFactoryWipe}
                    className="w-full py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5"
                  >
                    <span>💥</span>
                    <span>Factory Reset All Data</span>
                  </button>
                </div>
              </div>

            </div>
          </div>

          {/* Backup & Restore Section */}
          <div className="space-y-4">
            <div className="border-b border-slate-200 pb-2">
              <h3 className="text-lg font-black text-slate-900 flex items-center gap-2">
                <span>💾</span>
                <span>Backup &amp; Restore</span>
              </h3>
              <p className="text-xs text-slate-500 font-medium">
                Save a complete copy of the QMS database, or reload one from a previously saved file.
              </p>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">

              {/* Card: Download Backup */}
              <div className="bg-white rounded-3xl border-2 border-emerald-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                <div>
                  <div className="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-2xl flex items-center justify-center font-black mb-4">
                    ⬇️
                  </div>
                  <h4 className="text-base font-black text-slate-900">Download System Backup</h4>
                  <p className="text-xs text-slate-600 leading-relaxed mt-2">
                    Downloads a single file containing <b>all queue tickets</b>, <b>PACD client service logs</b>, the 34-program catalog, system settings, counter assignments, duty officers and system events.
                  </p>
                  <p className="text-[11px] text-slate-500 font-medium mt-2">
                    Administrator logins and passwords are <b>not</b> included in the file.
                  </p>
                </div>
                <div className="mt-6 pt-4 border-t border-slate-100">
                  <button
                    type="button"
                    onClick={downloadBackup}
                    id="btnDownloadBackup"
                    disabled={busy === 'backup'}
                    className="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5 disabled:opacity-50"
                  >
                    <span>💾</span>
                    <span>Download Backup File</span>
                  </button>
                  <p id="lastBackupInfo" className="text-[11px] text-slate-400 font-medium mt-2 text-center">
                    {lastBackupInfo}
                  </p>
                </div>
              </div>

              {/* Card: Restore Backup */}
              <div className="bg-white rounded-3xl border-2 border-slate-300 p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition">
                <div>
                  <div className="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-300 text-slate-700 text-2xl flex items-center justify-center font-black mb-4">
                    📂
                  </div>
                  <div className="flex items-center gap-2">
                    <h4 className="text-base font-black text-slate-900">Restore From Backup</h4>
                    <span className="text-[9px] font-black uppercase tracking-wider bg-amber-500 text-white px-2 py-0.5 rounded">Overwrites</span>
                  </div>
                  <p className="text-xs text-slate-600 leading-relaxed mt-2">
                    Replaces the current queue tickets, service logs, catalog, settings, counters and duty officers with the contents of a saved backup file (<b>.json</b> or <b>.json.gz</b>).
                  </p>

                  <div className="mt-4 space-y-3">
                    <div>
                      <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                        Backup File <span className="text-red-500">*</span>
                      </label>
                      <input
                        type="file"
                        id="restoreFile"
                        accept=".json,.gz,application/json,application/gzip"
                        onChange={onRestoreFileChange}
                        className="w-full text-xs font-semibold border-2 border-slate-300 rounded-xl px-3 py-2 bg-slate-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-700 file:text-white file:text-xs file:font-bold file:cursor-pointer focus:border-blue-700 focus:outline-none"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                        Confirm Admin Password <span className="text-red-500">*</span>
                      </label>
                      <input
                        type="password"
                        id="restorePassword"
                        placeholder="Enter your administrator password"
                        autoComplete="current-password"
                        value={restorePassword}
                        onChange={(e) => setRestorePassword(e.target.value)}
                        className={authInputCls}
                      />
                    </div>
                  </div>
                </div>
                <div className="mt-6 pt-4 border-t border-slate-100">
                  <button
                    type="button"
                    onClick={restoreBackup}
                    id="btnRestoreBackup"
                    disabled={busy === 'restore' || !restoreData}
                    className="w-full py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5 disabled:opacity-50"
                  >
                    <span>📂</span>
                    <span>{busy === 'restore' ? 'Restoring...' : 'Restore From Backup'}</span>
                  </button>
                  <p className="text-[11px] text-slate-400 font-medium mt-2 text-center">
                    Note: restore accepts uncompressed .json backups in this app. Use the PHP admin page for .json.gz files.
                  </p>
                </div>
              </div>

            </div>
          </div>

          {/* Automatic 5:00 PM Backup */}
          <div className="bg-white rounded-3xl border-2 border-sky-300 p-6 shadow-sm">
            <div>
              <h4 className="text-base font-black text-slate-900 flex items-center gap-2">
                <span>🕔</span>
                <span>Automatic Backup (5:00 PM Daily)</span>
                <span className="text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">● Active</span>
              </h4>
              <p className="text-xs text-slate-600 mt-1 max-w-2xl leading-relaxed">
                The server saves a full backup every day at <b>5:00 PM</b> (Philippines time). This runs on the database server, so it works even when the admin page is closed. The last 30 backups are kept.
              </p>
            </div>
            <div className="mt-4 overflow-x-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead>
                  <tr className="bg-slate-100 border-b border-slate-200 text-slate-700 font-black">
                    <th className="py-2.5 px-4">Backup Date &amp; Time</th>
                    <th className="py-2.5 px-4">Rows Saved</th>
                    <th className="py-2.5 px-4">Type</th>
                    <th className="py-2.5 px-4"></th>
                  </tr>
                </thead>
                <tbody id="autoBackupListBody" className="divide-y divide-slate-200">
                  {backups.length === 0 ? (
                    <tr>
                      <td colSpan={4} className="py-3 px-4 text-slate-400 font-medium">
                        No automatic backups yet. The first one will run at 5:00 PM today.
                      </td>
                    </tr>
                  ) : backups.map((b) => (
                    <tr key={b.id} className="hover:bg-slate-50">
                      <td className="py-2.5 px-4 font-bold text-slate-900">{fmtStamp(b.created_at)}</td>
                      <td className="py-2.5 px-4 text-slate-600 font-medium">{totalRows(b.row_counts)} rows</td>
                      <td className="py-2.5 px-4 text-slate-600 font-medium">{b.reason === 'auto_5pm' ? 'Automatic 5:00 PM' : b.reason}</td>
                      <td className="py-2.5 px-4 text-right">
                        <button
                          type="button"
                          onClick={() => downloadAutoBackup(b)}
                          disabled={busy === 'backup-' + b.id}
                          className="py-1.5 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] transition cursor-pointer disabled:opacity-50"
                        >
                          {busy === 'backup-' + b.id ? 'Preparing...' : '⬇️ Download'}
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <p className="text-[11px] text-slate-400 font-medium mt-3">
              Download a backup file, then use the Restore From Backup card above to load it back.
            </p>
          </div>

          {/* Admin Account Settings */}
          <div className="bg-white rounded-3xl border-2 border-slate-200 p-6 shadow-sm">
            <h3 className="text-base font-black text-slate-900 flex items-center gap-2">
              <span>🔐</span>
              <span>Admin Account Settings</span>
            </h3>
            <p className="text-xs text-slate-500 mt-1">
              Change your display name, username, or password. Enter your current password to confirm any change.
            </p>
            <form onSubmit={saveCredentials} className="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4" autoComplete="off">
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">Full Name</label>
                <input
                  type="text"
                  id="credFullName"
                  value={cred.full_name}
                  onChange={(e) => setCred({ ...cred, full_name: e.target.value })}
                  className={authInputCls}
                  autoComplete="name"
                />
              </div>
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">Username</label>
                <input
                  type="text"
                  id="credUsername"
                  value={cred.username}
                  onChange={(e) => setCred({ ...cred, username: e.target.value })}
                  className={authInputCls}
                  autoComplete="username"
                />
              </div>
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">
                  Current Password <span className="text-red-500">*</span>
                </label>
                <input
                  type="password"
                  id="credCurrentPassword"
                  placeholder="Enter your current password"
                  value={cred.current}
                  onChange={(e) => setCred({ ...cred, current: e.target.value })}
                  className={authInputCls}
                  autoComplete="current-password"
                />
              </div>
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">New Password</label>
                <input
                  type="password"
                  id="credNewPassword"
                  placeholder="Leave blank to keep current password"
                  value={cred.next}
                  onChange={(e) => setCred({ ...cred, next: e.target.value })}
                  className={authInputCls}
                  autoComplete="new-password"
                />
              </div>
              <div>
                <label className="block text-xs font-black uppercase text-slate-700 mb-1.5">Confirm New Password</label>
                <input
                  type="password"
                  id="credConfirmPassword"
                  placeholder="Re-enter new password"
                  value={cred.confirm}
                  onChange={(e) => setCred({ ...cred, confirm: e.target.value })}
                  className={authInputCls}
                  autoComplete="new-password"
                />
              </div>
              <div className="flex items-end">
                <button
                  type="submit"
                  id="btnSaveCredentials"
                  disabled={credBusy}
                  className="w-full py-2.5 px-4 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center justify-center gap-1.5 disabled:opacity-50"
                >
                  <span>💾</span>
                  <span>{credBusy ? 'Saving...' : 'Save Credentials'}</span>
                </button>
              </div>
            </form>
            <p className="text-[11px] text-slate-400 font-medium mt-3">
              After a change, other signed-in admin sessions are logged out. Your current session stays signed in.
            </p>
          </div>

          {/* Registered Admin Accounts List */}
          <div className="bg-white rounded-3xl border-2 border-slate-200 p-6 shadow-sm">
            <h3 className="text-base font-black text-slate-900 mb-3 flex items-center gap-2">
              <span>👥</span>
              <span>Registered Administrators</span>
            </h3>
            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs border-collapse">
                <thead>
                  <tr className="bg-slate-100 border-b border-slate-200 text-slate-700 font-black">
                    <th className="py-2.5 px-4">Full Name</th>
                    <th className="py-2.5 px-4">Username</th>
                    <th className="py-2.5 px-4">Created Date</th>
                    <th className="py-2.5 px-4">Last Login</th>
                  </tr>
                </thead>
                <tbody id="adminsTableBody" className="divide-y divide-slate-200">
                  {(s?.admins || []).map((a) => (
                    <tr key={a.id} className="hover:bg-slate-50">
                      <td className="py-2.5 px-4 font-bold text-slate-900">{a.full_name}</td>
                      <td className="py-2.5 px-4 font-mono text-blue-700 font-bold">{a.username}</td>
                      <td className="py-2.5 px-4 text-slate-500 font-medium">{fmtStamp(a.created_at)}</td>
                      <td className="py-2.5 px-4 text-slate-600 font-medium">{a.last_login ? fmtStamp(a.last_login) : 'Never'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

        </div>

      </main>

      {/* Modal: Password Confirmation for Factory Reset */}
      {wipeModal ? (
        <div id="factoryResetModal" className="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4">
          <div className="bg-white border-2 border-red-600 rounded-3xl max-w-md w-full shadow-2xl p-6 sm:p-8">
            <div className="w-12 h-12 rounded-2xl bg-red-100 text-red-600 text-2xl flex items-center justify-center mb-4 font-black">
              ⚠️
            </div>
            <h3 className="text-xl font-black text-slate-900">Confirm Full Factory Wipe</h3>
            <p className="text-xs text-slate-600 mt-2 leading-relaxed">
              This action is <b>permanent and irreversible</b>. It will wipe all client queue tickets and service assistance logs across all dates. The system will start completely fresh from <b>Ticket #1</b>.
            </p>
            <div className="mt-4">
              <label className="block text-xs font-black uppercase text-slate-700 mb-1">
                Enter Admin Password to Confirm <span className="text-red-500">*</span>
              </label>
              <input
                type="password"
                id="wipeConfirmPassword"
                placeholder="Enter your administrator password"
                value={wipePassword}
                onChange={(e) => setWipePassword(e.target.value)}
                className="w-full text-sm font-bold border-2 border-slate-300 rounded-xl px-3.5 py-2.5 focus:border-red-600 focus:outline-none"
              />
            </div>
            <div className="mt-6 flex items-center justify-end gap-2">
              <button
                type="button"
                onClick={() => setWipeModal(false)}
                className="py-2.5 px-4 rounded-xl bg-white border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition cursor-pointer"
              >
                Cancel
              </button>
              <button
                type="button"
                onClick={executeFactoryWipe}
                id="btnExecuteWipe"
                disabled={busy === 'wipe'}
                className="py-2.5 px-5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-xs transition cursor-pointer shadow-sm flex items-center gap-1.5 disabled:opacity-50"
              >
                <span>💥</span>
                <span>Confirm Wipe &amp; Reset</span>
              </button>
            </div>
          </div>
        </div>
      ) : null}

      {/* Official Flat Footer */}
      <footer className="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium">
        Overseas Workers Welfare Administration • Region 1 Programs and Services Division (PSD) PACD System
      </footer>
    </div>
  )
}
