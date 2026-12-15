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
        $religions = Religion::orderBy('name')->get();

        return view('admin.questions.create', compact('religions'));
    }

    public function edit(Question $question)
    {
        $religions = Religion::orderBy('name')->get();

        return view('admin.questions.edit', compact('question', 'religions'));
    }

    public function fetch(Request $request): JsonResponse
    {
        $query = Question::with(['religion'])
            ->orderBy('sort_order')
            ->orderByDesc('id');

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

        $currentDefaultCount = Question::where('religion_id', $validated['religion_id'])
            ->where('is_default', true)
            ->where('status', true)
            ->count();

        if ($currentDefaultCount < 8 && !$validated['is_default']) {
            return response()->json([
                'message' => "This religion has {$currentDefaultCount}/8 default questions. Please keep Default as Yes until 8 default questions are added.",
            ], 422);
        }

        $question = Question::create($validated);
        $activated = $this->autoActivateReligionIfReady($question->religion_id);

        return response()->json([
            'success' => true,
            'religion_activated' => $activated,
            'message' => $activated
                ? 'Question created and Religion activated (8 default questions reached).'
                : 'Question created successfully.',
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

        $currentDefaultCount = Question::where('religion_id', $validated['religion_id'])
            ->where('is_default', true)
            ->where('status', true)
            ->count();

        if ($currentDefaultCount < 8 && !$validated['is_default']) {
            return response()->json([
                'message' => "This religion has {$currentDefaultCount}/8 default questions. Please keep Default as Yes until 8 default questions are added.",
            ], 422);
        }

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

        if (!$isDefault && $question->is_default) {
            $defaultCount = Question::where('religion_id', $question->religion_id)
                ->where('is_default', true)
                ->where('status', true)
                ->count();

            if ($defaultCount <= 8) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot turn off Default. Each religion must have at least 8 default Reminder Messages.',
                ], 422);
            }
        }

        $question->update(['is_default' => $isDefault]);
        $activated = $isDefault ? $this->autoActivateReligionIfReady($question->religion_id) : false;

        return response()->json([
            'success' => true,
            'is_default' => $question->is_default,
            'religion_activated' => $activated,
            'message' => $activated
                ? 'Default updated and Religion is now Active (8 default questions reached)!'
                : 'Default status updated successfully.',
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order' => 'required|array',
            'order.*' => 'required|integer|exists:questions,id',
        ]);

        foreach (array_values($validated['order']) as $index => $id) {
            Question::where('id', $id)->update(['sort_order' => $index + 1]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully.',
        ]);
    }

    private function autoActivateReligionIfReady(int $religionId): bool
    {
        $religion = Religion::find($religionId);
        if (!$religion || $religion->status) {
            return false;
        }

        $defaultCount = Question::where('religion_id', $religionId)
            ->where('is_default', true)
            ->where('status', true)
            ->count();

        if ($defaultCount >= 8) {
            $religion->update(['status' => true]);
            return true;
        }

        return false;
    }

    public function destroy(Question $question): JsonResponse
    {
        $religionId = $question->religion_id;
        $this->deleteImage($question->image);
        $question->delete();

        $defaultCount = Question::where('religion_id', $religionId)
            ->where('is_default', true)
            ->where('status', true)
            ->count();

        $deactivated = false;
        if ($defaultCount < 8) {
            Religion::where('id', $religionId)->update(['status' => false]);
            $deactivated = true;
        }

        return response()->json([
            'success' => true,
            'message' => $deactivated
                ? 'Question deleted and Religion marked Inactive (fewer than 8 default questions remaining).'
                : 'Question deleted successfully.',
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
