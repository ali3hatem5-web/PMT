<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class PostManagementTest extends TestCase
{
    use DatabaseMigrations;

    public function test_can_view_posts_index_page(): void
    {
        Post::create([
            'title' => 'First Post',
            'content' => 'First content',
            'author' => 'Author One',
            'category' => 'Technology',
        ]);

        $response = $this->get('/posts');

        $response->assertOk();
        $response->assertSee('Posts Management');
        $response->assertSee('First Post');
        $response->assertSee('Author One');
        $response->assertSee('Technology');
    }

    public function test_can_search_and_filter_posts(): void
    {
        Post::create([
            'title' => 'Laravel Deep Dive',
            'content' => 'Exploring Laravel internals',
            'author' => 'Developer',
            'category' => 'Laravel',
        ]);

        Post::create([
            'title' => 'Python Basics',
            'content' => 'Learning Python',
            'author' => 'Coder',
            'category' => 'Python',
        ]);

        // Search
        $response = $this->get('/posts?search=Deep+Dive');
        $response->assertOk();
        $response->assertSee('Laravel Deep Dive');
        $response->assertDontSee('Python Basics');

        // Filter by category
        $responseCategory = $this->get('/posts?category=Python');
        $responseCategory->assertOk();
        $responseCategory->assertSee('Python Basics');
        $responseCategory->assertDontSee('Laravel Deep Dive');
    }

    public function test_can_view_create_post_page(): void
    {
        $response = $this->get('/posts/create');

        $response->assertOk();
        $response->assertSee('Create New Post');
        $response->assertSee('Save Post');
    }

    public function test_create_post_validation_rules(): void
    {
        $response = $this->post('/posts', []);

        $response->assertSessionHasErrors(['title', 'content', 'author', 'category']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_can_create_post_successfully(): void
    {
        $payload = [
            'title' => 'My New Article',
            'content' => 'This is the body of the article with useful details.',
            'author' => 'John Doe',
            'category' => 'Education',
        ];

        $response = $this->post('/posts', $payload);

        $response->assertRedirect('/posts');
        $response->assertSessionHas('success', 'Post created successfully.');

        $this->assertDatabaseHas('posts', [
            'title' => 'My New Article',
            'author' => 'John Doe',
            'category' => 'Education',
        ]);
    }

    public function test_can_view_single_post(): void
    {
        $post = Post::create([
            'title' => 'Detailed Article',
            'content' => 'Full article body text goes here.',
            'author' => 'Alice',
            'category' => 'News',
        ]);

        $response = $this->get("/posts/{$post->id}");

        $response->assertOk();
        $response->assertSee('Detailed Article');
        $response->assertSee('Full article body text goes here.');
        $response->assertSee('Alice');
        $response->assertSee('News');
    }

    public function test_can_view_edit_post_page(): void
    {
        $post = Post::create([
            'title' => 'Post to Edit',
            'content' => 'Old content',
            'author' => 'Bob',
            'category' => 'Design',
        ]);

        $response = $this->get("/posts/{$post->id}/edit");

        $response->assertOk();
        $response->assertSee('Edit Post');
        $response->assertSee('Post to Edit');
        $response->assertSee('Bob');
        $response->assertSee('Design');
    }

    public function test_can_update_post_successfully(): void
    {
        $post = Post::create([
            'title' => 'Original Title',
            'content' => 'Original content',
            'author' => 'Original Author',
            'category' => 'General',
        ]);

        $updatedPayload = [
            'title' => 'Updated Title',
            'content' => 'Updated content text.',
            'author' => 'Updated Author',
            'category' => 'Programming',
        ];

        $response = $this->put("/posts/{$post->id}", $updatedPayload);

        $response->assertRedirect("/posts/{$post->id}");
        $response->assertSessionHas('success', 'Post updated successfully.');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
            'author' => 'Updated Author',
            'category' => 'Programming',
        ]);
    }

    public function test_update_post_validation_fails_on_empty_fields(): void
    {
        $post = Post::create([
            'title' => 'Valid Title',
            'content' => 'Valid content',
            'author' => 'Valid Author',
            'category' => 'General',
        ]);

        $response = $this->put("/posts/{$post->id}", [
            'title' => '',
            'content' => '',
            'author' => '',
            'category' => '',
        ]);

        $response->assertSessionHasErrors(['title', 'content', 'author', 'category']);
    }

    public function test_can_delete_post(): void
    {
        $post = Post::create([
            'title' => 'Post to Delete',
            'content' => 'This will be deleted',
            'author' => 'Ghost',
            'category' => 'Temp',
        ]);

        $this->assertDatabaseHas('posts', ['id' => $post->id]);

        $response = $this->delete("/posts/{$post->id}");

        $response->assertRedirect('/posts');
        $response->assertSessionHas('success', 'Post deleted successfully.');

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }
}
