<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HeroSection;
use Illuminate\Http\Request;

class HeroSectionController extends Controller
{
    public function index()
    {
        return response()->json(HeroSection::where('active', true)->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string',
            'background_image' => 'nullable|string',
            'cta_text' => 'nullable|string',
            'cta_link' => 'nullable|string',
            'active' => 'boolean',
        ]);
        $hero = HeroSection::create($data);
        return response()->json($hero, 201);
    }

    public function update(Request $request, $id)
    {
        $hero = HeroSection::findOrFail($id);
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'subtitle' => 'nullable|string',
            'background_image' => 'nullable|string',
            'cta_text' => 'nullable|string',
            'cta_link' => 'nullable|string',
            'active' => 'boolean',
        ]);
        $hero->update($data);
        return response()->json($hero);
    }

    public function destroy($id)
    {
        $hero = HeroSection::findOrFail($id);
        $hero->delete();
        return response()->json(null, 204);
    }
}