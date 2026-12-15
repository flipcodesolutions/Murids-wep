<?php

use App\Http\Controllers\Api\FeedbackController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OnboardingStepController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Api\SavedNotificationController;
use App\Http\Controllers\Api\ReligionController;
use App\Http\Controllers\Api\UsersController;
use App\Http\Middleware\ApiTokenAuth;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UsersController::class, 'login']);
Route::get('/google/redirect', [UsersController::class, 'redirectToGoogle']);
Route::get('/google/callback', [UsersController::class, 'handleGoogleCallback']);
Route::get('/apple/redirect', [UsersController::class, 'redirectToApple']);
Route::get('/apple/callback', [UsersController::class, 'handleAppleCallback']);
Route::get('/users', [UsersController::class, 'index']);
Route::get('/users/{id}', [UsersController::class, 'show']);
Route::post('/register', [UsersController::class, 'register']);
Route::post('/users/{id}', [UsersController::class, 'update']);
Route::delete('/users/{id}', [UsersController::class, 'destroy']);

Route::get('/religions', [ReligionController::class, 'index']);
Route::get('/onboarding-steps', [OnboardingStepController::class, 'index']);
Route::middleware(ApiTokenAuth::class)->group(function () {
    Route::get('/quotes', [QuoteController::class, 'index']);
    Route::get('/history', [ProgressController::class, 'history']);
    Route::post('/user/device-info', [ProgressController::class, 'updateDeviceInfo']);
    Route::get('/saved-notifications', [SavedNotificationController::class, 'index']);
    Route::post('/saved-notifications', [SavedNotificationController::class, 'store']);
    Route::delete('/saved-notifications/{id}', [SavedNotificationController::class, 'destroy']);
    Route::post('/feedback', [FeedbackController::class, 'store']);
    Route::get('/progress/today', [ProgressController::class, 'today']);
    Route::post('/progress/app-open', [ProgressController::class, 'appOpen']);
    Route::post('/progress/reminder-open', [ProgressController::class, 'reminderOpen']);
    Route::post('/progress/reminder-respond', [ProgressController::class, 'reminderRespond']);
});
Route::post('/notifications/test', [NotificationController::class, 'sendTestNotification']);
Route::get('/cron/send-notifications', function (\Illuminate\Http\Request $request) {
    $secret = env('CRON_SECRET', 'murids_cron_2026');
    if ($request->query('key') !== $secret) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    \Illuminate\Support\Facades\Artisan::call('notifications:send-scheduled');

    return response()->json([
        'success' => true,
        'output' => trim(\Illuminate\Support\Facades\Artisan::output()),
    ]);
});

Route::get('/cron/users-debug', function (\Illuminate\Http\Request $request) {
    $secret = env('CRON_SECRET', 'murids_cron_2026');
    if ($request->query('key') !== $secret) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $users = \App\Models\User::with('profile')->orderByDesc('id')->get();

    return response()->json([
        'success' => true,
        'count' => $users->count(),
        'data' => $users,
    ]);
});

Route::get('/cron/clear-cache', function (\Illuminate\Http\Request $request) {
    $secret = env('CRON_SECRET', 'murids_cron_2026');
    if ($request->query('key') !== $secret) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    \Illuminate\Support\Facades\Artisan::call('optimize:clear');

    return response()->json([
        'success' => true,
        'message' => 'Config, route, and cache cleared.',
    ]);
});

Route::get('/cron/migrate', function (\Illuminate\Http\Request $request) {
    $secret = env('CRON_SECRET', 'murids_cron_2026');
    if ($request->query('key') !== $secret) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $params = ['--force' => true];
    if ($request->filled('path')) {
        $params['--path'] = $request->query('path');
    }

    \Illuminate\Support\Facades\Artisan::call('migrate', $params);

    return response()->json([
        'success' => true,
        'output' => trim(\Illuminate\Support\Facades\Artisan::output()),
    ]);
});

Route::get('/cron/users-debug', function (\Illuminate\Http\Request $request) {
    $secret = env('CRON_SECRET', 'murids_cron_2026');
    if ($request->query('key') !== $secret) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $users = \App\Models\User::with('profile')->orderByDesc('id')->get();

    return response()->json([
        'success' => true,
        'count' => $users->count(),
        'data' => $users,
    ]);
});
