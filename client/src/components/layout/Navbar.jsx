import { Link } from 'react-router';
import Button from '../common/Button'
export default function Navbar({ isAuthenticated = false, onLogout }) {
    const linkClass = 'inline-flex items-center min-h-12 text-aegean hover:text-aegean-hover hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aegean'
    return (
        <nav className="flex flex-col sm:flex-row gap-6 justify-between items-center p-4 bg-papyrus text-ink border-b border-ochre">
            <Link to="/" className="font-heading font-bold text-xl text-aegean">
                Years Apart
            </Link>
            <div className={`flex flex-wrap justify-center gap-4 items-center ${isAuthenticated === null ? 'invisible' : ''}`}>
                {isAuthenticated ? (
                    <>
                        <Link to="/categories" className={linkClass}>
                            Categories
                        </Link>
                        <Link to="/dashboard" className={linkClass}>
                            Dashboard
                        </Link>
                        <Link to="/profile" className={linkClass}>
                            Profile
                        </Link>
                        <Button variant="secondary" onClick={onLogout}>
                            Logout
                        </Button>
                    </>
                ) : (
                    <>
                        <Link to="/quick-play" className={linkClass}>
                            Quick Play
                        </Link>
                        <Link to="/auth" className="inline-flex items-center min-h-12 px-6 rounded-lg bg-ochre text-ink hover:bg-ochre-hover">
                            Login/Register
                        </Link>
                    </>
                )}
            </div>
        </nav>
    );
}