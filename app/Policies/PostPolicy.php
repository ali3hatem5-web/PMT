<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /** Allow anyone (including guests) to list posts. */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /** Allow anyone (including guests) to view a single post. */
    public function view(?User $user, Post $post): bool
    {
        return true;
    }

    /** Allow any authenticated user to create posts. */
    public function create(User $user): bool
    {
        return true;
    }

    /** Allow only the post owner or an admin to update a post. */
    public function update(User $user, Post $post): bool
    {
        return $user->isAdmin() || ($post->user_id !== null && $post->user_id === $user->id);
    }

    /** Allow only the post owner or an admin to delete a post. */
    public function delete(User $user, Post $post): bool
    {
        return $user->isAdmin() || ($post->user_id !== null && $post->user_id === $user->id);
    }
}
