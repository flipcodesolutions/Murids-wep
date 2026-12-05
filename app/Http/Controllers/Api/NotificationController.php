<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FirebaseNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Throwable;

#[OA\Tag(name: "Notifications", description: "API Endpoints for Firebase Push Notifications")]
class NotificationController extends Controller
{
    public function __construct(
        private readonly FirebaseNotificationService $firebaseNotificationService
    ) {}

    #[OA\Post(
        path: "/api/notifications/test",
        summary: "Send a test Firebase push notification to a device token",
        description: "Sends a test FCM HTTP v1 push notification to the provided device_token",
        operationId: "sendTestNotification",
        tags: ["Notifications"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["device_token", "title", "body"],
                properties: [
                    new OA\Property(property: "device_token", type: "string", example: "fcm_device_token_here"),
                    new OA\Property(property: "title", type: "string", example: "Test Notification"),
                    new OA\Property(property: "body", type: "string", example: "Hello from Murids Swagger test!"),
                    new OA\Property(
                        property: "data",
                        type: "object",
                        nullable: true,
                        example: ["type" => "test", "screen" => "home"]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Test notification sent successfully"),
            new OA\Response(response: 422, description: "Validation error or FCM rejected the request"),
            new OA\Response(response: 500, description: "Firebase configuration error"),
        ]
    )]
    public function sendTestNotification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => 'required|string',
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'data' => 'nullable|array',
        ]);

        try {
            $result = $this->firebaseNotificationService->sendToToken(
                $validated['device_token'],
                $validated['title'],
                $validated['body'],
                $validated['data'] ?? []
            );

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'error' => $result['error'] ?? null,
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Test notification sent successfully.',
                'data' => [
                    'message_id' => $result['message_id'],
                    'response' => $result['response'],
                ],
            ], 200);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send test notification.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
