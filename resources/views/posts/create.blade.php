@extends('layouts.app')

@section('content')
    <div class="page-header">
        <h1>Create New Post</h1>
        <a href="/posts" class="btn btn-secondary">← Back to Posts</a>
    </div>

    <div class="card">
        <form method="POST" action="/posts">
            @csrf

            <div class="form-group">
                <label for="title">Title <span style="color: #dc2626;">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" placeholder="Enter post title" required>
                @error('title')
                    <div style="color: #dc2626; font-size: 0.85rem; margin-top: 0.3rem;">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="author">Author <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="author" name="author" value="{{ old('author') }}" placeholder="Author name" required>
                    @error('author')
                        <div style="color: #dc2626; font-size: 0.85rem; margin-top: 0.3rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="category">Category <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="category" name="category" list="category-list" value="{{ old('category') }}" placeholder="Category (e.g. Technology, Education)" required>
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
                <textarea id="content" name="content" rows="8" placeholder="Write post content here..." required>{{ old('content') }}</textarea>
                @error('content')
                    <div style="color: #dc2626; font-size: 0.85rem; margin-top: 0.3rem;">{{ $message }}</div>
                @enderror
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1.5rem;">
                <button type="submit" class="btn">Save Post</button>
                <a href="/posts" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
