<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function index(Request $request)
    {
        $query = Module::query();
        if ($courseId = $request->query('course_id')) {
            $query->where('course_id', $courseId);
        }
        return response()->json($query->get());
    }

    public function show($id)
    {
        return response()->json(Module::findOrFail($id));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'integer',
        ]);
        $module = Module::create($data);
        return response()->json($module, 201);
    }

    public function update(Request $request, $id)
    {
        $module = Module::findOrFail($id);
        $data = $request->validate([
            'course_id' => 'sometimes|required|exists:courses,id',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'integer',
        ]);
        $module->update($data);
        return response()->json($module);
    }

    public function destroy($id)
    {
        $module = Module::findOrFail($id);
        $module->delete();
        return response()->json(null, 204);
    }
}