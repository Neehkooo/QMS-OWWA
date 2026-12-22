import { Fragment, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { todayISO, monthISO } from '../lib/format'
import { toCsv, downloadFile } from '../lib/csv'

const PERIODS = [
  ['daily', 'Daily'],
  ['weekly', 'Weekly'],
  ['monthly', 'Monthly'],
  ['quarterly', 'Quarterly'],
  ['semi_annual', 'Semi-Annual'],
  ['annual', 'Annual'],
]

const CATEGORY_THEME = {
  'EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM': {
    headerBg: 'bg-[#F2DFCE] text-[#5A3311]',
    border: 'border-amber-300',
  },
  'SOCIAL PROTECTION AND WELFARE SERVICES': {
    headerBg: 'bg-[#D2E7D6] text-[#1E4D2B]',
    border: 'border-emerald-300',
  },
  'REPATRIATION RELATED SERVICES': {
    headerBg: 'bg-[#D9E2EC] text-[#102A43]',
    border: 'border-blue-300',
  },
  'MEMBERSHIP PROMOTION': {
    headerBg: 'bg-[#F3D9E2] text-[#651D32]',
    border: 'border-pink-300',
  },
  OTHERS: {
    headerBg: 'bg-[#DDE3EA] text-[#243B53]',
    border: 'border-slate-300',
  },
}

function nowYear() {
  return String(new Date().getFullYear())
}
function nowQuarter() {
  return String(Math.floor(new Date().getMonth() / 3) + 1)
}
function nowSemester() {
  return String(new Date().getMonth() < 6 ? 1 : 2)
}

export default function PsdReports() {
  const today = todayISO()
  const currentMonth = monthISO()
  const currentYear = nowYear()

  const [periodType, setPeriodType] = useState('monthly')
  const [dailyDate, setDailyDate] = useState(today)
  const [weeklyDate, setWeeklyDate] = useState(today)
  const [monthlyDate, setMonthlyDate] = useState(currentMonth)
  const [quarterNum, setQuarterNum] = useState(nowQuarter())
  const [quarterYear, setQuarterYear] = useState(currentYear)
  const [semesterNum, setSemesterNum] = useState(nowSemester())
  const [semiYear, setSemiYear] = useState(currentYear)
  const [annualYear, setAnnualYear] = useState(currentYear)

  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  // Google Sheets settings modal
  const [settingsModal, setSettingsModal] = useState(false)
  const [sheetId, setSheetId] = useState('1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow')
  const [serviceEmail, setServiceEmail] = useState('ohris-system-gsync@smis-gform-sync.iam.gserviceaccount.com')
  const [syncBusy, setSyncBusy] = useState(false)

  function getFilterParams() {
    if (periodType === 'daily') return { period_type: 'daily', date_value: dailyDate, year_value: '', period_num: '', date_to: '' }
    if (periodType === 'weekly') return { period_type: 'weekly', date_value: weeklyDate, year_value: '', period_num: '', date_to: '' }
    if (periodType === 'monthly') return { period_type: 'monthly', date_value: monthlyDate, year_value: '', period_num: '', date_to: '' }
    if (periodType === 'quarterly') return { period_type: 'quarterly', date_value: '', year_value: quarterYear, period_num: quarterNum, date_to: '' }
    if (periodType === 'semi_annual') return { period_type: 'semi_annual', date_value: '', year_value: semiYear, period_num: semesterNum, date_to: '' }
    return { period_type: 'annual', date_value: '', year_value: annualYear, period_num: '', date_to: '' }
  }

  async function loadPsdReport() {
    setLoading(true)
    setError('')
    const r = await api.getPsdReport(getFilterParams())
    setLoading(false)
    if (r.success) setData(r)
    else {
      setData(null)
      setError(r.message || 'Error loading report')
    }
  }

  useEffect(() => { loadPsdReport() /* eslint-disable-next-line react-hooks/exhaustive-deps */ }, [])

  function setPeriod(type) {
    setPeriodType(type)
    const params = (() => {
      if (type === 'daily') return { period_type: type, date_value: dailyDate, year_value: '', period_num: '', date_to: '' }
      if (type === 'weekly') return { period_type: type, date_value: weeklyDate, year_value: '', period_num: '', date_to: '' }
      if (type === 'monthly') return { period_type: type, date_value: monthlyDate, year_value: '', period_num: '', date_to: '' }
      if (type === 'quarterly') return { period_type: type, date_value: '', year_value: quarterYear, period_num: quarterNum, date_to: '' }
      if (type === 'semi_annual') return { period_type: type, date_value: '', year_value: semiYear, period_num: semesterNum, date_to: '' }
      return { period_type: type, date_value: '', year_value: annualYear, period_num: '', date_to: '' }
    })()
    setLoading(true)
    setError('')
    api.getPsdReport(params).then((r) => {
      setLoading(false)
      if (r.success) setData(r)
      else {
        setData(null)
        setError(r.message || 'Error loading report')
      }
    })
  }

  function buildTsv(d) {
    let tsv = 'PROGRAM\tMALE Land-Based\tMALE Sea-Based\tFEMALE Land-Based\tFEMALE Sea-Based\tTOTAL SERVICES\n'
    for (const catGroup of d.categories) {
      tsv += `${catGroup.category}\t\t\t\t\t\n`
      for (const item of catGroup.items) {
        tsv += `${item.service_name}\t${item.male_land || ''}\t${item.male_sea || ''}\t${item.female_land || ''}\t${item.female_sea || ''}\t${item.total_services || ''}\n`
      }
    }
    tsv += `TOTAL SERVICES\t${d.grand_total.male_land}\t${d.grand_total.male_sea}\t${d.grand_total.female_land}\t${d.grand_total.female_sea}\t${d.grand_total.total_services}\n`
    return tsv
  }

  function copyMatrixToClipboard() {
    if (!data) return
    navigator.clipboard.writeText(buildTsv(data)).then(() => {
      alert('✓ Matrix data copied to clipboard in tab-delimited format! You can now directly paste (Ctrl+V) into your Google Sheet.')
    }).catch(() => {
      alert('Failed to copy to clipboard automatically.')
    })
  }

  function exportPsdCsv() {
    if (!data) return
    const officersCsv = data.duty_officers && data.duty_officers.length > 0 ? data.duty_officers.join(', ') : 'Duty Officers'
    const rows = [
      ['Overseas Workers Welfare Administration'],
      ['REGION 1- PUBLIC ASSISTANCE AND COMPLAINTS DESK'],
      ['NUMBER OF SERVICES INQUIRED / OFFERED / AVAILED'],
      [data.period.label],
      [],
      ['PROGRAM', 'MALE', '', 'FEMALE', '', 'TOTAL SERVICES'],
      ['', 'Land-Based', 'Sea-Based', 'Land-Based', 'Sea-Based', ''],
    ]
    const blank = (v) => (Number(v) ? v : '')
    for (const cat of data.categories) {
      rows.push([cat.category, '', '', '', '', ''])
      for (const it of cat.items) {
        rows.push([it.service_name, blank(it.male_land), blank(it.male_sea), blank(it.female_land), blank(it.female_sea), blank(it.total_services)])
      }
    }
    rows.push([])
    rows.push(['TOTAL SERVICES', data.grand_total.male_land, data.grand_total.male_sea, data.grand_total.female_land, data.grand_total.female_sea, data.grand_total.total_services])
    rows.push([])
    rows.push([`Prepared by : ${officersCsv}`])
    const safeLabel = String(data.period.label).replace(/[ ,\-()]/g, '_')
    downloadFile(`PACD_Monitoring_${safeLabel}.csv`, toCsv(rows))
  }

  function syncWithGoogleSheet() {
    alert('Google Sheets sync runs on the PHP app (php psd_reports.php → Sync to Google Sheets). This React page can copy the matrix or export CSV.')
  }

  async function openSettingsModal() {
    const r = await api.getSettings()
    if (r.success && r.settings) {
      if (r.settings.gsheet_id) setSheetId(r.settings.gsheet_id)
      if (r.settings.service_account_email) setServiceEmail(r.settings.service_account_email)
    }
    setSettingsModal(true)
  }

  async function saveSettings() {
    setSyncBusy(true)
    const r = await api.saveSetting('gsheet_id', sheetId.trim())
    setSyncBusy(false)
    if (r.success) {
      alert('✓ ' + (r.message || 'Settings saved.'))
      setSettingsModal(false)
    } else {
      alert(r.message || 'Error saving settings.')
    }
  }

  const gt = data?.grand_total
  const maleTotal = gt ? (gt.male_total ?? (Number(gt.male_land || 0) + Number(gt.male_sea || 0))) : 0
  const femaleTotal = gt ? (gt.female_total ?? (Number(gt.female_land || 0) + Number(gt.female_sea || 0))) : 0
  const landTotal = gt ? Number(gt.male_land || 0) + Number(gt.female_land || 0) : 0
  const seaTotal = gt ? Number(gt.male_sea || 0) + Number(gt.female_sea || 0) : 0
  const officersText = data?.duty_officers && data.duty_officers.length > 0 ? data.duty_officers.join(', ') : 'Duty Officers'

  const periodBtnCls = (active) =>
    active
      ? 'period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border-2 border-blue-700 bg-blue-700 text-white active'
      : 'period-btn px-3.5 py-1.5 rounded-xl font-black text-xs transition cursor-pointer border border-slate-300 bg-white text-slate-700'

  const fieldCls = 'bg-white border-2 border-slate-300 font-bold rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:border-blue-700'

  return (
    <div className="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between selection:bg-blue-600 selection:text-white">

      {/* Tricolor Flag Line at top of page */}
      <div className="tricolor-stripe"></div>

      {/* Official Flat Header */}
      <header className="bg-white border-b border-slate-200 px-6 py-3.5 flex flex-wrap items-center justify-between gap-4 shadow-sm no-print">
        <div className="flex items-center space-x-4">
          <Link to="/" className="w-10 h-10 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-200 font-bold transition">
            ←
          </Link>
          <div className="flex items-center space-x-3">
            <img src="/assets/images/BP-LOGO.png" alt="Bagong Pilipinas" className="h-10 w-auto object-contain" />
            <img src="/assets/images/owwa-logo.png" alt="OWWA Logo" className="h-10 w-auto object-contain" />
            <div className="border-l-2 border-slate-200 pl-3">
              <h1 className="text-base font-black text-slate-900 flex items-center gap-2">
                <span>OWWA Region 1 • PSD Head Monitoring</span>
                <span className="text-[10px] font-black px-2 py-0.5 rounded bg-blue-700 text-white">PACD</span>
              </h1>
              <p className="text-xs text-slate-500 font-semibold">Programs and Services Division (PSD) Official Matrix</p>
            </div>
          </div>
        </div>

        {/* Action Tools Bar */}
        <div className="flex items-center flex-wrap gap-2.5">
          <Link to="/admin" className="py-2.5 px-3.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
            <span>🔒</span>
            <span>Admin Console</span>
          </Link>
          <button type="button" onClick={openSettingsModal} className="py-2.5 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
            <span>⚙️</span>
            <span>Google Sheets Setup</span>
          </button>
          <button type="button" onClick={syncWithGoogleSheet} id="syncGsheetBtn" className="py-2.5 px-3.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black transition flex items-center gap-1.5 shadow-sm cursor-pointer">
            <span>🔄</span>
            <span>Sync to Google Sheets</span>
          </button>
          <button type="button" onClick={copyMatrixToClipboard} className="py-2.5 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-blue-700 border-2 border-blue-600 text-xs font-black transition flex items-center gap-1.5 cursor-pointer shadow-sm">
            <span>📋</span>
            <span>Copy for Sheet</span>
          </button>
          <button type="button" onClick={exportPsdCsv} className="py-2.5 px-3.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-black transition flex items-center gap-1.5 shadow-sm cursor-pointer">
            <span>📥</span>
            <span>Export CSV/Excel</span>
          </button>
          <button type="button" onClick={() => window.print()} className="py-2.5 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer shadow-sm">
            <span>🖨️</span>
            <span>Print Report</span>
          </button>
        </div>
      </header>

      {/* Main Content Area */}
      <main className="max-w-7xl mx-auto px-6 py-6 w-full flex-1">

        {/* Filter Controls Bar (Flat Card) */}
        <div className="flat-card rounded-2xl p-5 border-2 border-slate-200 mb-6 no-print">
          <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">

            {/* Period Type Tabs */}
            <div>
              <label className="block text-[11px] font-black text-slate-500 uppercase tracking-wider mb-2">
                Reporting Period
              </label>
              <div className="flex flex-wrap gap-1.5" id="periodTypeButtons">
                {PERIODS.map(([value, label]) => (
                  <button key={value} type="button" onClick={() => setPeriod(value)} className={periodBtnCls(periodType === value)} data-period={value}>
                    {label}
                  </button>
                ))}
              </div>
            </div>

            {/* Dynamic Period Inputs */}
            <div className="flex flex-wrap items-end gap-3">

              {/* Daily Input Container */}
              <div id="inputDailyContainer" className={periodType === 'daily' ? '' : 'hidden'}>
                <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Select Date</label>
                <input type="date" id="inputDaily" value={dailyDate} onChange={(e) => setDailyDate(e.target.value)} className={fieldCls} />
              </div>

              {/* Weekly Input Container */}
              <div id="inputWeeklyContainer" className={periodType === 'weekly' ? '' : 'hidden'}>
                <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Pick Date within Week</label>
                <input type="date" id="inputWeekly" value={weeklyDate} onChange={(e) => setWeeklyDate(e.target.value)} className={fieldCls} />
              </div>

              {/* Monthly Input Container */}
              <div id="inputMonthlyContainer" className={periodType === 'monthly' ? '' : 'hidden'}>
                <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Select Month &amp; Year</label>
                <input type="month" id="inputMonthly" value={monthlyDate} onChange={(e) => setMonthlyDate(e.target.value)} className={fieldCls} />
              </div>

              {/* Quarterly Container */}
              <div id="inputQuarterlyContainer" className={`gap-2 ${periodType === 'quarterly' ? 'flex' : 'hidden'}`}>
                <div>
                  <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Quarter</label>
                  <select id="inputQuarter" value={quarterNum} onChange={(e) => setQuarterNum(e.target.value)} className={fieldCls}>
                    <option value="1">1st Quarter (Jan - Mar)</option>
                    <option value="2">2nd Quarter (Apr - Jun)</option>
                    <option value="3">3rd Quarter (Jul - Sep)</option>
                    <option value="4">4th Quarter (Oct - Dec)</option>
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Year</label>
                  <input type="number" id="inputQuarterYear" value={quarterYear} onChange={(e) => setQuarterYear(e.target.value)} className={`w-24 ${fieldCls}`} />
                </div>
              </div>

              {/* Semi-Annual Container */}
              <div id="inputSemiAnnualContainer" className={`gap-2 ${periodType === 'semi_annual' ? 'flex' : 'hidden'}`}>
                <div>
                  <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Semester</label>
                  <select id="inputSemester" value={semesterNum} onChange={(e) => setSemesterNum(e.target.value)} className={fieldCls}>
                    <option value="1">1st Semester (Jan - Jun)</option>
                    <option value="2">2nd Semester (Jul - Dec)</option>
                  </select>
                </div>
                <div>
                  <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Year</label>
                  <input type="number" id="inputSemiYear" value={semiYear} onChange={(e) => setSemiYear(e.target.value)} className={`w-24 ${fieldCls}`} />
                </div>
              </div>

              {/* Annual Container */}
              <div id="inputAnnualContainer" className={periodType === 'annual' ? '' : 'hidden'}>
                <label className="block text-[10px] font-black uppercase text-slate-500 mb-1">Calendar Year</label>
                <input type="number" id="inputAnnualYear" value={annualYear} onChange={(e) => setAnnualYear(e.target.value)} className={`w-28 ${fieldCls}`} />
              </div>

              <button
                type="button"
                onClick={loadPsdReport}
                disabled={loading}
                className="py-2 px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black text-xs transition cursor-pointer shadow-sm disabled:opacity-50"
              >
                {loading ? 'Loading...' : 'Apply Filter'}
              </button>
            </div>

          </div>
        </div>

        {/* Executive Metrics Cards (no-print) */}
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 no-print">
          <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
            <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">Total Services Availed/Inquired</span>
            <div id="metricTotalServices" className="text-3xl font-black text-blue-700 mt-1">{gt?.total_services ?? 0}</div>
            <span className="text-[11px] text-slate-500 font-semibold">Across all programs</span>
          </div>

          <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
            <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">Unique Clients Logged</span>
            <div id="metricUniqueClients" className="text-3xl font-black text-emerald-600 mt-1">{data?.unique_clients ?? 0}</div>
            <span className="text-[11px] text-slate-500 font-semibold">Individual OFWs served</span>
          </div>

          <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
            <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">Gender Demographics</span>
            <div className="flex items-center gap-3 mt-1.5">
              <div className="text-sm font-black text-blue-800">👨 Male: <span id="metricMaleTotal">{maleTotal}</span></div>
              <div className="text-slate-300">|</div>
              <div className="text-sm font-black text-pink-700">👩 Female: <span id="metricFemaleTotal">{femaleTotal}</span></div>
            </div>
            <span className="text-[11px] text-slate-400 font-medium">Male vs Female Ratio</span>
          </div>

          <div className="flat-card rounded-2xl p-4 border-2 border-slate-200">
            <span className="text-[10px] uppercase font-black text-slate-400 tracking-wider">OFW Classification</span>
            <div className="flex items-center gap-3 mt-1.5">
              <div className="text-sm font-black text-indigo-700">✈️ Land: <span id="metricLandTotal">{landTotal}</span></div>
              <div className="text-slate-300">|</div>
              <div className="text-sm font-black text-teal-700">⚓ Sea: <span id="metricSeaTotal">{seaTotal}</span></div>
            </div>
            <span className="text-[11px] text-slate-400 font-medium">Land-Based vs Sea-Based</span>
          </div>
        </div>

        {/* Official Matrix Paper Container */}
        <div className="bg-white rounded-2xl border-2 border-slate-300 shadow-md p-6 sm:p-8 overflow-hidden print-paper print:p-0 print:border-none print:shadow-none print:overflow-visible">

          {/* Official OWWA Header */}
          <div className="text-center mb-6">
            <div className="text-sm md:text-base font-black text-red-600 uppercase tracking-wide">
              Overseas Workers Welfare Administration
            </div>
            <div className="text-xs md:text-sm font-extrabold text-slate-900 uppercase tracking-wider mt-0.5">
              REGION 1- PUBLIC ASSISTANCE AND COMPLAINTS DESK
            </div>
            <div className="text-xs font-black text-slate-800 uppercase tracking-widest mt-0.5">
              NUMBER OF SERVICES INQUIRED / OFFERED / AVAILED
            </div>
            <div className="text-xs md:text-sm font-black text-blue-800 uppercase mt-1 border-b-2 border-slate-900 inline-block px-6 pb-0.5">
              <span id="matrixPeriodTitle">{data?.period?.label || ''}</span>
            </div>
          </div>

          {/* Table Container */}
          <div className="overflow-x-auto print:overflow-visible">
            <table id="matrixTable" className="w-full text-left text-xs border-collapse border border-slate-400">
              <thead>
                <tr className="bg-slate-100 text-slate-900 border-b border-slate-400 text-center font-black">
                  <th rowSpan={2} className="border border-slate-400 py-2.5 px-3 text-left w-2/5">PROGRAM</th>
                  <th colSpan={2} className="border border-slate-400 py-1.5 px-2 bg-blue-50/60 text-blue-900">MALE</th>
                  <th colSpan={2} className="border border-slate-400 py-1.5 px-2 bg-pink-50/60 text-pink-900">FEMALE</th>
                  <th rowSpan={2} className="border border-slate-400 py-2.5 px-3 bg-slate-200/70 text-slate-900">TOTAL SERVICES</th>
                </tr>
                <tr className="bg-slate-50 text-[11px] text-slate-700 border-b border-slate-400 text-center font-bold">
                  <th className="border border-slate-400 py-1.5 px-2 bg-blue-50/40 text-blue-900 w-24">Land-Based</th>
                  <th className="border border-slate-400 py-1.5 px-2 bg-blue-50/40 text-blue-900 w-24">Sea-Based</th>
                  <th className="border border-slate-400 py-1.5 px-2 bg-pink-50/40 text-pink-900 w-24">Land-Based</th>
                  <th className="border border-slate-400 py-1.5 px-2 bg-pink-50/40 text-pink-900 w-24">Sea-Based</th>
                </tr>
              </thead>
              <tbody id="matrixTableBody" className="divide-y divide-slate-300">
                {loading ? (
                  <tr>
                    <td colSpan={6} className="text-center py-10 text-slate-400 font-medium">Loading official matrix data...</td>
                  </tr>
                ) : error ? (
                  <tr>
                    <td colSpan={6} className="text-center py-10 text-red-500 font-bold">{error}</td>
                  </tr>
                ) : data ? (
                  data.categories.map((catGroup) => {
                    const theme = CATEGORY_THEME[catGroup.category] || { headerBg: 'bg-slate-200 text-slate-800' }
                    return (
                      <Fragment key={catGroup.category}>
                        <tr className={`${theme.headerBg} font-black text-xs border-y-2 border-slate-400`}>
                          <td colSpan={6} className="py-2 px-3 uppercase tracking-wider">{catGroup.category}</td>
                        </tr>
                        {catGroup.items.map((item, i) => {
                          const rowHighlight = Number(item.total_services) > 0 ? 'bg-amber-50/50 font-bold' : 'hover:bg-slate-50'
                          const cell = (val, tone) => (
                            <td className={`border border-slate-300 py-1.5 px-2 text-center font-mono ${Number(val) > 0 ? `font-black ${tone}` : 'text-slate-400'}`}>
                              {Number(val) > 0 ? val : ''}
                            </td>
                          )
                          return (
                            <tr key={`${catGroup.category}-${i}`} className={`${rowHighlight} border-b border-slate-300`}>
                              <td className="border border-slate-300 py-1.5 px-3 text-slate-800">{item.service_name}</td>
                              {cell(item.male_land, 'text-blue-800 bg-blue-50/40')}
                              {cell(item.male_sea, 'text-blue-800 bg-blue-50/40')}
                              {cell(item.female_land, 'text-pink-800 bg-pink-50/40')}
                              {cell(item.female_sea, 'text-pink-800 bg-pink-50/40')}
                              <td className={`border border-slate-300 py-1.5 px-2 text-center font-mono font-black ${Number(item.total_services) > 0 ? 'text-slate-900 bg-slate-100' : 'text-slate-400'}`}>
                                {Number(item.total_services) > 0 ? item.total_services : ''}
                              </td>
                            </tr>
                          )
                        })}
                      </Fragment>
                    )
                  })
                ) : null}
              </tbody>
              <tfoot>
                {/* TOTAL SERVICES Row */}
                <tr className="bg-slate-200 text-slate-900 font-black text-xs border-t-2 border-slate-500 text-center">
                  <td className="border border-slate-400 py-2.5 px-3 text-left font-black tracking-wide">TOTAL SERVICES</td>
                  <td id="gtMaleLand" className="border border-slate-400 py-2 px-2 font-mono">{gt?.male_land || '-'}</td>
                  <td id="gtMaleSea" className="border border-slate-400 py-2 px-2 font-mono">{gt?.male_sea || '-'}</td>
                  <td id="gtFemaleLand" className="border border-slate-400 py-2 px-2 font-mono">{gt?.female_land || '-'}</td>
                  <td id="gtFemaleSea" className="border border-slate-400 py-2 px-2 font-mono">{gt?.female_sea || '-'}</td>
                  <td id="gtGrandTotal" className="border border-slate-400 py-2 px-3 font-mono font-black text-blue-800 text-sm bg-blue-100/60">{gt?.total_services || 0}</td>
                </tr>
              </tfoot>
            </table>
          </div>

          {/* Signatories */}
          <div className="mt-10 pt-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 text-xs font-bold text-slate-800">
            <div>
              <span className="text-slate-500 font-normal">Prepared by :</span>
              <div className="mt-4 pt-1 border-t border-slate-400 min-w-[200px] max-w-md text-center font-black leading-snug whitespace-normal break-words" id="matrixPreparedBy">
                {officersText}
              </div>
            </div>

            <div>
              <span className="text-slate-500 font-normal">Noted by :</span>
              <div className="mt-4 pt-1 border-t border-slate-400 min-w-[220px] text-center font-black">
                Programs &amp; Services Division (PSD) Head
              </div>
            </div>
          </div>

        </div>

      </main>

      {/* Modal: Google Sheets Setup (OHRIS GSync Service Account) */}
      {settingsModal ? (
        <div id="settingsModal" className="fixed inset-0 bg-slate-900/60 z-50 flex items-center justify-center p-4 no-print">
          <div className="bg-white border-2 border-slate-300 rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">

            <div className="px-6 py-4 bg-slate-900 text-white flex items-center justify-between border-b border-slate-800">
              <div className="flex items-center gap-3">
                <span className="text-2xl">📊</span>
                <div>
                  <h3 className="text-base font-black">Google Sheets Live Integration</h3>
                  <p className="text-xs text-slate-400">Direct server-to-server sync via OHRIS GSync Reader.</p>
                </div>
              </div>
              <button type="button" onClick={() => setSettingsModal(false)} className="w-8 h-8 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center font-black transition cursor-pointer">✕</button>
            </div>

            <div className="p-6 overflow-y-auto space-y-4 text-xs">

              {/* OHRIS GSync Service Account Status */}
              <div className="p-4 rounded-xl bg-emerald-50 border-2 border-emerald-300 space-y-2">
                <div className="flex items-center justify-between">
                  <div className="text-[11px] font-black uppercase text-emerald-800 tracking-wider flex items-center gap-1.5">
                    <span>⚡</span>
                    <span>OHRIS GSync Service Account Reader</span>
                  </div>
                  <span className="px-2.5 py-1 rounded-md bg-emerald-600 text-white font-black text-[10px] tracking-wide">
                    ACTIVE &amp; CONNECTED
                  </span>
                </div>
                <div className="font-mono text-xs font-bold text-slate-900 bg-white border border-emerald-200 rounded-lg p-2.5 select-all break-all" id="serviceAccountEmailDisplay">
                  {serviceEmail}
                </div>
                <div className="text-[11px] text-emerald-800 font-semibold flex items-center gap-1.5">
                  <span>✓</span>
                  <span>Shared as <b>Editor</b> on Google Sheet. Direct REST API authenticated (No webhook needed).</span>
                </div>
              </div>

              <div>
                <label className="block font-black text-slate-700 uppercase tracking-wider mb-1">
                  Target Google Spreadsheet ID
                </label>
                <input
                  type="text"
                  id="settingSheetId"
                  placeholder="1V3K0RgFG9N-JRrcmwRMy5eLXGaTvw4Cizfj9jH2iLow"
                  value={sheetId}
                  onChange={(e) => setSheetId(e.target.value)}
                  className="w-full text-xs font-mono bg-white border-2 border-slate-300 rounded-xl px-3 py-2.5 focus:border-blue-700 focus:outline-none"
                />
                <p className="text-[11px] text-slate-500 mt-1">
                  Found in your Google Sheet URL: <code className="bg-slate-100 px-1 py-0.5 rounded font-mono">/spreadsheets/d/<b>[SPREADSHEET_ID]</b>/edit</code>
                </p>
              </div>

              {/* Google Sheet Quick Link */}
              <div className="p-3.5 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-between">
                <div>
                  <div className="font-bold text-slate-900 text-xs">PACD MONITORING Sheet</div>
                  <div className="text-[11px] text-blue-700 font-medium">Tabs: <b>PACD_LOGS</b> (Transactions) &amp; <b>Sheet2</b> (Matrix)</div>
                </div>
                <a
                  id="openSheetLink"
                  href={`https://docs.google.com/spreadsheets/d/${sheetId}/edit`}
                  target="_blank"
                  rel="noreferrer"
                  className="py-1.5 px-3 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-bold text-xs transition inline-flex items-center gap-1 shadow-xs"
                >
                  <span>Open Sheet</span>
                  <span>↗</span>
                </a>
              </div>

            </div>

            <div className="px-6 py-4 bg-slate-100 border-t border-slate-200 flex items-center justify-end gap-2">
              <button type="button" onClick={() => setSettingsModal(false)} className="py-2 px-4 rounded-xl bg-white border border-slate-300 text-slate-700 font-bold transition cursor-pointer">
                Close
              </button>
              <button type="button" onClick={saveSettings} disabled={syncBusy} id="saveSettingsBtn" className="py-2 px-5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-black transition cursor-pointer shadow-sm disabled:opacity-50">
                Save Sheet Settings
              </button>
            </div>

          </div>
        </div>
      ) : null}

      {/* Footer */}
      <footer className="bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-500 font-medium no-print">
        Overseas Workers Welfare Administration • Region 1 Programs and Services Division (PSD) PACD System
      </footer>
    </div>
  )
}
