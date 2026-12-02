import { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { extractApiError } from '../api/client';
import { useAuth } from '../context/AuthContext';

const DEMO_ACCOUNTS = [
  { label: 'Admin (manages all posts)', email: 'admin@pmt.test', password: 'password123', role: 'admin' },
  { label: 'Sara Ali (standard user)', email: 'sara@pmt.test', password: 'password123', role: 'user' },
  { label: 'Omar Hassan (standard user)', email: 'omar@pmt.test', password: 'password123', role: 'user' },
];

export default function LoginPage() {
  const { login } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const redirectTo = location.state?.from || '/';

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [fieldErrors, setFieldErrors] = useState({});

  async function handleSubmit(e) {
    e.preventDefault();
    setSubmitting(true);
    setError('');
    setFieldErrors({});

    try {
      await login({ email, password });
      navigate(redirectTo, { replace: true, state: { flash: 'Signed in successfully.' } });
    } catch (err) {
      const parsed = extractApiError(err, 'Login failed.');
      setError(parsed.message);
      setFieldErrors(parsed.fieldErrors);
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="auth-container">
      <div className="card">
        <h1 style={{ marginTop: 0, marginBottom: '0.3rem', fontSize: '1.5rem' }}>Sign In</h1>
        <p className="subtitle" style={{ marginBottom: '1.25rem' }}>
          Access your PMT account to create and manage posts.
        </p>

        {error && <div className="alert alert-error">{error}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label htmlFor="email">Email</label>
            <input
              id="email"
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="you@pmt.test"
              required
            />
            {fieldErrors.email && <div className="field-error">{fieldErrors.email[0]}</div>}
          </div>

          <div className="form-group">
            <label htmlFor="password">Password</label>
            <input
              id="password"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder="Enter password"
              required
            />
            {fieldErrors.password && <div className="field-error">{fieldErrors.password[0]}</div>}
          </div>

          <button type="submit" className="btn" style={{ width: '100%' }} disabled={submitting}>
            {submitting ? 'Signing in...' : 'Sign In'}
          </button>
        </form>

        <p style={{ marginTop: '1rem', marginBottom: 0, textAlign: 'center', fontSize: '0.9rem' }}>
          Don&apos;t have an account?{' '}
          <Link to="/register" style={{ color: 'var(--primary)', fontWeight: 600 }}>
            Register here
          </Link>
        </p>

        <div className="demo-box">
          <strong>Quick Demo Accounts (click to fill):</strong>
          <div className="demo-accounts">
            {DEMO_ACCOUNTS.map((acc) => (
              <button
                key={acc.email}
                type="button"
                className="demo-btn"
                onClick={() => {
                  setEmail(acc.email);
                  setPassword(acc.password);
                  setError('');
                  setFieldErrors({});
                }}
              >
                <span>
                  <strong>{acc.email}</strong> — {acc.label}
                </span>
                <span className={`badge ${acc.role === 'admin' ? 'badge-admin' : 'badge-user'}`}>
                  {acc.role}
                </span>
              </button>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
