<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Course;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    /**
     * Get user's enrollments
     */
    public function index(Request $request)
    {
        $enrollments = Enrollment::where('user_id', auth()->id())
            ->with('course.lessons', 'course.instructor')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($enrollments);
    }

    /**
     * Enroll user in a course
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'price_paid' => 'required|numeric|min:0',
            'payment_method' => 'required|in:stripe,paystack,manual',
            'transaction_id' => 'nullable|string',
        ]);

        // Check if already enrolled
        $existing = Enrollment::where('user_id', auth()->id())
            ->where('course_id', $validated['course_id'])
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Already enrolled in this course'], 409);
        }

        $validated['user_id'] = auth()->id();
        $validated['status'] = 'active';
        $validated['date_started'] = now();

        $enrollment = Enrollment::create($validated);

        // Update course student count
        $course = Course::find($validated['course_id']);
        $course->increment('students_count');

        return response()->json($enrollment, 201);
    }

    /**
     * Get a specific enrollment
     */
    public function show(string $id)
    {
        $enrollment = Enrollment::with('course', 'course.lessons')->findOrFail($id);

        $this->authorize('view', $enrollment);

        return response()->json($enrollment);
    }

    /**
     * Update enrollment (admin)
     */
    public function update(Request $request, string $id)
    {
        $enrollment = Enrollment::findOrFail($id);

        $this->authorize('update', $enrollment);

        $validated = $request->validate([
            'status' => 'in:active,completed,cancelled',
            'progress_percentage' => 'integer|min:0|max:100',
        ]);

        $enrollment->update($validated);

        return response()->json($enrollment);
    }

    /**
     * Delete/cancel enrollment
     */
    public function destroy(string $id)
    {
        $enrollment = Enrollment::findOrFail($id);

        $this->authorize('delete', $enrollment);

        $enrollment->update(['status' => 'cancelled']);

        return response()->json(null, 204);
    }
}
