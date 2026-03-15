<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Course::with(['instructor', 'modules.lessons', 'reviews'])
            ->where('status', 'published');

        // Filters
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }
        if ($request->has('level')) {
            $query->where('level', $request->level);
        }
        if ($request->has('search')) {
            $search = $request->search;
            $query->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        }

        // Sorting
        $sort = $request->get('sort', 'created_at');
        $direction = $request->get('direction', 'desc');
        $query->orderBy($sort, $direction);

        return response()->json($query->paginate(12));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|unique:courses',
            'description' => 'required|string',
            'long_description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'image_url' => 'nullable|url',
            'video_preview_url' => 'nullable|url',
            'duration_hours' => 'required|integer|min:1',
            'category' => 'required|string',
            'level' => 'required|in:beginner,intermediate,advanced',
            'learning_outcomes' => 'nullable|string',
            'requirements' => 'nullable|string',
        ]);

        $validated['instructor_id'] = auth()->id();
        $course = Course::create($validated);

        return response()->json($course, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $slug)
    {
        $course = Course::with([
            'instructor',
            'modules.lessons' => function ($query) {
                $query->where('status', 'published')->orderBy('order');
            },
            'reviews.user',
            'enrollments' => function ($query) {
                $query->where('user_id', auth()->id() ?? null);
            }
        ])->where('slug', $slug)->firstOrFail();

        return response()->json($course);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $course = Course::findOrFail($id);

        $this->authorize('update', $course);

        $validated = $request->validate([
            'title' => 'string|max:255',
            'description' => 'string',
            'long_description' => 'string',
            'price' => 'numeric|min:0',
            'image_url' => 'nullable|url',
            'video_preview_url' => 'nullable|url',
            'duration_hours' => 'integer|min:1',
            'category' => 'string',
            'level' => 'in:beginner,intermediate,advanced',
            'status' => 'in:draft,published,archived',
            'learning_outcomes' => 'nullable|string',
            'requirements' => 'nullable|string',
        ]);

        $course->update($validated);

        return response()->json($course);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $course = Course::findOrFail($id);

        $this->authorize('delete', $course);

        $course->delete();

        return response()->json(null, 204);
    }
}
