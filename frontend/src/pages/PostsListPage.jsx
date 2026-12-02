import { useCallback, useEffect, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { extractApiError, postsApi } from '../api/client';
import ConfirmModal from '../components/ConfirmModal';
import { useAuth } from '../context/AuthContext';

export default function PostsListPage() {
  const { user, canManagePost } = useAuth();
  const location = useLocation();

  const [posts, setPosts] = useState([]);
  const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [categories, setCategories] = useState([]);
  const [searchInput, setSearchInput] = useState('');
  const [filters, setFilters] = useState({ search: '', category: '', page: 1 });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [flash, setFlash] = useState(location.state?.flash || '');
  const [deleteTarget, setDeleteTarget] = useState(null);
  const [deleting, setDeleting] = useState(false);

  const loadPosts = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = { page: filters.page };
      if (filters.search) params.search = filters.search;
      if (filters.category) params.category = filters.category;

      const res = await postsApi.list(params);
      const paginator = res.data;
      setPosts(paginator.data || []);
      setPagination({
        current_page: paginator.current_page || 1,
        last_page: paginator.last_page || 1,
        total: paginator.total || 0,
      });
      setCategories(res.meta?.categories || []);
    } catch (err) {
      setError(extractApiError(err, 'Failed to load posts.').message);
    } finally {
      setLoading(false);
    }
  }, [filters]);

  useEffect(() => {
    loadPosts();
  }, [loadPosts]);

  function handleFilterSubmit(e) {
    e.preventDefault();
    setFilters((prev) => ({ ...prev, search: searchInput.trim(), page: 1 }));
  }

  function handleReset() {
    setSearchInput('');
    setFilters({ search: '', category: '', page: 1 });
  }

  async function confirmDelete() {
    if (!deleteTarget) return;
    setDeleting(true);
    setError('');
    try {
      await postsApi.remove(deleteTarget.id);
      setFlash(`Deleted "${deleteTarget.title}".`);
      setDeleteTarget(null);
      await loadPosts();
    } catch (err) {
      setError(extractApiError(err, 'Unable to delete post.').message);
      setDeleteTarget(null);
    } finally {
      setDeleting(false);
    }
  }

  return (
    <div className="container">
      <div className="page-header">
        <div>
          <h1>Posts Management</h1>
          <p className="subtitle">
            Browse all posts publicly. Sign in to create, or edit/delete your own posts (admins manage all).
          </p>
        </div>

        {user ? (
          <Link to="/posts/new" className="btn">
            + Create Post
          </Link>
        ) : (
          <Link to="/login" className="btn btn-secondary">
            Sign in to publish
          </Link>
        )}
      </div>

      {flash && <div className="alert alert-success">{flash}</div>}
      {error && <div className="alert alert-error">{error}</div>}

      <div className="card">
        <form onSubmit={handleFilterSubmit} className="filter-bar">
          <input
            type="text"
            placeholder="Search title, content, or author..."
            value={searchInput}
            onChange={(e) => setSearchInput(e.target.value)}
          />

          <select
            value={filters.category}
            onChange={(e) => setFilters((prev) => ({ ...prev, category: e.target.value, page: 1 }))}
          >
            <option value="">All Categories</option>
            {categories.map((cat) => (
              <option key={cat} value={cat}>
                {cat}
              </option>
            ))}
          </select>

          <button type="submit" className="btn">
            Filter
          </button>
          <button type="button" className="btn btn-secondary" onClick={handleReset}>
            Reset
          </button>
        </form>
      </div>

      {loading ? (
        <div className="card empty-state">Loading posts...</div>
      ) : posts.length === 0 ? (
        <div className="card empty-state">
          <p style={{ marginTop: 0 }}>No posts matched your criteria.</p>
          {user && (
            <Link to="/posts/new" className="btn btn-sm">
              Create your first post
            </Link>
          )}
        </div>
      ) : (
        <>
          <div className="post-grid">
            {posts.map((post) => {
              const isOwner = user && post.user_id === user.id;
              const manageable = canManagePost(post);

              return (
                <article key={post.id} className="post-card">
                  <div className="post-card-top">
                    <Link to={`/posts/${post.id}`} className="post-title-link">
                      {post.title}
                    </Link>
                    <div style={{ display: 'flex', gap: '0.4rem', flexWrap: 'wrap' }}>
                      <span className="badge badge-category">{post.category}</span>
                      {isOwner && <span className="badge badge-owner">Yours</span>}
                    </div>
                  </div>

                  <p className="post-excerpt">
                    {post.content.length > 170 ? `${post.content.slice(0, 170)}...` : post.content}
                  </p>

                  <div className="post-meta">
                    <span className="badge badge-author">By {post.author}</span>
                    {post.created_at && (
                      <span>{new Date(post.created_at).toLocaleDateString()}</span>
                    )}
                  </div>

                  <div className="post-actions">
                    <Link to={`/posts/${post.id}`} className="btn btn-secondary btn-sm">
                      View
                    </Link>
                    {manageable && (
                      <>
                        <Link to={`/posts/${post.id}/edit`} className="btn btn-secondary btn-sm">
                          Edit
                        </Link>
                        <button
                          type="button"
                          className="btn btn-danger btn-sm"
                          onClick={() => setDeleteTarget(post)}
                        >
                          Delete
                        </button>
                      </>
                    )}
                  </div>
                </article>
              );
            })}
          </div>

          <div className="pagination">
            <span style={{ color: 'var(--muted)', fontSize: '0.9rem' }}>
              Showing page {pagination.current_page} of {pagination.last_page} ({pagination.total} total)
            </span>
            <div style={{ display: 'flex', gap: '0.5rem' }}>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                disabled={pagination.current_page <= 1}
                onClick={() => setFilters((prev) => ({ ...prev, page: prev.page - 1 }))}
              >
                Previous
              </button>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                disabled={pagination.current_page >= pagination.last_page}
                onClick={() => setFilters((prev) => ({ ...prev, page: prev.page + 1 }))}
              >
                Next
              </button>
            </div>
          </div>
        </>
      )}

      <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Delete Post"
        message={`Are you sure you want to delete "${deleteTarget?.title || ''}"? This cannot be undone.`}
        busy={deleting}
        onConfirm={confirmDelete}
        onCancel={() => setDeleteTarget(null)}
      />
    </div>
  );
}
