<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TodayFocus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TodayFocusController extends Controller
{
    public function index()
    {
        return view('admin.today_focus.index');
    }

    public function create()
    {
        return view('admin.today_focus.create');
    }

    public function edit(TodayFocus $todayFocus)
    {
        return view('admin.today_focus.edit', compact('todayFocus'));
    }

    public function fetch(Request $request): JsonResponse
    {
        $query = TodayFocus::orderByDesc('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('focus_date', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('per_page', 10);

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'focus_date' => 'nullable|date',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $targetDir = public_path('images/today_focus');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            $file->move($targetDir, $filename);
            $validated['image'] = 'today_focus/' . $filename;
        }

        TodayFocus::create($validated);

        return response()->json([
            'success' => true,
            'message' => "Today's Focus created successfully.",
        ]);
    }

    public function update(Request $request, TodayFocus $todayFocus): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'focus_date' => 'nullable|date',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $this->deleteImage($todayFocus->image);

            $file = $request->file('image');
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $targetDir = public_path('images/today_focus');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            $file->move($targetDir, $filename);
            $validated['image'] = 'today_focus/' . $filename;
        }

        $todayFocus->update($validated);

        return response()->json([
            'success' => true,
            'message' => "Today's Focus updated successfully.",
        ]);
    }

    public function destroy(TodayFocus $todayFocus): JsonResponse
    {
        $this->deleteImage($todayFocus->image);
        $todayFocus->delete();

        return response()->json([
            'success' => true,
            'message' => "Today's Focus deleted successfully.",
        ]);
    }

    private function deleteImage(?string $path): void
    {
        if (!$path) return;

        $fullPath = public_path('images/' . ltrim($path, '/'));
        if (file_exists($fullPath) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
