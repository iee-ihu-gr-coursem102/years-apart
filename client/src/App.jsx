import { useEffect, useState } from 'react'
import { Routes, Route, Link } from 'react-router'
import Navbar from './components/layout/Navbar.jsx'
import ProtectedRoute from './components/layout/ProtectedRoute.jsx'
import GuestRoute from './components/layout/GuestRoute.jsx'
import Toast from './components/common/Toast.jsx'
import PageContainer from './components/common/PageContainer.jsx'
import HomePage from './pages/HomePage.jsx'
import AuthPage from './pages/AuthPage.jsx'
import GamePage from './pages/GamePage.jsx'
import CategoriesPage from './pages/CategoriesPage.jsx'
import DashboardPage from './pages/DashboardPage.jsx'
import ProfilePage from './pages/ProfilePage.jsx'
import { updateNickname, changePassword, deleteAccount } from './api/profileApi.js'
import { setRateLimitedHandler, setUnauthorizedHandler } from './api/http.js'
import { useAuth } from './hooks/useAuth.js'

export default function App() {
  const { user, isAuthenticated, isLoading, logout, setUser } = useAuth()
  const [toastMessage, setToastMessage] = useState('')

  // null tells the route guards that we don't know yet who the user is
  const authStatus = isLoading ? null : isAuthenticated

  useEffect(() => {
    setRateLimitedHandler(setToastMessage)
    setUnauthorizedHandler(() => setUser(null))
    return () => {
      setRateLimitedHandler(null)
      setUnauthorizedHandler(null)
    }
  }, [setUser])

  async function handleLogout() {
    try {
      await logout()
    } catch {
      setToastMessage('Could not log out. Check your connection and try again.')
    }
  }

  async function handleSaveNickname(nickname) {
    const updatedUser = await updateNickname(nickname)
    setUser(updatedUser)
  }

  function handleAccountDeleted() {
    setUser(null)
  }

  return (
    <>
      <Navbar isAuthenticated={authStatus} onLogout={handleLogout} />
      <Toast message={toastMessage} onClose={() => setToastMessage('')} />
      <PageContainer>
        <Routes>
                    <Route path="/" element={<HomePage />} />
          <Route path="/quick-play" element={<GamePage mode="quick" />} />

          <Route element={<GuestRoute isAuthenticated={authStatus} />}>
            <Route path="/auth" element={<AuthPage />} />
          </Route>

          <Route element={<ProtectedRoute isAuthenticated={authStatus} />}>
            <Route
                path="/profile"
                element={
                    <ProfilePage
                        user={user}
                        onSaveNickname={handleSaveNickname}
                        onChangePassword={changePassword}
                        onDeleteAccount={deleteAccount}
                        onAccountDeleted={handleAccountDeleted}
                        onToast={setToastMessage}
                    />
                }
            />
            <Route path="/categories" element={<CategoriesPage />} />
            <Route path="/dashboard" element={<DashboardPage />} />
            <Route path="/play/:slug" element={<GamePage mode="member" />} />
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
