<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Enrollment;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    /**
     * Get user's certificates
     */
    public function index()
    {
        $certificates = Certificate::where('user_id', auth()->id())
            ->with('course', 'enrollment')
            ->orderBy('issued_at', 'desc')
            ->get();

        return response()->json($certificates);
    }

    /**
     * Generate certificate for completed course
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'enrollment_id' => 'required|exists:enrollments,id',
        ]);

        $enrollment = Enrollment::findOrFail($validated['enrollment_id']);

        // Check if user owns this enrollment
        if ($enrollment->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Check if already has certificate
        $existingCert = Certificate::where('enrollment_id', $enrollment->id)->first();
        if ($existingCert) {
            return response()->json($existingCert);
        }

        // Verify course completion (all lessons 80%+ watched)
        $course = $enrollment->course;
        $completedLessons = \App\Models\LessonProgress::where('user_id', auth()->id())
            ->whereIn('lesson_id', $course->lessons->pluck('id'))
            ->where('completed', true)
            ->count();

        if ($completedLessons < $course->lessons->count()) {
            return response()->json(['message' => 'Course not completed'], 422);
        }

        // Generate certificate
        $certificateNumber = 'CERT-' . auth()->id() . '-' . $enrollment->course_id . '-' . now()->format('YmdHis');

        $certificate = Certificate::create([
            'user_id' => auth()->id(),
            'enrollment_id' => $enrollment->id,
            'course_id' => $enrollment->course_id,
            'certificate_number' => $certificateNumber,
            'issued_at' => now(),
            'is_verified' => true,
        ]);

        // Update enrollment
        $enrollment->update(['has_certificate' => true]);

        return response()->json($certificate, 201);
    }

    /**
     * Get a specific certificate
     */
    public function show(string $id)
    {
        $certificate = Certificate::findOrFail($id);

        // Allow viewing if user owns it or is admin
        if ($certificate->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($certificate);
    }

    /**
     * Verify certificate authenticity
     */
    public function verify(string $certificateNumber)
    {
        $certificate = Certificate::where('certificate_number', $certificateNumber)
            ->with('user', 'course')
            ->first();

        if (!$certificate) {
            return response()->json(['verified' => false], 404);
        }

        return response()->json([
            'verified' => $certificate->is_verified,
            'certificate' => $certificate,
        ]);
    }
}
