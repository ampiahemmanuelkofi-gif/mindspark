<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LessonProgress;
use App\Models\Lesson;
use Illuminate\Http\Request;

class LessonProgressController extends Controller
{
    /**
     * Get progress for a lesson
     */
    public function show(string $lessonId)
    {
        $progress = LessonProgress::where('user_id', auth()->id())
            ->where('lesson_id', $lessonId)
            ->first();

        if (!$progress) {
            $progress = LessonProgress::create([
                'user_id' => auth()->id(),
                'lesson_id' => $lessonId,
                'completed' => false,
                'watch_percentage' => 0,
                'watch_time_seconds' => 0,
            ]);
        }

        return response()->json($progress);
    }

    /**
     * Update progress
     */
    public function update(Request $request, string $lessonId)
    {
        $validated = $request->validate([
            'watch_time_seconds' => 'required|integer|min:0',
            'watch_percentage' => 'required|integer|min:0|max:100',
            'completed' => 'boolean',
            'quiz_answers' => 'nullable|json',
            'quiz_passed' => 'boolean',
        ]);

        $progress = LessonProgress::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'lesson_id' => $lessonId,
            ],
            $validated
        );

        if ($progress->exists) {
            $progress->update($validated);
        }

        // Mark as completed if watch percentage is 80% or more
        if ($validated['watch_percentage'] >= 80 && !$progress->completed) {
            $progress->update([
                'completed' => true,
                'completed_at' => now(),
            ]);
        }

        return response()->json($progress);
    }
}
