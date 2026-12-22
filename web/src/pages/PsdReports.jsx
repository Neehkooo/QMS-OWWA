import { Fragment, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { todayISO, monthISO } from '../lib/format'
import { toCsv, downloadFile } from '../lib/csv'

const inputCls =
  'text-sm font-semibold border-2 border-slate-300 rounded-xl px-3 py-2 focus:border-blue-700 focus:outline-none bg-white'

const PERIOD_TYPES = [
  ['daily', 'Daily'],
  ['weekly', 'Weekly'],
  ['monthly', 'Monthly'],
  ['quarterly', 'Quarterly'],
  ['semi_annual', 'Semi-Annual'],
  ['annual', 'Annual'],
  ['custom', 'Custom Range'],
]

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
  const [periodType, setPeriodType] = useState('monthly')
  const [dateValue, setDateValue] = useState(monthISO())
  const [dateTo, setDateTo] = useState(todayISO())
  const [yearValue, setYearValue] = useState(nowYear())
  const [periodNum, setPeriodNum] = useState('1')
  const [data, setData] = useState(null)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  function changeType(next) {
    setPeriodType(next)
    if (next === 'daily' || next === 'weekly') setDateValue(todayISO())
    else if (next === 'monthly') setDateValue(monthISO())
    else if (next === 'custom') { setDateValue(todayISO()); setDateTo(todayISO()) }
    else if (next === 'quarterly') { setYearValue(nowYear()); setPeriodNum(nowQuarter()) }
    else if (next === 'semi_annual') { setYearValue(nowYear()); setPeriodNum(nowSemester()) }
    else if (next === 'annual') setYearValue(nowYear())
  }

  async function load() {
    setLoading(true)
    setError('')
    const r = await api.getPsdReport({
      period_type: periodType,
      date_value: periodType === 'custom' ? dateValue : dateValue,
      date_to: periodType === 'custom' ? dateTo : '',
      year_value: yearValue,
      period_num: periodType === 'quarterly' || periodType === 'semi_annual' ? periodNum : '',
    })
    setLoading(false)
    if (r.success) setData(r)
    else setError(r.message || 'Could not load the report.')
  }

  useEffect(() => { load() /* eslint-disable-next-line react-hooks/exhaustive-deps */ }, [])

  function exportCsv() {
    if (!data) return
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
    rows.push(['Prepared by : Duty Officers'])

    const safeLabel = String(data.period.label).replace(/[ ,\-()]/g, '_')
    downloadFile(`PACD_Monitoring_${safeLabel}.csv`, toCsv(rows))
  }

  const num = (v) => (Number(v) ? <span className="font-black text-slate-900">{v}</span> : <span className="text-slate-300">0</span>)

  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-blue-900 text-white">
        <div className="max-w-7xl mx-auto px-4 py-3 flex items-center gap-3">
          <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-9 w-9 rounded-full bg-white p-1 object-contain" />
          <div className="flex-1">
            <div className="text-[10px] font-bold uppercase tracking-widest text-blue-200">OWWA Region 1 · PACD &amp; Migrant&apos;s Brew</div>
            <div className="font-black leading-tight">PSD Monitoring · Services Matrix</div>
          </div>
          <Link to="/" className="text-xs font-bold bg-white/10 hover:bg-white/20 rounded-lg px-3 py-1.5 no-print">Home</Link>
        </div>
      </header>

      <main className="max-w-7xl mx-auto px-4 py-5 space-y-5">
        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-wrap items-end gap-3 no-print">
          <label className="block">
            <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Period</span>
            <select className={inputCls} value={periodType} onChange={(e) => changeType(e.target.value)}>
              {PERIOD_TYPES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
          </label>

          {periodType === 'daily' || periodType === 'weekly' ? (
            <label className="block">
              <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">
                {periodType === 'daily' ? 'Date' : 'Any date in the week'}
              </span>
              <input type="date" className={inputCls} value={dateValue} onChange={(e) => setDateValue(e.target.value)} />
            </label>
          ) : null}

          {periodType === 'monthly' ? (
            <label className="block">
              <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Month</span>
              <input type="month" className={inputCls} value={dateValue} onChange={(e) => setDateValue(e.target.value)} />
            </label>
          ) : null}

          {periodType === 'quarterly' || periodType === 'semi_annual' || periodType === 'annual' ? (
            <label className="block">
              <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Year</span>
              <input type="number" min="2000" max="2100" className={`${inputCls} w-28`} value={yearValue}
                onChange={(e) => setYearValue(e.target.value)} />
            </label>
          ) : null}

          {periodType === 'quarterly' ? (
            <label className="block">
              <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Quarter</span>
              <select className={inputCls} value={periodNum} onChange={(e) => setPeriodNum(e.target.value)}>
                <option value="1">1st (Jan - Mar)</option>
                <option value="2">2nd (Apr - Jun)</option>
                <option value="3">3rd (Jul - Sep)</option>
                <option value="4">4th (Oct - Dec)</option>
              </select>
            </label>
          ) : null}

          {periodType === 'semi_annual' ? (
            <label className="block">
              <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Semester</span>
              <select className={inputCls} value={periodNum} onChange={(e) => setPeriodNum(e.target.value)}>
                <option value="1">1st (Jan - Jun)</option>
                <option value="2">2nd (Jul - Dec)</option>
              </select>
            </label>
          ) : null}

          {periodType === 'custom' ? (
            <>
              <label className="block">
                <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Date From</span>
                <input type="date" className={inputCls} value={dateValue} onChange={(e) => setDateValue(e.target.value)} />
              </label>
              <label className="block">
                <span className="block text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">Date To</span>
                <input type="date" className={inputCls} value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
              </label>
            </>
          ) : null}

          <button onClick={load} disabled={loading}
            className="px-4 py-2.5 rounded-xl bg-blue-700 text-white text-sm font-black hover:bg-blue-800 disabled:opacity-60">
            {loading ? 'Loading...' : 'Refresh Report'}
          </button>
          <button onClick={exportCsv} disabled={!data}
            className="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-black hover:bg-slate-800 disabled:opacity-50">
            Export CSV
          </button>
          <button onClick={() => window.print()} disabled={!data}
            className="px-4 py-2.5 rounded-xl border-2 border-slate-300 text-slate-800 text-sm font-black hover:border-slate-500 disabled:opacity-50">
            Print
          </button>
        </div>

        {error ? (
          <div className="text-sm font-bold text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2">{error}</div>
        ) : null}

        {data ? (
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div className="text-center">
              <div className="text-[11px] font-black uppercase tracking-widest text-slate-500">Overseas Workers Welfare Administration</div>
              <div className="text-sm font-black text-slate-900">REGION 1 - PUBLIC ASSISTANCE AND COMPLAINTS DESK</div>
              <div className="text-xs font-bold text-slate-600">NUMBER OF SERVICES INQUIRED / OFFERED / AVAILED</div>
              <div className="mt-2 inline-block text-sm font-black text-blue-900 bg-blue-50 border border-blue-200 rounded-lg px-3 py-1">
                {data.period.label}
              </div>
              <div className="text-[11px] text-slate-500 mt-1">{data.period.subtitle}</div>
            </div>

            <div className="overflow-x-auto mt-4">
              <table className="w-full text-xs border border-slate-300">
                <thead>
                  <tr className="bg-slate-100">
                    <th rowSpan={2} className="border border-slate-300 px-3 py-2 text-left font-black uppercase tracking-wider text-[10px]">Program</th>
                    <th colSpan={2} className="border border-slate-300 px-3 py-1.5 font-black uppercase tracking-wider text-[10px] text-center">Male</th>
                    <th colSpan={2} className="border border-slate-300 px-3 py-1.5 font-black uppercase tracking-wider text-[10px] text-center">Female</th>
                    <th rowSpan={2} className="border border-slate-300 px-3 py-2 font-black uppercase tracking-wider text-[10px] text-center">Total Services</th>
                  </tr>
                  <tr className="bg-slate-50">
                    <th className="border border-slate-300 px-3 py-1.5 text-[10px] font-bold text-slate-600">Land-Based</th>
                    <th className="border border-slate-300 px-3 py-1.5 text-[10px] font-bold text-slate-600">Sea-Based</th>
                    <th className="border border-slate-300 px-3 py-1.5 text-[10px] font-bold text-slate-600">Land-Based</th>
                    <th className="border border-slate-300 px-3 py-1.5 text-[10px] font-bold text-slate-600">Sea-Based</th>
                  </tr>
                </thead>
                <tbody>
                  {data.categories.map((cat) => (
                    <Fragment key={cat.category}>
                      <tr className="bg-blue-50">
                        <td colSpan={6} className="border border-slate-300 px-3 py-2 font-black text-[11px] uppercase tracking-wide text-blue-900">
                          {cat.category}
                        </td>
                      </tr>
                      {cat.items.map((it, i) => (
                        <tr key={`${cat.category}-${i}`}>
                          <td className="border border-slate-300 px-3 py-1.5">{it.service_name}</td>
                          <td className="border border-slate-300 px-3 py-1.5 text-center">{num(it.male_land)}</td>
                          <td className="border border-slate-300 px-3 py-1.5 text-center">{num(it.male_sea)}</td>
                          <td className="border border-slate-300 px-3 py-1.5 text-center">{num(it.female_land)}</td>
                          <td className="border border-slate-300 px-3 py-1.5 text-center">{num(it.female_sea)}</td>
                          <td className="border border-slate-300 px-3 py-1.5 text-center">{num(it.total_services)}</td>
                        </tr>
                      ))}
                      <tr className="bg-slate-50 font-black">
                        <td className="border border-slate-300 px-3 py-1.5 text-right uppercase text-[10px] tracking-wider text-slate-600">Subtotal</td>
                        <td className="border border-slate-300 px-3 py-1.5 text-center">{cat.subtotal.male_land}</td>
                        <td className="border border-slate-300 px-3 py-1.5 text-center">{cat.subtotal.male_sea}</td>
                        <td className="border border-slate-300 px-3 py-1.5 text-center">{cat.subtotal.female_land}</td>
                        <td className="border border-slate-300 px-3 py-1.5 text-center">{cat.subtotal.female_sea}</td>
                        <td className="border border-slate-300 px-3 py-1.5 text-center">{cat.subtotal.total_services}</td>
                      </tr>
                    </Fragment>
                  ))}
                  <tr className="bg-blue-900 text-white font-black">
                    <td className="border border-blue-900 px-3 py-2 text-right uppercase text-[11px] tracking-wider">Total Services</td>
                    <td className="border border-blue-900 px-3 py-2 text-center">{data.grand_total.male_land}</td>
                    <td className="border border-blue-900 px-3 py-2 text-center">{data.grand_total.male_sea}</td>
                    <td className="border border-blue-900 px-3 py-2 text-center">{data.grand_total.female_land}</td>
                    <td className="border border-blue-900 px-3 py-2 text-center">{data.grand_total.female_sea}</td>
                    <td className="border border-blue-900 px-3 py-2 text-center">{data.grand_total.total_services}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div className="grid gap-3 sm:grid-cols-2 mt-4 text-xs">
              <div className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                <span className="font-black uppercase tracking-wider text-[10px] text-slate-500">Unique Clients Served</span>
                <div className="text-lg font-black text-slate-900">{data.unique_clients}</div>
              </div>
              <div className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                <span className="font-black uppercase tracking-wider text-[10px] text-slate-500">Duty Officers</span>
                <div className="font-bold text-slate-900 mt-0.5">
                  {(data.duty_officers || []).length ? data.duty_officers.join(', ') : '—'}
                </div>
              </div>
            </div>
          </div>
        ) : null}
      </main>
    </div>
  )
}
