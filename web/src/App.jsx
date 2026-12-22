import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import { supabaseReady } from './lib/supabase.js'
import Portal from './pages/Portal.jsx'
import Guard from './pages/Guard.jsx'
import Staff from './pages/Staff.jsx'
import Display from './pages/Display.jsx'
import Admin from './pages/Admin.jsx'
import Reports from './pages/Reports.jsx'
import PsdReports from './pages/PsdReports.jsx'

export default function App() {
  if (!supabaseReady) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-100 p-4">
        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 max-w-lg">
          <h1 className="font-black text-lg text-slate-900">QMS is not configured yet</h1>
          <p className="text-sm text-slate-600 mt-2">
            This hosting site needs the Supabase URL and publishable key. Add these two variables in the Vercel project settings, then deploy again:
          </p>
          <ul className="text-xs font-mono bg-slate-100 rounded-lg p-3 mt-2 space-y-1">
            <li>VITE_SUPABASE_URL</li>
            <li>VITE_SUPABASE_PUBLISHABLE_KEY</li>
          </ul>
        </div>
      </div>
    )
  }

  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<Portal />} />
        <Route path="/guard" element={<Guard />} />
        <Route path="/staff" element={<Staff />} />
        <Route path="/staff/:counter" element={<Staff />} />
        <Route path="/display" element={<Display />} />
        <Route path="/admin" element={<Admin />} />
        <Route path="/reports" element={<Reports />} />
        <Route path="/psd-reports" element={<PsdReports />} />

        {/* Old PHP page names, kept so bookmarks still work */}
        <Route path="/index.php" element={<Navigate to="/" replace />} />
        <Route path="/guard.php" element={<Navigate to="/guard" replace />} />
        <Route path="/staff.php" element={<Navigate to="/staff" replace />} />
        <Route path="/display.php" element={<Navigate to="/display" replace />} />
        <Route path="/admin.php" element={<Navigate to="/admin" replace />} />
        <Route path="/reports.php" element={<Navigate to="/reports" replace />} />
        <Route path="/psd_reports.php" element={<Navigate to="/psd-reports" replace />} />

        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </BrowserRouter>
  )
}
