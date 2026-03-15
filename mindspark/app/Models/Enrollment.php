<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'price_paid',
        'payment_method',
        'transaction_id',
        'status',
        'progress_percentage',
        'has_certificate',
        'date_started',
        'date_completed',
        'expiry_date',
    ];

    protected $casts = [
        'price_paid' => 'decimal:2',
        'date_started' => 'datetime',
        'date_completed' => 'datetime',
        'expiry_date' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }
}
