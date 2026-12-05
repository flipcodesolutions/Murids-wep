<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseNotificationService
{
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * Send a push notification to a single FCM device token via HTTP v1 API.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function sendToToken(string $deviceToken, string $title, string $body, array $data = []): array
    {
        $credentials = $this->loadCredentials();
        $accessToken = $this->getAccessToken($credentials);

        $message = [
            'token' => $deviceToken,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
        ];

        if (!empty($data)) {
            // FCM HTTP v1 requires every data payload value to be a string.
            $message['data'] = array_map(
                fn (mixed $value): string => is_scalar($value) ? (string) $value : (string) json_encode($value),
                $data
            );
        }

        $endpoint = sprintf(
            'https://fcm.googleapis.com/v1/projects/%s/messages:send',
            $credentials['project_id']
        );

        $response = $this->httpClient()
            ->withToken($accessToken)
            ->acceptJson()
            ->post($endpoint, ['message' => $message]);

        if ($response->failed()) {
            $errorBody = $response->json();
            $errorMessage = $errorBody['error']['message'] ?? $response->body() ?: 'Failed to send FCM notification.';

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $errorMessage,
                'error' => $errorBody,
            ];
        }

        $payload = $response->json() ?? [];

        return [
            'success' => true,
            'status' => $response->status(),
            'message_id' => $payload['name'] ?? null,
            'response' => $payload,
        ];
    }

    /**
     * Read and validate the Firebase service account credentials JSON.
     *
     * @return array<string, mixed>
     */
    private function loadCredentials(): array
    {
        $configuredPath = (string) config('services.firebase.credentials', 'storage/app/firebase-credentials.json');
        $path = $this->resolvePath($configuredPath);

        if (!is_file($path)) {
            throw new RuntimeException("Firebase credentials file not found at: {$path}");
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Firebase credentials file contains invalid JSON.');
        }

        foreach (['project_id', 'client_email', 'private_key'] as $requiredKey) {
            if (empty($decoded[$requiredKey])) {
                throw new RuntimeException("Firebase credentials JSON is missing '{$requiredKey}'.");
            }
        }

        return $decoded;
    }

    /**
     * Resolve relative credentials paths against the application base path.
     */
    private function resolvePath(string $path): string
    {
        if (preg_match('/^([a-zA-Z]:[\\\\\\/]|[\\\\\\/])/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * Obtain and cache a short-lived Google OAuth2 access token for FCM.
     *
     * @param  array<string, mixed>  $credentials
     */
    private function getAccessToken(array $credentials): string
    {
        $cacheKey = 'firebase_fcm_access_token_' . md5($credentials['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($credentials): string {
            $now = time();
            $tokenUri = $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token';

            $jwt = JWT::encode([
                'iss' => $credentials['client_email'],
                'sub' => $credentials['client_email'],
                'aud' => $tokenUri,
                'iat' => $now,
                'exp' => $now + 3600,
                'scope' => self::FCM_SCOPE,
            ], $credentials['private_key'], 'RS256');

            $response = $this->httpClient()
                ->asForm()
                ->post($tokenUri, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if ($response->failed() || empty($response->json('access_token'))) {
                throw new RuntimeException(
                    'Unable to obtain Firebase OAuth access token: ' . ($response->body() ?: 'empty response')
                );
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * Build an HTTP client that falls back to XAMPP's CA bundle on Windows when PHP has no curl.cainfo set.
     */
    private function httpClient(): \Illuminate\Http\Client\PendingRequest
    {
        $configuredCa = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');

        if (!empty($configuredCa) && is_file($configuredCa)) {
            return Http::createPendingRequest();
        }

        $fallbackCa = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';

        if (PHP_OS_FAMILY === 'Windows' && is_file($fallbackCa)) {
            return Http::withOptions(['verify' => $fallbackCa]);
        }

        return Http::createPendingRequest();
    }
}
