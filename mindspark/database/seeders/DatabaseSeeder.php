<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create test user
        $student = \App\Models\User::factory()->create([
            'name' => 'Test Student',
            'email' => 'student@mindspark.com',
            'password' => bcrypt('password'),
        ]);

        // Create admin user
        $admin = \App\Models\User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@mindspark.com',
            'password' => bcrypt('password'),
            'is_admin' => true,
            'is_instructor' => true,
        ]);

        // Create categories
        $categories = [];
        foreach (['Design', 'AI Tools', 'Business'] as $name) {
            $categories[] = \App\Models\Category::create([
                'name' => $name,
                'slug' => strtolower($name)
            ]);
        }

        // Create courses with modules and lessons
        for ($i = 1; $i <= 3; $i++) {
            $course = \App\Models\Course::create([
                'title' => "Course $i: Learn " . ['Graphic Design', 'AI Tools', 'Business Skills'][$i-1],
                'slug' => 'course-' . $i,
                'description' => "Learn the fundamentals of " . ['graphic design', 'AI tools', 'business skills'][$i-1],
                'long_description' => "Complete course covering " . ['graphic design', 'AI tools', 'business skills'][$i-1] . " with hands-on projects.",
                'category' => ['Design', 'AI Tools', 'Business'][$i-1],
                'price' => 29.99 + ($i * 10),
                'level' => ['Beginner', 'Intermediate', 'Advanced'][$i-1],
                'status' => 'published',
                'instructor_id' => $admin->id,
                'image_url' => '/assets/img/course-' . $i . '.jpg',
            ]);

            // Create module for course
            $module = \App\Models\Module::create([
                'course_id' => $course->id,
                'title' => 'Module 1: ' . ['Basics', 'Introduction', 'Fundamentals'][$i-1],
                'description' => 'First module content',
                'order' => 1
            ]);

            // Create lessons
            for ($j = 1; $j <= 3; $j++) {
                \App\Models\Lesson::create([
                    'course_id' => $course->id,
                    'title' => 'Lesson ' . $j,
                    'slug' => 'lesson-' . $j,
                    'description' => 'Lesson content',
                    'video_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                    'duration_minutes' => 30 + ($j * 10),
                    'order' => $j
                ]);
            }
        }

        // Create blog posts
        for ($i = 1; $i <= 5; $i++) {
            \App\Models\Post::create([
                'title' => "Blog Post $i",
                'slug' => 'blog-post-' . $i,
                'content' => '<p>This is blog post ' . $i . ' content with HTML support.</p>',
                'excerpt' => 'Summary of blog post ' . $i,
                'category_id' => $categories[$i % count($categories)]->id,
                'author_id' => $admin->id,
                'status' => 'published',
                'featured' => $i <= 2,
                'published_at' => \Carbon\Carbon::now()->subDays(10 - $i)
            ]);
        }

        // Create pages
        \App\Models\Page::create([
            'title' => 'About Us',
            'slug' => 'about-us',
            'content' => '<h2>About MindSpark Academy</h2><p>We provide expert-led courses in design, AI, and business skills.</p>',
            'status' => 'published'
        ]);

        // Create events
        \App\Models\Event::create([
            'title' => 'Live Q&A Session',
            'description' => 'Join us for a live Q&A session with our instructors.',
            'start_time' => \Carbon\Carbon::now()->addDays(7),
            'end_time' => \Carbon\Carbon::now()->addDays(7)->addHours(1),
            'location' => 'Online',
            'is_virtual' => true,
            'status' => 'upcoming'
        ]);

        // Create hero sections
        \App\Models\HeroSection::create([
            'title' => 'Welcome to MindSpark Academy',
            'subtitle' => 'Learn Design, AI, and Business Skills',
            'cta_text' => 'Start Learning Today',
            'cta_link' => '/courses',
            'active' => true
        ]);

        // Create settings
        \App\Models\Setting::create(['key' => 'site_name', 'value' => 'MindSpark Academy']);
        \App\Models\Setting::create(['key' => 'site_email', 'value' => 'info@mindspark.com']);
    }
}
