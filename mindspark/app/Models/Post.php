<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'featured_image',
        'category_id',
        'author_id',
        'status',
        'featured',
        'views',
        'published_at',
        'scheduled_at',
        'sections',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'sections' => 'json',
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'featured' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}