<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Religion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionsController extends Controller
{
    public function index()
    {
        return view('admin.questions.index');
    }

    public function create()
    {
        $religions = Religion::where('status', 1)->orderBy('name')->get();

        return view('admin.questions.create', compact('religions'));
    }

    public function edit(Question $question)
    {
        $religions = Religion::where('status', 1)->orderBy('name')->get();

        return view('admin.questions.edit', compact('question', 'religions'));
    }

    public function fetch(Request $request): JsonResponse
    {
        $query = Question::with(['religion'])->orderByDesc('id');

        if ($request->filled('religion_id')) {
            $query->where('religion_id', $request->religion_id);
        }

        if ($request->filled('is_default')) {
            $query->where('is_default', $request->boolean('is_default'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('question', 'like', "%{$search}%");
        }

        $perPage = (int) $request->input('per_page', 10);

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255|unique:questions,question',
            'religion_id' => 'required|exists:religions,id',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:2048',
            'is_default' => 'nullable|in:0,1',
            'status' => 'nullable|in:0,1',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $file->getClientOriginalExtension();
            $targetDir = public_path('images/questions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            $file->move($targetDir, $filename);
            $validated['image'] = 'questions/' . $filename;
        }

        $validated['is_default'] = $request->boolean('is_default', false);
        $validated['status'] = $request->boolean('status', true);

        Question::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Question created successfully.',
        ]);
    }

    public function update(Request $request, Question $question): JsonResponse
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255|unique:questions,question,'.$question->id,
            'religion_id' => 'required|exists:religions,id',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:2048',
            'is_default' => 'nullable|in:0,1',
            'status' => 'nullable|in:0,1',
        ]);

        if ($request->hasFile('image')) {
            $this->deleteImage($question->image);

            $file = $request->file('image');
            $filename = time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $file->getClientOriginalExtension();
            $targetDir = public_path('images/questions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            $file->move($targetDir, $filename);
            $validated['image'] = 'questions/' . $filename;
        }

        $validated['is_default'] = $request->boolean('is_default', false);
        $validated['status'] = $request->boolean('status', true);

        $question->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Question updated successfully.',
        ]);
    }

    public function toggleDefault(Request $request, Question $question): JsonResponse
    {
        $isDefault = $request->has('is_default')
            ? $request->boolean('is_default')
            : !$question->is_default;

        $question->update(['is_default' => $isDefault]);

        return response()->json([
            'success' => true,
            'is_default' => $question->is_default,
            'message' => 'Default status updated successfully.',
        ]);
    }

    public function destroy(Question $question): JsonResponse
    {
        $this->deleteImage($question->image);
        $question->delete();

        return response()->json([
            'success' => true,
            'message' => 'Question deleted successfully.',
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
