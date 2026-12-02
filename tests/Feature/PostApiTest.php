<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use DatabaseMigrations;

    private function createUser(string $email = 'user@pmt.test', string $role = 'user', string $name = 'Test User'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    public function test_public_can_list_filter_and_view_posts(): void
    {
        $owner = $this->createUser();

        $laravelPost = Post::create([
            'user_id' => $owner->id,
            'title' => 'Laravel 13 API Guide',
            'content' => 'Building Sanctum APIs in Laravel 13.',
            'author' => $owner->name,
            'category' => 'Laravel',
        ]);

        Post::create([
            'user_id' => $owner->id,
            'title' => 'React Hooks Deep Dive',
            'content' => 'Managing state cleanly in React.',
            'author' => $owner->name,
            'category' => 'React',
        ]);

        $this->getJson('/api/posts')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('meta.categories', ['Laravel', 'React']);

        $this->getJson('/api/posts?search=Sanctum&category=Laravel')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $laravelPost->id);

        $this->getJson("/api/posts/{$laravelPost->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Laravel 13 API Guide')
            ->assertJsonPath('data.user.id', $owner->id);

        $this->getJson('/api/posts/9999')
            ->assertNotFound();
    }

    public function test_unauthenticated_requests_cannot_create_update_or_delete_posts(): void
    {
        $post = Post::create([
            'title' => 'Public Read Post',
            'content' => 'Only authenticated users may write.',
            'author' => 'Guest Author',
            'category' => 'General',
        ]);

        $this->postJson('/api/posts', [
            'title' => 'New',
            'content' => 'Body',
            'category' => 'General',
        ])->assertUnauthorized();

        $this->putJson("/api/posts/{$post->id}", ['title' => 'Hacked'])->assertUnauthorized();
        $this->patchJson("/api/posts/{$post->id}", ['title' => 'Hacked'])->assertUnauthorized();
        $this->deleteJson("/api/posts/{$post->id}")->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_post_and_validation_is_enforced(): void
    {
        $user = $this->createUser('sara@pmt.test', 'user', 'Sara Ali');
        $token = $user->createToken('auth-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/posts', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content', 'category']);

        $response = $this->withToken($token)
            ->postJson('/api/posts', [
                'title' => 'Authenticated Post',
                'content' => 'Created via Sanctum Bearer token.',
                'category' => 'API',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.author', 'Sara Ali')
            ->assertJsonPath('data.category', 'API');

        $this->assertDatabaseHas('posts', [
            'title' => 'Authenticated Post',
            'user_id' => $user->id,
            'author' => 'Sara Ali',
        ]);
    }

    public function test_owner_can_update_and_delete_own_post(): void
    {
        $owner = $this->createUser('owner@pmt.test', 'user', 'Owner User');
        $token = $owner->createToken('auth-token')->plainTextToken;

        $post = Post::create([
            'user_id' => $owner->id,
            'title' => 'Initial Title',
            'content' => 'Initial content.',
            'author' => $owner->name,
            'category' => 'Backend',
        ]);

        $this->withToken($token)
            ->putJson("/api/posts/{$post->id}", [
                'title' => 'Updated Title',
                'content' => 'Updated content.',
                'category' => 'Fullstack',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Title')
            ->assertJsonPath('data.category', 'Fullstack');

        $this->withToken($token)
            ->deleteJson("/api/posts/{$post->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_other_user_receives_403_when_modifying_or_deleting_another_users_post(): void
    {
        $owner = $this->createUser('owner@pmt.test', 'user', 'Owner');
        $otherUser = $this->createUser('other@pmt.test', 'user', 'Other');
        $otherToken = $otherUser->createToken('auth-token')->plainTextToken;

        $ownedPost = Post::create([
            'user_id' => $owner->id,
            'title' => 'Owner Post',
            'content' => 'Protected content.',
            'author' => $owner->name,
            'category' => 'Security',
        ]);

        $unownedPost = Post::create([
            'user_id' => null,
            'title' => 'Legacy Post',
            'content' => 'No user_id assigned.',
            'author' => 'Legacy',
            'category' => 'Archive',
        ]);

        $this->withToken($otherToken)
            ->putJson("/api/posts/{$ownedPost->id}", ['title' => 'Tampered'])
            ->assertForbidden();

        $this->withToken($otherToken)
            ->deleteJson("/api/posts/{$ownedPost->id}")
            ->assertForbidden();

        $this->withToken($otherToken)
            ->patchJson("/api/posts/{$unownedPost->id}", ['title' => 'Tampered'])
            ->assertForbidden();

        $this->withToken($otherToken)
            ->deleteJson("/api/posts/{$unownedPost->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('posts', ['id' => $ownedPost->id, 'title' => 'Owner Post']);
        $this->assertDatabaseHas('posts', ['id' => $unownedPost->id, 'title' => 'Legacy Post']);
    }

    public function test_admin_can_update_and_delete_any_post(): void
    {
        $owner = $this->createUser('owner@pmt.test', 'user', 'Owner');
        $admin = $this->createUser('admin@pmt.test', 'admin', 'Admin User');
        $adminToken = $admin->createToken('auth-token')->plainTextToken;

        $post = Post::create([
            'user_id' => $owner->id,
            'title' => 'User Post',
            'content' => 'Original content.',
            'author' => $owner->name,
            'category' => 'General',
        ]);

        $this->withToken($adminToken)
            ->patchJson("/api/posts/{$post->id}", ['title' => 'Moderated by Admin'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Moderated by Admin');

        $this->withToken($adminToken)
            ->deleteJson("/api/posts/{$post->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }
}
