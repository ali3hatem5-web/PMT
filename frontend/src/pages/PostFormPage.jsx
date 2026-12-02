import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { extractApiError, postsApi } from '../api/client';
import { useAuth } from '../context/AuthContext';

export default function PostFormPage() {
  const { id } = useParams();
  const isEdit = Boolean(id);
  const navigate = useNavigate();
  const { user, canManagePost } = useAuth();

  const [form, setForm] = useState({
    title: '',
    author: user?.name || '',
    category: '',
    content: '',
  });
  const [loading, setLoading] = useState(isEdit);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [fieldErrors, setFieldErrors] = useState({});
  const [forbidden, setForbidden] = useState(false);

  useEffect(() => {
    if (!isEdit) {
      setForm((prev) => ({ ...prev, author: prev.author || user?.name || '' }));
      return;
    }

    let cancelled = false;
    setLoading(true);
    setError('');
    setForbidden(false);

    postsApi
      .get(id)
      .then((post) => {
        if (cancelled) return;
        if (!canManagePost(post)) {
          setForbidden(true);
          setError('You are not authorized to edit this post (only the owner or an admin can edit).');
          return;
        }
        setForm({
          title: post.title || '',
          author: post.author || '',
          category: post.category || '',
          content: post.content || '',
        });
      })
      .catch((err) => {
        if (!cancelled) {
          setError(extractApiError(err, 'Could not load post.').message);
        }
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });

    return () => {
      cancelled = true;
    };
  }, [id, isEdit, user, canManagePost]);

  function handleChange(field) {
    return (e) => {
      setForm((prev) => ({ ...prev, [field]: e.target.value }));
      setFieldErrors((prev) => ({ ...prev, [field]: undefined }));
    };
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setSubmitting(true);
    setError('');
    setFieldErrors({});

    try {
      if (isEdit) {
        const updated = await postsApi.update(id, form);
        navigate(`/posts/${updated.id}`, { state: { flash: 'Post updated successfully.' } });
      } else {
        const created = await postsApi.create(form);
        navigate(`/posts/${created.id}`, { state: { flash: 'Post created successfully.' } });
      }
    } catch (err) {
      const parsed = extractApiError(err, 'Failed to save post.');
      setError(parsed.message);
      setFieldErrors(parsed.fieldErrors);
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="container" style={{ maxWidth: '720px' }}>
      <div className="page-header">
        <h1>{isEdit ? 'Edit Post' : 'Create New Post'}</h1>
        <Link to={isEdit ? `/posts/${id}` : '/'} className="btn btn-secondary btn-sm">
          Cancel
        </Link>
      </div>

      {error && <div className="alert alert-error">{error}</div>}

      {loading ? (
        <div className="card empty-state">Loading post...</div>
      ) : forbidden ? (
        <div className="card">
          <Link to={`/posts/${id}`} className="btn btn-secondary">
            Return to Post
          </Link>
        </div>
      ) : (
        <form onSubmit={handleSubmit} className="card">
          <div className="form-group">
            <label htmlFor="title">Title</label>
            <input
              id="title"
              type="text"
              value={form.title}
              onChange={handleChange('title')}
              placeholder="Enter post title"
              required
            />
            {fieldErrors.title && <div className="field-error">{fieldErrors.title[0]}</div>}
          </div>

          <div className="form-group">
            <label htmlFor="category">Category</label>
            <input
              id="category"
              type="text"
              value={form.category}
              onChange={handleChange('category')}
              placeholder="e.g. Laravel, React, Database, API"
              required
            />
            {fieldErrors.category && <div className="field-error">{fieldErrors.category[0]}</div>}
          </div>

          <div className="form-group">
            <label htmlFor="author">Author Display Name</label>
            <input
              id="author"
              type="text"
              value={form.author}
              onChange={handleChange('author')}
              placeholder="Your name"
              required={isEdit}
            />
            {fieldErrors.author && <div className="field-error">{fieldErrors.author[0]}</div>}
          </div>

          <div className="form-group">
            <label htmlFor="content">Content</label>
            <textarea
              id="content"
              rows={8}
              value={form.content}
              onChange={handleChange('content')}
              placeholder="Write your post content..."
              required
            />
            {fieldErrors.content && <div className="field-error">{fieldErrors.content[0]}</div>}
          </div>

          <div style={{ display: 'flex', gap: '0.75rem' }}>
            <button type="submit" className="btn" disabled={submitting}>
              {submitting ? 'Saving...' : isEdit ? 'Update Post' : 'Publish Post'}
            </button>
            <Link to={isEdit ? `/posts/${id}` : '/'} className="btn btn-secondary">
              Cancel
            </Link>
          </div>
        </form>
      )}
    </div>
  );
}
