@extends('layouts.app')

@section('content')
    <div class="page-header">
        <h1>Posts Management</h1>
        <a href="/posts/create" class="btn">+ Create Post</a>
    </div>

    <!-- Search and Filter Bar -->
    <div class="card">
        <form method="GET" action="/posts" class="filter-bar">
            <input type="text" name="search" placeholder="Search title, content, or author..." value="{{ request('search') }}" style="flex: 1; min-width: 220px;">

            <select name="category">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>
                        {{ $cat }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn">Filter</button>
            <a href="/posts" class="btn btn-secondary">Reset</a>
        </form>
    </div>

    <!-- Posts List Table -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th style="width: 35%;">Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Published At</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($posts as $post)
                    <tr>
                        <td>
                            <a href="/posts/{{ $post->id }}" style="font-weight: 600; color: #1e293b; text-decoration: none;">
                                {{ $post->title }}
                            </a>
                            <div style="font-size: 0.85rem; color: #64748b; margin-top: 0.25rem;">
                                {{ Str::limit(strip_tags($post->content), 80) }}
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-author">{{ $post->author }}</span>
                        </td>
                        <td>
                            <span class="badge badge-category">{{ $post->category }}</span>
                        </td>
                        <td>{{ $post->created_at?->format('Y-m-d H:i') ?? '-' }}</td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a href="/posts/{{ $post->id }}" class="btn btn-secondary btn-sm">View</a>
                            <a href="/posts/{{ $post->id }}/edit" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="/posts/{{ $post->id }}" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this post?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 2rem; color: #64748b;">
                            No posts found. <a href="/posts/create" style="color: #2563eb; text-decoration: underline;">Create your first post</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($posts->hasPages())
            <div style="margin-top: 1.5rem; display: flex; gap: 0.5rem; align-items: center;">
                @if ($posts->previousPageUrl())
                    <a href="{{ $posts->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
                @endif
                <span style="font-size: 0.9rem; color: #64748b; padding: 0 0.5rem;">
                    Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}
                </span>
                @if ($posts->nextPageUrl())
                    <a href="{{ $posts->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                @endif
            </div>
        @endif
    </div>
@endsection
