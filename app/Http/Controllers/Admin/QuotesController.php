<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Models\Religion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuotesController extends Controller
{
    public function index()
    {
        return view('admin.quotes.index');
    }

    public function create()
    {
        $religions = Religion::where('status', 1)->orderBy('name')->get();

        return view('admin.quotes.create', compact('religions'));
    }

    public function edit(Quote $quote)
    {
        $religions = Religion::where('status', 1)->orderBy('name')->get();

        return view('admin.quotes.edit', compact('quote', 'religions'));
    }

    public function fetch(Request $request): JsonResponse
    {
        $query = Quote::with(['religion'])->orderByDesc('id');

        if ($request->filled('religion_id')) {
            $query->where('religion_id', $request->religion_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('quote', 'like', "%{$search}%")
                  ->orWhereHas('religion', function ($r) use ($search) {
                      $r->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $perPage = (int) $request->input('per_page', 10);

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'religion_id' => 'required|exists:religions,id',
            'quote' => 'required|string',
            'quote_date' => 'nullable|date',
        ]);

        Quote::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Quote created successfully.',
        ]);
    }

    public function update(Request $request, Quote $quote): JsonResponse
    {
        $validated = $request->validate([
            'religion_id' => 'required|exists:religions,id',
            'quote' => 'required|string',
            'quote_date' => 'nullable|date',
        ]);

        $quote->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Quote updated successfully.',
        ]);
    }

    public function destroy(Quote $quote): JsonResponse
    {
        $quote->delete();

        return response()->json([
            'success' => true,
            'message' => 'Quote deleted successfully.',
        ]);
    }
}
