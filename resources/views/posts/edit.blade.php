@extends('layouts.app')

@section('content')
    <div class="page-header">
        <h1>Edit Post</h1>
        <a href="/posts/{{ $post->id }}" class="btn btn-secondary">← Back to Post</a>
    </div>

    <div class="card">
        <form method="POST" action="/posts/{{ $post->id }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="title">Title <span style="color: #dc2626;">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title', $post->title) }}" required>
                @error('title')
                    <div style="color: #dc2626; font-size: 0.85rem; margin-top: 0.3rem;">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="author">Author <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="author" name="author" value="{{ old('author', $post->author) }}" required>
                    @error('author')
                        <div style="color: #dc2626; font-size: 0.85rem; margin-top: 0.3rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="category">Category <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="category" name="category" list="category-list" value="{{ old('category', $post->category) }}" required>
                    <datalist id="category-list">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">
                        @endforeach
                    </datalist>
                    @error('category')
                        <div style="color: #dc2626; font-size: 0.85rem; margin-top: 0.3rem;">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="content">Content <span style="color: #dc2626;">*</span></label>
                <textarea id="content" name="content" rows="8" required>{{ old('content', $post->content) }}</textarea>
                @error('content')
                    <div style="color: #dc2626; font-size: 0.85rem; margin-top: 0.3rem;">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1.5rem;">
                <button type="submit" class="btn">Update Post</button>
                <a href="/posts/{{ $post->id }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
