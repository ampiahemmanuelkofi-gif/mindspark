<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostController extends Controller
{
    /**
     * List all posts with pagination
     */
    public function index(Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 10);
        $status = $request->query('status');
        $category = $request->query('category');

        $query = Post::query();

        if ($status) {
            $query->where('status', $status);
        }

        if ($category) {
            $query->where('category_id', $category);
        }

        $posts = $query->latest('created_at')->paginate($perPage, ['*'], 'page', $page);

        return response()->json($posts);
    }

    /**
     * Get single post by ID
     */
    public function show($id)
    {
        $post = Post::findOrFail($id);
        return response()->json($post);
    }

    /**
     * Save post as draft with blog builder sections
     */
    public function saveDraft(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|exists:posts,id',
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
            'sections' => 'nullable|array',
            'category_id' => 'nullable|exists:categories,id',
            'featured_image' => 'nullable|string',
            'meta_title' => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
        ]);

        // Ensure unique slug (allow same slug for existing post)
        $postId = $data['id'] ?? null;
        $slugQuery = Post::where('slug', $data['slug']);
        if ($postId) {
            $slugQuery->where('id', '!=', $postId);
        }
        if ($slugQuery->exists()) {
            $data['slug'] = $data['slug'] . '-' . Str::random(6);
        }

        $post = Post::updateOrCreate(
            ['id' => $postId],
            array_merge($data, ['status' => 'draft'])
        );

        return response()->json($post, $postId ? 200 : 201);
    }

    /**
     * Create new post
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:posts,slug',
            'content' => 'nullable|string',
            'excerpt' => 'nullable|string',
            'featured_image' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'sections' => 'nullable|array',
            'meta_title' => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
            'status' => 'in:draft,published',
        ]);

        $data['author_id'] = auth()->id();
        $post = Post::create($data);

        return response()->json($post, 201);
    }

    /**
     * Update existing post
     */
    public function update(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255|unique:posts,slug,' . $post->id,
            'content' => 'sometimes|string',
            'excerpt' => 'nullable|string',
            'featured_image' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,id',
            'sections' => 'nullable|array',
            'meta_title' => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
            'status' => 'in:draft,published,archived',
        ]);

        $post->update($data);

        return response()->json($post);
    }

    /**
     * Publish post immediately
     */
    public function publish(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        $post->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return response()->json($post);
    }

    /**
     * Schedule post for future publication
     */
    public function schedule(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        $data = $request->validate([
            'scheduled_at' => 'required|date|after_or_equal:now',
        ]);

        $post->update([
            'status' => 'draft',
            'scheduled_at' => $data['scheduled_at'],
        ]);

        return response()->json($post);
    }

    /**
     * Delete post
     */
    public function destroy($id)
    {
        $post = Post::findOrFail($id);
        $post->delete();

        return response()->json(null, 204);
    }
}