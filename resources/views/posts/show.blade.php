@extends('layouts.app')

@section('content')
    <div class="page-header">
        <h1>{{ $post->title }}</h1>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <a href="/posts" class="btn btn-secondary">← Back to Posts</a>
            <a href="/posts/{{ $post->id }}/edit" class="btn">Edit Post</a>

            <form method="POST" action="/posts/{{ $post->id }}" class="inline-form">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this post?')">Delete</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="meta-bar">
            <div>
                <strong>Author:</strong> <span class="badge badge-author">{{ $post->author }}</span>
            </div>
            <div>
                <strong>Category:</strong> <span class="badge badge-category">{{ $post->category }}</span>
            </div>
            <div>
                <strong>Published:</strong> {{ $post->created_at?->format('Y-m-d H:i') ?? '-' }}
            </div>
            @if ($post->updated_at && $post->updated_at != $post->created_at)
                <div>
                    <strong>Updated:</strong> {{ $post->updated_at->format('Y-m-d H:i') }}
                </div>
            @endif
        </div>

        <div class="post-body">
{{ $post->content }}
        </div>
    </div>
@endsection
