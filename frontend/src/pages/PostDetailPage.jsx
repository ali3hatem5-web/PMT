import { useEffect, useState } from 'react';
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom';
import { extractApiError, postsApi } from '../api/client';
import ConfirmModal from '../components/ConfirmModal';
import { useAuth } from '../context/AuthContext';

export default function PostDetailPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const location = useLocation();
  const { user, canManagePost } = useAuth();

  const [post, setPost] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [deleting, setDeleting] = useState(false);

  const flash = location.state?.flash || '';

  useEffect(() => {
    let cancelled = false;
    setLoading(true);
    setError('');

    postsApi
      .get(id)
      .then((data) => {
        if (!cancelled) setPost(data);
      })
      .catch((err) => {
        if (!cancelled) {
          const parsed = extractApiError(err, 'Post not found.');
          setError(parsed.status === 404 ? 'Post not found.' : parsed.message);
        }
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });

    return () => {
      cancelled = true;
    };
  }, [id]);

  async function handleDelete() {
    setDeleting(true);
    try {
      await postsApi.remove(id);
      navigate('/', { state: { flash: `Deleted "${post.title}".` } });
    } catch (err) {
      setError(extractApiError(err, 'Unable to delete this post.').message);
      setConfirmOpen(false);
    } finally {
      setDeleting(false);
    }
  }

  return (
    <div className="container">
      <div className="page-header">
        <Link to="/" className="btn btn-secondary btn-sm">
          ← Back to Posts
        </Link>
        {post && canManagePost(post) && (
          <div style={{ display: 'flex', gap: '0.5rem' }}>
            <Link to={`/posts/${post.id}/edit`} className="btn btn-secondary btn-sm">
              Edit Post
            </Link>
            <button type="button" className="btn btn-danger btn-sm" onClick={() => setConfirmOpen(true)}>
              Delete Post
            </button>
          </div>
        )}
      </div>

      {flash && <div className="alert alert-success">{flash}</div>}
      {error && <div className="alert alert-error">{error}</div>}

      {loading ? (
        <div className="card empty-state">Loading post...</div>
      ) : post ? (
        <article className="card">
          <div style={{ display: 'flex', gap: '0.5rem', flexWrap: 'wrap', marginBottom: '0.75rem' }}>
            <span className="badge badge-category">{post.category}</span>
            <span className="badge badge-author">By {post.author}</span>
            {user && post.user_id === user.id && <span className="badge badge-owner">Your Post</span>}
          </div>

          <h1 style={{ marginTop: 0, marginBottom: '0.75rem' }}>{post.title}</h1>

          <div className="post-meta" style={{ marginBottom: '1.25rem', paddingBottom: '0.9rem', borderBottom: '1px solid var(--border)' }}>
            {post.created_at && <span>Published: {new Date(post.created_at).toLocaleString()}</span>}
            {post.updated_at && <span>Updated: {new Date(post.updated_at).toLocaleString()}</span>}
          </div>

          <div className="post-body">{post.content}</div>
        </article>
      ) : null}

      <ConfirmModal
        open={confirmOpen}
        title="Delete Post"
        message={`Are you sure you want to delete "${post?.title || ''}"?`}
        busy={deleting}
        onConfirm={handleDelete}
        onCancel={() => setConfirmOpen(false)}
      />
    </div>
  );
}
