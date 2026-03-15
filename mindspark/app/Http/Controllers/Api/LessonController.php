<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Course;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    /**
     * Get all lessons for a course
     */
    public function index(Request $request)
    {
        $courseSlug = $request->get('course');
        $course = Course::where('slug', $courseSlug)->firstOrFail();

        $query = Lesson::where('course_id', $course->id)
            ->where('status', 'published');

        if ($moduleId = $request->get('module_id')) {
            $query->where('module_id', $moduleId);
        }

        $lessons = $query->orderBy('order')->get();

        return response()->json($lessons);
    }

    /**
     * Store a newly created lesson
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'module_id' => 'nullable|exists:modules,id',
            'title' => 'required|string|max:255',
            'slug' => 'required|string',
            'description' => 'nullable|string',
            'video_url' => 'required|url',
            'duration_minutes' => 'required|integer|min:1',
            'order' => 'required|integer|min:1',
            'downloadable_resources' => 'nullable|json',
            'transcript' => 'nullable|string',
            'has_quiz' => 'boolean',
            'quiz_data' => 'nullable|json',
        ]);

        $lesson = Lesson::create($validated);

        return response()->json($lesson, 201);
    }

    /**
     * Get a specific lesson
     */
    public function show(string $id)
    {
        $lesson = Lesson::with('progress')->findOrFail($id);

        return response()->json($lesson);
    }

    /**
     * Update a lesson
     */
    public function update(Request $request, string $id)
    {
        $lesson = Lesson::findOrFail($id);

        $this->authorize('update', $lesson);

        $validated = $request->validate([
            'title' => 'string|max:255',
            'description' => 'nullable|string',
            'video_url' => 'url',
            'duration_minutes' => 'integer|min:1',
            'order' => 'integer|min:1',
            'downloadable_resources' => 'nullable|json',
            'transcript' => 'nullable|string',
            'has_quiz' => 'boolean',
            'quiz_data' => 'nullable|json',
            'status' => 'in:draft,published',
        ]);

        $lesson->update($validated);

        return response()->json($lesson);
    }

    /**
     * Delete a lesson
     */
    public function destroy(string $id)
    {
        $lesson = Lesson::findOrFail($id);

        $this->authorize('delete', $lesson);

        $lesson->delete();

        return response()->json(null, 204);
    }
}
