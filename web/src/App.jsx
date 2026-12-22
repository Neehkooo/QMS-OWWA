import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import Portal from './pages/Portal.jsx'
import Guard from './pages/Guard.jsx'
import Staff from './pages/Staff.jsx'
import Display from './pages/Display.jsx'
import Admin from './pages/Admin.jsx'
import Reports from './pages/Reports.jsx'
import PsdReports from './pages/PsdReports.jsx'

export default function App() {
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
