<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        if (Post::exists()) {
            return;
        }

        $admin = User::where('email', 'admin@pmt.test')->first();
        $sara = User::where('email', 'sara@pmt.test')->first();
        $omar = User::where('email', 'omar@pmt.test')->first();

        $samplePosts = [
            [
                'user_id' => $admin?->id,
                'title' => 'Getting Started with Laravel 13',
                'content' => "Laravel 13 introduces modern PHP features, simplified routing, and powerful Eloquent enhancements.\n\nIn this article, we explore the core building blocks: Controllers, Models, Blade Views, and Migrations to get a complete web application up and running effortlessly.",
                'author' => 'Admin User',
                'category' => 'Laravel',
            ],
            [
                'user_id' => $sara?->id,
                'title' => 'Mastering Database Relationships in Eloquent',
                'content' => "Understanding relationships such as One to Many, Many to Many, and Polymorphic relationships is crucial for building maintainable web applications.\n\nUsing proper foreign keys and eager loading helps minimize database query overhead.",
                'author' => 'Sara Ali',
                'category' => 'Database',
            ],
            [
                'user_id' => $omar?->id,
                'title' => 'Building Modern Clean Web Interfaces',
                'content' => "User experience and responsive design are paramount. Clean CSS typography, consistent spacing, and intuitive feedback make applications delightful to use.",
                'author' => 'Omar Hassan',
                'category' => 'Frontend',
            ],
            [
                'user_id' => $sara?->id,
                'title' => 'RESTful API Design Best Practices',
                'content' => "When designing JSON APIs, following consistent naming conventions, standard HTTP status codes, and predictable request validation is key to developer happiness.",
                'author' => 'Sara Ali',
                'category' => 'API',
            ],
        ];

        foreach ($samplePosts as $data) {
            Post::create($data);
        }
    }
}
