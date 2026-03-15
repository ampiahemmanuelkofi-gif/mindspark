<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'title',
        'slug',
        'description',
        'video_url',
        'duration_minutes',
        'order',
        'downloadable_resources',
        'transcript',
        'has_quiz',
        'quiz_data',
        'status',
    ];

    protected $casts = [
        'downloadable_resources' => 'json',
        'quiz_data' => 'json',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function progress()
    {
        return $this->hasMany(LessonProgress::class);
    }
}
