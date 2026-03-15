<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function index()
    {
        return response()->json(GalleryItem::where('is_active', true)->get());
    }

    public function show($id)
    {
        return response()->json(GalleryItem::findOrFail($id));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:255',
            'image_url' => 'required|string',
            'description' => 'nullable|string',
            'featured' => 'boolean',
            'is_active' => 'boolean',
        ]);
        $item = GalleryItem::create($data);
        return response()->json($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = GalleryItem::findOrFail($id);
        $data = $request->validate([
            'title' => 'nullable|string|max:255',
            'image_url' => 'nullable|string',
            'description' => 'nullable|string',
            'featured' => 'boolean',
            'is_active' => 'boolean',
        ]);
        $item->update($data);
        return response()->json($item);
    }

    public function destroy($id)
    {
        $item = GalleryItem::findOrFail($id);
        $item->delete();
        return response()->json(null, 204);
    }
}