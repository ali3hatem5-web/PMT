<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

#[Group('Posts', weight: 6)]
class PostApiController extends Controller
{
    /** List posts with optional search, category filter, and pagination. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => 'sometimes|nullable|string|max:120',
            'category' => 'sometimes|nullable|string|max:100',
            'page' => 'sometimes|required|integer|min:1',
            'per_page' => 'sometimes|required|integer|min:1|max:100',
        ]);

        $query = Post::with('user:id,name,email,role');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        $posts = $query->latest('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        $categories = Post::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values();

        return response()->json([
            'data' => $posts,
            'meta' => [
                'categories' => $categories,
            ],
        ]);
    }

    /** View a single post by ID. */
    public function show(Post $post): JsonResponse
    {
        return response()->json([
            'data' => $post->load('user:id,name,email,role'),
        ]);
    }

    /** Create a new post owned by the authenticated user. */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Post::class);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'author' => 'sometimes|nullable|string|max:120',
            'category' => 'required|string|max:100',
        ]);

        $user = $request->user();
        $author = isset($data['author']) && trim($data['author']) !== ''
            ? trim($data['author'])
            : $user->name;

        $post = Post::create([
            'user_id' => $user->id,
            'title' => $data['title'],
            'content' => $data['content'],
            'author' => $author,
            'category' => $data['category'],
        ]);

        return response()->json([
            'data' => $post->refresh()->load('user:id,name,email,role'),
        ], 201);
    }

    /** Update an existing post (owner or admin only). */
    public function update(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('update', $post);

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'author' => 'sometimes|required|string|max:120',
            'category' => 'sometimes|required|string|max:100',
        ]);

        $post->update($data);

        return response()->json([
            'data' => $post->load('user:id,name,email,role'),
        ]);
    }

    /** Delete a post (owner or admin only). */
    public function destroy(Post $post): Response
    {
        Gate::authorize('delete', $post);

        $post->delete();

        return response()->noContent();
    }
}
