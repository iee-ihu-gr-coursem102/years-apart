import { Navigate, Outlet } from 'react-router';
import LoadingIndicator from '../common/LoadingIndicator.jsx';

export default function ProtectedRoute({ isAuthenticated }) {
  if (isAuthenticated === null) {
  return <LoadingIndicator />;
  }
  if (!isAuthenticated) {
    return <Navigate to="/auth" replace />;
    }
return <Outlet />;
}