<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseReview;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseReviewController extends Controller
{
    /**
     * Get reviews for a course
     */
    public function index(Request $request)
    {
        $courseId = $request->get('course_id');

        $reviews = CourseReview::where('course_id', $courseId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($reviews);
    }

    /**
     * Submit a review
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        // Check if user has completed the course
        $enrollment = \App\Models\Enrollment::where('user_id', auth()->id())
            ->where('course_id', $validated['course_id'])
            ->first();

        if (!$enrollment) {
            return response()->json(['message' => 'Not enrolled in this course'], 422);
        }

        // Check if already reviewed
        $existing = CourseReview::where('user_id', auth()->id())
            ->where('course_id', $validated['course_id'])
            ->first();

        if ($existing) {
            $existing->update($validated);
            return response()->json($existing);
        }

        $validated['user_id'] = auth()->id();
        $validated['verified_purchase'] = true;

        $review = CourseReview::create($validated);

        // Update course rating
        $course = Course::find($validated['course_id']);
        $avgRating = CourseReview::where('course_id', $validated['course_id'])->avg('rating');
        $reviewCount = CourseReview::where('course_id', $validated['course_id'])->count();

        $course->update([
            'rating' => round($avgRating, 2),
            'reviews_count' => $reviewCount,
        ]);

        return response()->json($review, 201);
    }

    /**
     * Update a review
     */
    public function update(Request $request, string $id)
    {
        $review = CourseReview::findOrFail($id);

        $this->authorize('update', $review);

        $validated = $request->validate([
            'rating' => 'integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        $review->update($validated);

        return response()->json($review);
    }

    /**
     * Delete a review
     */
    public function destroy(string $id)
    {
        $review = CourseReview::findOrFail($id);

        $this->authorize('delete', $review);

        $review->delete();

        return response()->json(null, 204);
    }
}
