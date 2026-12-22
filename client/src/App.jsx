import { useEffect, useState } from 'react'
import Navbar from './components/layout/Navbar.jsx';
import { Routes, Route, Link } from 'react-router';
import ProtectedRoute from './components/layout/ProtectedRoute.jsx';
import GuestRoute from './components/layout/GuestRoute.jsx';
import { setRateLimitedHandler, setUnauthorizedHandler } from './api/http'
import Toast from './components/common/Toast'
import PageContainer from './components/common/PageContainer.jsx'

export default function App() {
  const [isAuthenticated, setIsAuthenticated] = useState(false)
  const [toastMessage, setToastMessage] = useState('')

  useEffect(() => {
    setRateLimitedHandler(setToastMessage)
    setUnauthorizedHandler(() => setIsAuthenticated(false))
    return () => {
        setRateLimitedHandler(null)
        setUnauthorizedHandler(null)
    }
  }, [])

  return (
    <>
      <Navbar isAuthenticated={isAuthenticated} onLogout={() => setIsAuthenticated(false)}/>
        <Toast message={toastMessage} onClose={() => setToastMessage('')} />
      <PageContainer>
        <Routes>
          <Route path="/" element={<h2>Home</h2>} />
          <Route path="/quick-play" element={<h2>Quick Play</h2>} />

          <Route element={<GuestRoute isAuthenticated={isAuthenticated} />}>
            <Route path="/auth" element={<h2>Login / Register</h2>} />
          </Route>

          <Route element={<ProtectedRoute isAuthenticated={isAuthenticated} />}>
            <Route path="/profile" element={<h2>Profile</h2>} />
            <Route path="/categories" element={<h2>Categories</h2>} />
            <Route path="/dashboard" element={<h2>Dashboard</h2>} />
            <Route path="/play/:slug" element={<h2>Play</h2>} />
          </Route>

          <Route path="*" element={
            <div>
              <h2>Page not found</h2>
              <Link to="/">Back to home</Link>
            </div>
          } />
        </Routes>
      </PageContainer>
    </>
  )
}
