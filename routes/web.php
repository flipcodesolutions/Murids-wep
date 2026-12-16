<?php

use App\Http\Controllers\Admin\AnswersController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\OnboardingStepController;
use App\Http\Controllers\Admin\QuestionsController;
use App\Http\Controllers\Admin\QuotesController;
use App\Http\Controllers\Admin\SchedulerNotificationController;
use App\Http\Controllers\Admin\SendNotificationController;
use App\Http\Controllers\Admin\TodayFocusController;
use App\Http\Controllers\Admin\ReligionController;
use App\Http\Controllers\Admin\UsersController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->name('login.submit');
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/sample', function () {
    return view('sample');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'index'])->name('dashboard');
    Route::get('/change-password', [AuthController::class, 'changePassword'])->name('password.change');
    Route::post('/change-password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/religions/index', [ReligionController::class, 'index'])->name('religions.index');
    Route::get('/religions/create', [ReligionController::class, 'create'])->name('religions.create');
    Route::get('/religions/data', [ReligionController::class, 'fetch'])->name('religions.fetch');
    Route::post('/religions/store', [ReligionController::class, 'store'])->name('religions.store');
    Route::get('/religions/{religion}/edit', [ReligionController::class, 'edit'])->name('religions.edit');
    Route::post('/religions/{religion}/update', [ReligionController::class, 'update'])->name('religions.update');
    Route::delete('/religions/{religion}', [ReligionController::class, 'destroy'])->name('religions.destroy');

    Route::get('/users/index', [UsersController::class, 'index'])->name('users.index');

    Route::get('/answers/index', [AnswersController::class, 'index'])->name('answers.index');

    Route::get('/feedbacks/index', [FeedbackController::class, 'index'])->name('feedbacks.index');
    Route::get('/feedbacks/data', [FeedbackController::class, 'fetch'])->name('feedbacks.fetch');
    Route::delete('/feedbacks/{feedback}', [FeedbackController::class, 'destroy'])->name('feedbacks.destroy');

    Route::get('/questions/index', [QuestionsController::class, 'index'])->name('questions.index');
    Route::get('/questions/create', [QuestionsController::class, 'create'])->name('questions.create');
    Route::get('/questions/data', [QuestionsController::class, 'fetch'])->name('questions.fetch');
    Route::post('/questions/store', [QuestionsController::class, 'store'])->name('questions.store');
    Route::get('/questions/{question}/edit', [QuestionsController::class, 'edit'])->name('questions.edit');
    Route::post('/questions/{question}/update', [QuestionsController::class, 'update'])->name('questions.update');
    Route::post('/questions/{question}/toggle-default', [QuestionsController::class, 'toggleDefault'])->name('questions.toggle-default');
    Route::post('/questions/reorder', [QuestionsController::class, 'reorder'])->name('questions.reorder');
    Route::delete('/questions/{question}', [QuestionsController::class, 'destroy'])->name('questions.destroy');

    Route::get('/quotes/index', [QuotesController::class, 'index'])->name('quotes.index');
    Route::get('/quotes/create', [QuotesController::class, 'create'])->name('quotes.create');
    Route::get('/quotes/data', [QuotesController::class, 'fetch'])->name('quotes.fetch');
    Route::post('/quotes/store', [QuotesController::class, 'store'])->name('quotes.store');
    Route::get('/quotes/{quote}/edit', [QuotesController::class, 'edit'])->name('quotes.edit');
    Route::post('/quotes/{quote}/update', [QuotesController::class, 'update'])->name('quotes.update');
    Route::delete('/quotes/{quote}', [QuotesController::class, 'destroy'])->name('quotes.destroy');

    Route::get('/scheduler-notifications/index', [SchedulerNotificationController::class, 'index'])->name('scheduler-notifications.index');
    Route::get('/scheduler-notifications/create', [SchedulerNotificationController::class, 'create'])->name('scheduler-notifications.create');
    Route::get('/scheduler-notifications/data', [SchedulerNotificationController::class, 'fetch'])->name('scheduler-notifications.fetch');
    Route::get('/scheduler-notifications/questions-by-date', [SchedulerNotificationController::class, 'questionsByDate'])->name('scheduler-notifications.questions-by-date');
    Route::post('/scheduler-notifications/store', [SchedulerNotificationController::class, 'store'])->name('scheduler-notifications.store');
    Route::get('/scheduler-notifications/{schedulerNotification}/edit', [SchedulerNotificationController::class, 'edit'])->name('scheduler-notifications.edit');
    Route::post('/scheduler-notifications/{schedulerNotification}/update', [SchedulerNotificationController::class, 'update'])->name('scheduler-notifications.update');
    Route::delete('/scheduler-notifications/{schedulerNotification}', [SchedulerNotificationController::class, 'destroy'])->name('scheduler-notifications.destroy');

    Route::get('/today-focus/index', [TodayFocusController::class, 'index'])->name('today-focus.index');
    Route::get('/today-focus/create', [TodayFocusController::class, 'create'])->name('today-focus.create');
    Route::get('/today-focus/data', [TodayFocusController::class, 'fetch'])->name('today-focus.fetch');
    Route::post('/today-focus/store', [TodayFocusController::class, 'store'])->name('today-focus.store');
    Route::get('/today-focus/{todayFocus}/edit', [TodayFocusController::class, 'edit'])->name('today-focus.edit');
    Route::post('/today-focus/{todayFocus}/update', [TodayFocusController::class, 'update'])->name('today-focus.update');
    Route::delete('/today-focus/{todayFocus}', [TodayFocusController::class, 'destroy'])->name('today-focus.destroy');

    Route::get('/send-notifications', [SendNotificationController::class, 'index'])->name('send-notifications.index');
    Route::post('/send-notifications/send', [SendNotificationController::class, 'send'])->name('send-notifications.send');

    Route::get('/tables', function () {
        $tables = array_map('current', \Illuminate\Support\Facades\DB::select('SHOW TABLES'));
        $html = '<h2>Database Tables</h2><ul>';
        foreach ($tables as $table) {
            $url = url('/tables/' . $table);
            $html .= "<li><a href=\"{$url}\">{$table}</a></li>";
        }
        $html .= '</ul>';
        return response($html);
    })->name('tables.index');

    Route::get('/tables/{table}', function (string $table) {
        $tables = array_map('current', \Illuminate\Support\Facades\DB::select('SHOW TABLES'));
        if (!in_array($table, $tables, true)) {
            abort(404, 'Table not found');
        }

        $rows = \Illuminate\Support\Facades\DB::table($table)->orderByDesc('id')->limit(200)->get();
        $backUrl = url('/tables');
        $html = "<p><a href=\"{$backUrl}\">&larr; All Tables</a></p><h2>Table: {$table} (" . $rows->count() . " rows)</h2>";

        if ($rows->isEmpty()) {
            return response($html . '<p>No records found.</p>');
        }

        $columns = array_keys((array) $rows->first());
        $html .= '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:sans-serif;font-size:13px;"><thead><tr>';
        foreach ($columns as $col) {
            $html .= '<th>' . htmlspecialchars($col) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($columns as $col) {
                $val = $row->$col;
                $html .= '<td>' . htmlspecialchars(is_scalar($val) || is_null($val) ? (string) $val : json_encode($val)) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return response($html);
    })->name('tables.show');

    Route::get('/onboarding-steps/index', [OnboardingStepController::class, 'index'])->name('onboarding-steps.index');
    Route::get('/onboarding-steps/create', [OnboardingStepController::class, 'create'])->name('onboarding-steps.create');
    Route::get('/onboarding-steps/data', [OnboardingStepController::class, 'fetch'])->name('onboarding-steps.fetch');
    Route::post('/onboarding-steps/store', [OnboardingStepController::class, 'store'])->name('onboarding-steps.store');
    Route::get('/onboarding-steps/{onboarding_step}/edit', [OnboardingStepController::class, 'edit'])->name('onboarding-steps.edit');
    Route::put('/onboarding-steps/{onboarding_step}/update', [OnboardingStepController::class, 'update'])->name('onboarding-steps.update');
    Route::delete('/onboarding-steps/{onboarding_step}', [OnboardingStepController::class, 'destroy'])->name('onboarding-steps.destroy');
});
