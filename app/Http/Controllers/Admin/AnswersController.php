<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Http\Request;

class AnswersController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->expectsJson()) {
            $query = Question::with(['religion'])
                ->withCount([
                    'userAnswers as yes_count' => fn ($q) => $q->where('answer', 1),
                    'userAnswers as no_count' => fn ($q) => $q->where('answer', 0),
                    'userAnswers as total_count',
                ])
                ->orderByDesc('total_count')
                ->orderByDesc('id');

            if ($request->filled('religion_id')) {
                $query->where('religion_id', $request->religion_id);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('question', 'like', "%{$search}%")
                      ->orWhereHas('religion', function ($r) use ($search) {
                          $r->where('name', 'like', "%{$search}%");
                      });
                });
            }

            $perPage = (int) $request->input('per_page', 10);

            return response()->json($query->paginate($perPage));
        }

        return view('admin.answers.index');
    }
}
