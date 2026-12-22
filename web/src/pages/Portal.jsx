import { Link } from 'react-router-dom'

const cards = [
  { to: '/guard', title: 'Guard Kiosk', text: 'Issue a new queue ticket for a client.', badge: 'Kiosk', color: 'bg-blue-700' },
  { to: '/staff/1', title: 'Counter 1', text: 'Public Assistance and Claims lane.', badge: 'PA', color: 'bg-emerald-700' },
  { to: '/staff/2', title: 'Counter 2', text: 'Public Assistance and Claims lane.', badge: 'PA', color: 'bg-emerald-700' },
  { to: '/staff/3', title: 'Cash Counter', text: 'Cash lane.', badge: 'Cash', color: 'bg-amber-600' },
  { to: '/display', title: 'TV Display', text: 'Now serving board for the waiting area.', badge: 'Display', color: 'bg-slate-800' },
  { to: '/reports', title: 'Audit Reports', text: 'Queue logs, waiting times and CSV export.', badge: 'Reports', color: 'bg-indigo-700' },
  { to: '/psd-reports', title: 'PSD Monitoring', text: 'Services matrix by gender and OFW category.', badge: 'PSD', color: 'bg-indigo-700' },
  { to: '/admin', title: 'Admin', text: 'Settings, daily reset, backup and restore.', badge: 'Admin', color: 'bg-rose-700' },
]

export default function Portal() {
  return (
    <div className="min-h-screen bg-slate-100">
      <header className="bg-blue-900 text-white">
        <div className="max-w-6xl mx-auto px-4 py-5 flex items-center gap-4">
          <img src="/assets/images/owwa-logo.png" alt="OWWA" className="h-12 w-12 rounded-full bg-white p-1 object-contain" />
          <div>
            <div className="text-xs font-bold uppercase tracking-widest text-blue-200">Overseas Workers Welfare Administration · Region 1</div>
            <h1 className="text-xl md:text-2xl font-black">PACD &amp; Migrant&apos;s Brew Queuing System</h1>
          </div>
        </div>
      </header>

      <main className="max-w-6xl mx-auto px-4 py-8">
        <p className="text-sm text-slate-600 mb-6">Choose the screen for this computer.</p>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {cards.map((c) => (
            <Link
              key={c.to}
              to={c.to}
              className="group bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md hover:border-blue-400 transition"
            >
              <div className="flex items-center justify-between mb-3">
                <span className={`text-[10px] font-black uppercase tracking-wider text-white px-2 py-1 rounded ${c.color}`}>{c.badge}</span>
                <span className="text-slate-300 group-hover:text-blue-600 text-lg">→</span>
              </div>
              <h2 className="font-black text-slate-900">{c.title}</h2>
              <p className="text-xs text-slate-500 mt-1">{c.text}</p>
            </Link>
          ))}
        </div>
      </main>
    </div>
  )
}
