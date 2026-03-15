<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    /**
     * List all media with search and pagination
     */
    public function index(Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 24);
        $search = $request->query('search', '');
        $userId = auth()->id();

        $query = Media::where('user_id', $userId);

        if ($search) {
            $query->where('filename', 'like', '%' . $search . '%')
                  ->orWhere('alt_text', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
        }

        $media = $query->latest('created_at')->paginate($perPage, ['*'], 'page', $page);

        return response()->json($media);
    }

    /**
     * Upload new media file
     */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
            'alt_text' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        try {
            $file = $request->file('file');
            $userId = auth()->id();
            
            // Store file in storage/app/public/media/{userId}
            $path = $file->store("media/{$userId}", 'public');
            $url = asset('storage/' . $path);

            // Create media record
            $media = Media::create([
                'user_id' => $userId,
                'filename' => $file->getClientOriginalName(),
                'url' => $url,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'alt_text' => $request->input('alt_text'),
                'description' => $request->input('description'),
            ]);

            return response()->json($media, 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'File upload failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update media metadata
     */
    public function update(Request $request, $id)
    {
        $media = Media::findOrFail($id);

        // Verify user owns the media
        if ($media->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'alt_text' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $media->update($data);

        return response()->json($media);
    }

    /**
     * Delete media file
     */
    public function destroy($id)
    {
        $media = Media::findOrFail($id);

        // Verify user owns the media
        if ($media->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        try {
            // Delete file from storage
            if ($media->url) {
                $path = str_replace(asset('storage/'), '', $media->url);
                Storage::disk('public')->delete($path);
            }

            // Delete database record
            $media->delete();

            return response()->json(null, 204);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'File deletion failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
