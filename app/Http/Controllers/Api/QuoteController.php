<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class QuoteController extends Controller
{
    #[OA\Get(
        path: "/api/quotes",
        summary: "Get quotes for logged-in user's religion",
        description: "Returns quotes matching the authenticated user's registered religion",
        operationId: "getUserQuotes",
        tags: ["Quotes"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 200, description: "Quotes retrieved successfully"),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "User religion not found")
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $religionId = $user?->profile?->religion_id;

        if (!$religionId) {
            return response()->json([
                'success' => false,
                'message' => 'User religion not found.',
                'data' => [],
            ], 404);
        }

        $quotes = Quote::with('religion:id,name')
            ->where('religion_id', $religionId)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Quotes retrieved successfully.',
            'religion_id' => $religionId,
            'data' => $quotes,
        ], 200);
    }
}
