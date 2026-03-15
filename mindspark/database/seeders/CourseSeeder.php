<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;

class CourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create instructor user
        $instructor = User::firstOrCreate(
            ['email' => 'instructor@mindspark.com'],
            [
                'name' => 'Mindspark Instructor',
                'password' => bcrypt('password'),
                'is_instructor' => true,
            ]
        );

        // Flagship courses
        $courses = [
            [
                'title' => 'Photoshop & Creativity Masterclass',
                'slug' => 'photoshop-creativity-masterclass',
                'description' => 'Master professional photo editing and design in Photoshop',
                'long_description' => 'Learn advanced Photoshop techniques from industry professionals. Covers photo editing, digital art, UI/UX design, and professional workflows used by top agencies across UAE.',
                'price' => 199,
                'duration_hours' => 12,
                'category' => 'design',
                'level' => 'beginner',
                'students_count' => 0,
            ],
            [
                'title' => 'Canva Content Creation Masterclass',
                'slug' => 'canva-content-creation-masterclass',
                'description' => 'Create stunning social media content with Canva - no design experience needed',
                'long_description' => 'Master the fastest growing design tool in the Middle East. Create viral content for Instagram, TikTok, LinkedIn, and more. Perfect for entrepreneurs, content creators, and social media managers.',
                'price' => 199,
                'duration_hours' => 8,
                'category' => 'design',
                'level' => 'beginner',
                'students_count' => 0,
            ],
            [
                'title' => 'Graphic Design & AI Bundle',
                'slug' => 'graphic-design-ai-bundle',
                'description' => 'Combine traditional design with cutting-edge AI tools for 10x productivity',
                'long_description' => 'Learn to leverage ChatGPT, Midjourney, and Adobe Firefly alongside traditional design principles. Create client-ready designs in half the time with AI-powered workflows.',
                'price' => 299,
                'duration_hours' => 15,
                'category' => 'design,ai',
                'level' => 'intermediate',
                'students_count' => 0,
            ],
            [
                'title' => 'Career Launch Masterclass',
                'slug' => 'career-launch-masterclass',
                'description' => 'Land your dream job in digital design or tech within 60 days',
                'long_description' => 'Comprehensive career readiness program. Cover resume building, portfolio creation, interview prep, salary negotiation, and direct access to job opportunities in UAE tech companies.',
                'price' => 199,
                'duration_hours' => 10,
                'category' => 'career',
                'level' => 'beginner',
                'students_count' => 0,
            ],
        ];

        foreach ($courses as $courseData) {
            $courseData['instructor_id'] = $instructor->id;
            $courseData['status'] = 'published';
            $courseData['rating'] = 4.8;
            $courseData['reviews_count'] = 25;
            $courseData['image_url'] = 'https://images.unsplash.com/photo-1611162617305-c69b3fa7fbe0?w=500&h=300&fit=crop';
            $courseData['video_preview_url'] = 'https://www.youtube.com/embed/dQw4w9WgXcQ';
            $courseData['learning_outcomes'] = json_encode([
                'Complete real-world projects',
                'Master industry tools',
                'Build professional portfolio',
                'Get career-ready'
            ]);

            $course = Course::firstOrCreate(
                ['slug' => $courseData['slug']],
                $courseData
            );

            // Create sample lessons
            $sampleLessons = [
                [
                    'title' => 'Module 1: Getting Started',
                    'slug' => 'getting-started',
                    'description' => 'Introduction and setup',
                    'duration_minutes' => 45,
                    'order' => 1,
                ],
                [
                    'title' => 'Module 2: fundamentals',
                    'slug' => 'fundamentals',
                    'description' => 'Learn the core concepts',
                    'duration_minutes' => 60,
                    'order' => 2,
                ],
                [
                    'title' => 'Module 3: Hands-On Project',
                    'slug' => 'hands-on-project',
                    'description' => 'Build your first project',
                    'duration_minutes' => 90,
                    'order' => 3,
                ],
            ];

            foreach ($sampleLessons as $lessonData) {
                $lessonData['course_id'] = $course->id;
                $lessonData['status'] = 'published';
                $lessonData['video_url'] = 'https://www.youtube.com/embed/dQw4w9WgXcQ';
                $lessonData['downloadable_resources'] = json_encode([
                    'project_files.zip',
                    'templates.psd',
                    'cheatsheet.pdf'
                ]);

                Lesson::firstOrCreate(
                    ['course_id' => $course->id, 'slug' => $lessonData['slug']],
                    $lessonData
                );
            }

            $course->update(['lessons_count' => 3]);
        }
    }
}
