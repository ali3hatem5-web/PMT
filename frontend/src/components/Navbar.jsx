import { useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

export default function Navbar() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [loggingOut, setLoggingOut] = useState(false);

  async function handleLogout() {
    setLoggingOut(true);
    await logout();
    setLoggingOut(false);
    navigate('/');
  }

  return (
    <nav className="navbar">
      <Link to="/" className="navbar-brand">
        PMT — Posts Portal
      </Link>

      <div className="navbar-links">
        <NavLink to="/" end className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
          All Posts
        </NavLink>

        {user ? (
          <>
            <NavLink
              to="/posts/new"
              className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}
            >
              + New Post
            </NavLink>
            <span className="user-pill">
              <span>{user.name}</span>
              <span className={`badge ${user.role === 'admin' ? 'badge-admin' : 'badge-user'}`}>
                {user.role}
              </span>
            </span>
            <button
              type="button"
              className="btn btn-outline-light btn-sm"
              onClick={handleLogout}
              disabled={loggingOut}
            >
              {loggingOut ? 'Signing out...' : 'Logout'}
            </button>
          </>
        ) : (
          <>
            <NavLink to="/login" className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}>
              Login
            </NavLink>
            <NavLink to="/register" className="btn btn-sm">
              Register
            </NavLink>
          </>
        )}
      </div>
    </nav>
  );
}
