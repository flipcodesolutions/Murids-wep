<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Religion;
use App\Models\SchedulerNotification;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchedulerNotificationController extends Controller
{
    public function index()
    {
        return view('admin.scheduler_notifications.index');
    }

    public function create()
    {
        $religions = Religion::where('status', 1)->orderBy('name')->get();
        $questions = Question::with('religion')->where('status', 1)->orderBy('id')->get();

        return view('admin.scheduler_notifications.create', compact('religions', 'questions'));
    }

    public function edit(SchedulerNotification $schedulerNotification)
    {
        $schedulerNotification->load('questions');
        $religions = Religion::where('status', 1)->orderBy('name')->get();
        $questions = Question::with('religion')->where('status', 1)->orderBy('id')->get();

        return view('admin.scheduler_notifications.edit', compact('schedulerNotification', 'religions', 'questions'));
    }

    public function fetch(Request $request): JsonResponse
    {
        $query = SchedulerNotification::with(['religion'])
            ->withCount('questions')
            ->orderByDesc('id');

        if ($request->filled('religion_id')) {
            $query->where('religion_id', $request->religion_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('start_date', 'like', "%{$search}%")
                    ->orWhere('end_date', 'like', "%{$search}%")
                    ->orWhereHas('religion', function ($r) use ($search) {
                        $r->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('questions', function ($qp) use ($search) {
                        $qp->where('question', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 10);

        return response()->json($query->paginate($perPage));
    }

    public function questionsByDate(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'religion_id' => 'nullable|exists:religions,id',
        ]);

        $start = $request->start_date;
        $end = $request->end_date;

        $query = SchedulerNotification::with(['questions'])
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->orderByDesc('id');

        if ($request->filled('religion_id')) {
            $query->where('religion_id', $request->religion_id);
        }

        $schedule = $query->first();

        return response()->json([
            'question_ids' => $schedule ? $schedule->questions->pluck('id')->values() : [],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'religion_id' => 'required|exists:religions,id',
            'questions' => 'required|array|size:8',
            'questions.*' => 'required|exists:questions,id',
        ], [
            'religion_id.required' => 'Please select a religion.',
            'questions.size' => 'Please select exactly 8 reminder messages.',
        ]);

        $matchingCount = Question::where('religion_id', $validated['religion_id'])
            ->whereIn('id', $validated['questions'])
            ->count();
        if ($matchingCount !== 8) {
            return response()->json([
                'message' => 'All 8 reminder messages must belong to the selected religion.',
            ], 422);
        }

        $newStart = Carbon::parse($validated['start_date'])->startOfDay();
        $newEnd = Carbon::parse($validated['end_date'])->startOfDay();
        $religionId = $validated['religion_id'] ?? null;

        DB::transaction(function () use ($newStart, $newEnd, $religionId, $validated) {
            $overlapping = SchedulerNotification::with('questions')
                ->whereDate('start_date', '<=', $newEnd->toDateString())
                ->whereDate('end_date', '>=', $newStart->toDateString())
                ->when($religionId, fn ($q) => $q->where('religion_id', $religionId))
                ->get();

            foreach ($overlapping as $existing) {
                $eStart = Carbon::parse($existing->start_date)->startOfDay();
                $eEnd = Carbon::parse($existing->end_date)->startOfDay();
                $existingQuestions = $existing->questions->pluck('id')->toArray();

                if ($eStart->lt($newStart)) {
                    $before = SchedulerNotification::create([
                        'religion_id' => $existing->religion_id,
                        'start_date' => $eStart->toDateString(),
                        'end_date' => $newStart->copy()->subDay()->toDateString(),
                    ]);
                    $this->syncQuestions($before, $existingQuestions);
                }

                if ($eEnd->gt($newEnd)) {
                    $after = SchedulerNotification::create([
                        'religion_id' => $existing->religion_id,
                        'start_date' => $newEnd->copy()->addDay()->toDateString(),
                        'end_date' => $eEnd->toDateString(),
                    ]);
                    $this->syncQuestions($after, $existingQuestions);
                }

                $existing->delete();
            }

            $schedule = SchedulerNotification::create([
                'religion_id' => $religionId,
                'start_date' => $newStart->toDateString(),
                'end_date' => $newEnd->toDateString(),
            ]);

            $this->syncQuestions($schedule, $validated['questions']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Scheduler notification saved successfully.',
        ]);
    }

    public function update(Request $request, SchedulerNotification $schedulerNotification): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'religion_id' => 'required|exists:religions,id',
            'questions' => 'required|array|size:8',
            'questions.*' => 'required|exists:questions,id',
        ], [
            'religion_id.required' => 'Please select a religion.',
            'questions.size' => 'Please select exactly 8 reminder messages.',
        ]);

        $matchingCount = Question::where('religion_id', $validated['religion_id'])
            ->whereIn('id', $validated['questions'])
            ->count();
        if ($matchingCount !== 8) {
            return response()->json([
                'message' => 'All 8 reminder messages must belong to the selected religion.',
            ], 422);
        }

        DB::transaction(function () use ($schedulerNotification, $validated) {
            $schedulerNotification->update([
                'religion_id' => $validated['religion_id'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
            ]);

            $this->syncQuestions($schedulerNotification, $validated['questions']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Scheduler notification updated successfully.',
        ]);
    }

    public function destroy(SchedulerNotification $schedulerNotification): JsonResponse
    {
        $schedulerNotification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Scheduler notification deleted successfully.',
        ]);
    }

    private function syncQuestions(SchedulerNotification $schedule, array $questionIds): void
    {
        $syncData = [];
        foreach (array_values($questionIds) as $index => $questionId) {
            $syncData[$questionId] = ['sort_order' => $index + 1];
        }
        $schedule->questions()->sync($syncData);
    }
}
