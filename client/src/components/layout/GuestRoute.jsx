import { Navigate, Outlet } from 'react-router';
import LoadingIndicator from '../common/LoadingIndicator.jsx';

export default function GuestRoute({ isAuthenticated }) {
  if (isAuthenticated === null) {
  return <LoadingIndicator />;
  }
  if (isAuthenticated) {
    return <Navigate to="/categories" replace />;
  }
  return <Outlet />;
}