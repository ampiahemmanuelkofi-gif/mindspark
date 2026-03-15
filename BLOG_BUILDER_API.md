# Blog Builder API Integration Guide

Complete guide for Laravel backend implementation to support the visual blog builder.

## API Requirements

The blog builder expects a Laravel REST API with specific endpoints and response formats.

## Endpoints

### Posts Management

#### 1. Create Post
```
POST /api/posts
Content-Type: application/json

{
  "title": "My Blog Post",
  "slug": "my-blog-post",
  "sections": "[{...json sections...}]",
  "category": "Blog",
  "status": "draft",
  "featured_image": "https://...",
  "meta_title": "My Blog - Title",
  "meta_description": "Short description",
  "author": "John Doe"
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "title": "My Blog Post",
    "slug": "my-blog-post",
    "sections": [...],
    "category": "Blog",
    "status": "draft",
    "created_at": "2024-03-12T10:30:00Z",
    "updated_at": "2024-03-12T10:30:00Z"
  },
  "message": "Post created successfully"
}
```

#### 2. Save Draft
```
POST /api/posts/draft
Content-Type: application/json

{
  "id": 1,
  "title": "Updated Title",
  "slug": "updated-title",
  "sections": "[...]",
  "category": "Blog",
  "status": "draft"
}
```

#### 3. Get Post
```
GET /api/posts/{id}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "title": "My Blog Post",
    "slug": "my-blog-post",
    "sections": [...],
    "category": "Blog",
    "status": "draft",
    "featured_image": "https://...",
    "created_at": "2024-03-12T10:30:00Z",
    "updated_at": "2024-03-12T10:30:00Z"
  }
}
```

#### 4. Update Post
```
PUT /api/posts/{id}
Content-Type: application/json

{
  "title": "Updated Title",
  "sections": "[...]"
}
```

#### 5. Delete Post
```
DELETE /api/posts/{id}
```

#### 6. List Posts
```
GET /api/posts?page=1
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "title": "Post 1",
      "slug": "post-1",
      "category": "Blog",
      "status": "published",
      "created_at": "2024-03-12T10:30:00Z"
    }
  ]
}
```

#### 7. Publish Post
```
POST /api/posts/{id}/publish
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "status": "published",
    "published_at": "2024-03-12T10:35:00Z"
  }
}
```

#### 8. Schedule Post
```
POST /api/posts/{id}/schedule
Content-Type: application/json

{
  "scheduled_at": "2024-03-15T14:00:00Z"
}
```

### Media Management

#### 1. Upload File
```
POST /api/media/upload
Content-Type: multipart/form-data

file: <binary file>
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "url": "https://your-domain.com/storage/blog-images/image.jpg",
    "filename": "image.jpg",
    "size": 204800,
    "mime_type": "image/jpeg",
    "created_at": "2024-03-12T10:30:00Z"
  }
}
```

#### 2. List Media
```
GET /api/media?page=1&search=keyword
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "url": "https://...",
      "filename": "image.jpg",
      "size": 204800,
      "mime_type": "image/jpeg",
      "created_at": "2024-03-12T10:30:00Z"
    }
  ]
}
```

#### 3. Delete Media
```
DELETE /api/media/{id}
```

### Categories

#### Get Categories
```
GET /api/categories
```

**Response:**
```json
{
  "success": true,
  "data": ["Blog", "News", "Events"]
}
```

## Laravel Implementation Examples

### PostController

```php
<?php

namespace App\Http\Controllers\Api;

use App\Models\Post;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use Illuminate\Http\JsonResponse;

class PostController extends Controller
{
    /**
     * Store a newly created post as draft
     */
    public function store(StorePostRequest $request): JsonResponse
    {
        $post = Post::create($request->validated());

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post created successfully',
        ], 201);
    }

    /**
     * Save post as draft
     */
    public function saveDraft(StorePostRequest $request): JsonResponse
    {
        // Merge the request data with status 'draft'
        $data = array_merge(
            $request->validated(),
            ['status' => 'draft']
        );

        $post = Post::updateOrCreate(
            ['id' => $request->input('id')],
            $data
        );

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Draft saved successfully',
        ]);
    }

    /**
     * Get single post
     */
    public function show(Post $post): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $post,
        ]);
    }

    /**
     * Update a post
     */
    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        $post->update($request->validated());

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post updated successfully',
        ]);
    }

    /**
     * Delete a post
     */
    public function destroy(Post $post): JsonResponse
    {
        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post deleted successfully',
        ]);
    }

    /**
     * List posts with pagination
     */
    public function index(): JsonResponse
    {
        $posts = Post::paginate(15);

        return response()->json([
            'success' => true,
            'data' => $posts->items(),
            'pagination' => [
                'total' => $posts->total(),
                'per_page' => $posts->perPage(),
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
            ]
        ]);
    }

    /**
     * Publish a post
     */
    public function publish(Post $post): JsonResponse
    {
        $post->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post published successfully',
        ]);
    }

    /**
     * Schedule a post
     */
    public function schedule(Post $post, SchedulePostRequest $request): JsonResponse
    {
        $post->update([
            'status' => 'scheduled',
            'scheduled_at' => $request->scheduled_at,
        ]);

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post scheduled successfully',
        ]);
    }
}
```

### MediaController

```php
<?php

namespace App\Http\Controllers\Api;

use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * Upload file
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|image|max:5120',
        ]);

        $file = $request->file('file');
        $path = $file->store('blog-images', 'public');

        $media = Media::create([
            'url' => Storage::url($path),
            'filename' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $media,
        ], 201);
    }

    /**
     * List media items with optional search
     */
    public function index(Request $request): JsonResponse
    {
        $query = Media::query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where('filename', 'like', "%{$search}%");
        }

        $media = $query->paginate(24);

        return response()->json([
            'success' => true,
            'data' => $media->items(),
        ]);
    }

    /**
     * Get media item
     */
    public function show(Media $media): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $media,
        ]);
    }

    /**
     * Delete media item
     */
    public function destroy(Media $media): JsonResponse
    {
        if ($media->path) {
            Storage::disk('public')->delete($media->path);
        }

        $media->delete();

        return response()->json([
            'success' => true,
            'message' => 'Media deleted successfully',
        ]);
    }
}
```

### Post Model

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'sections',
        'category',
        'status',
        'featured_image',
        'meta_title',
        'meta_description',
        'author',
        'published_at',
        'scheduled_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
    ];

    // Automatically parse sections JSON
    protected function getSectionsAttribute($value)
    {
        return is_string($value) ? json_decode($value, true) : $value;
    }

    protected function setSectionsAttribute($value)
    {
        $this->attributes['sections'] = is_array($value) 
            ? json_encode($value) 
            : $value;
    }

    public function media()
    {
        return $this->hasMany(Media::class);
    }
}
```

### Routes (routes/api.php)

```php
<?php

use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\MediaController;
use Illuminate\Support\Facades\Route;

Route::middleware('api')->group(function () {
    // Posts
    Route::apiResource('posts', PostController::class);
    Route::post('/posts/draft', [PostController::class, 'saveDraft']);
    Route::post('/posts/{post}/publish', [PostController::class, 'publish']);
    Route::post('/posts/{post}/schedule', [PostController::class, 'schedule']);

    // Media
    Route::post('/media/upload', [MediaController::class, 'upload']);
    Route::get('/media', [MediaController::class, 'index']);
    Route::get('/media/{media}', [MediaController::class, 'show']);
    Route::delete('/media/{media}', [MediaController::class, 'destroy']);

    // Categories (static for now)
    Route::get('/categories', function () {
        return response()->json([
            'success' => true,
            'data' => ['Blog', 'News', 'Events']
        ]);
    });
});
```

### Database Migration

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('sections')->nullable();
            $table->enum('category', ['Blog', 'News', 'Events'])->default('Blog');
            $table->enum('status', ['draft', 'published', 'scheduled'])->default('draft');
            $table->string('featured_image')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('author')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
```

## CORS Configuration

In `config/cors.php`:

```php
'allowed_origins' => ['http://localhost:3000', 'https://your-domain.com'],
'allowed_origins_patterns' => [],
'allowed_methods' => ['*'],
'allowed_headers' => ['*'],
'exposed_headers' => [],
'max_age' => 0,
'supports_credentials' => true,
```

## Request Validation

### StorePostRequest

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->can('create posts');
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:200',
            'slug' => 'required|string|max:200|unique:posts,slug,' . ($this->post?->id ?? 'NULL'),
            'sections' => 'required|json',
            'category' => 'required|in:Blog,News,Events',
            'status' => 'required|in:draft,published,scheduled',
            'featured_image' => 'nullable|url',
            'meta_title' => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
            'author' => 'nullable|string|max:100',
            'scheduled_at' => 'nullable|date_format:Y-m-d\TH:i:s\Z',
        ];
    }
}
```

## Error Handling

```php
// Return validation errors
return response()->json([
    'success' => false,
    'errors' => $validator->errors(),
    'message' => 'Validation failed'
], 422);

// Return server errors
return response()->json([
    'success' => false,
    'message' => $e->getMessage()
], 500);
```

## Testing

```php
// Test creating a post
$response = $this->postJson('/api/posts', [
    'title' => 'Test Post',
    'slug' => 'test-post',
    'sections' => json_encode([
        ['type' => 'text', 'content' => 'Hello'],
    ]),
    'category' => 'Blog',
    'status' => 'draft',
]);

$response->assertStatus(201)
    ->assertJsonPath('success', true)
    ->assertJsonPath('data.title', 'Test Post');
```

## Performance Tips

1. **Add indexes** on frequently queried columns:
   ```php
   $table->index(['status', 'published_at']);
   $table->index('slug');
   ```

2. **Cache categories** in Redis or memory

3. **Paginate large result sets** (default 15 per page)

4. **Use queues** for scheduled post publishing:
   ```php
   use App\Jobs\PublishScheduledPost;
   
   Schedule::job(PublishScheduledPost::class)
       ->everyMinute();
   ```

5. **Optimize media queries** with eager loading:
   ```php
   $posts = Post::with('media')->paginate();
   ```

---

For questions or issues, refer to the main documentation: `BLOG_BUILDER_FRONTEND.md`
