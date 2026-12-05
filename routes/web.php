<?php

use App\Http\Controllers\Admin\AnswersController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\OnboardingStepController;
use App\Http\Controllers\Admin\QuestionsController;
use App\Http\Controllers\Admin\QuotesController;
use App\Http\Controllers\Admin\SchedulerNotificationController;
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
    Route::get('/religions/index', [ReligionController::class, 'index'])->name('religions.index');
    Route::get('/religions/create', [ReligionController::class, 'create'])->name('religions.create');
    Route::get('/religions/data', [ReligionController::class, 'fetch'])->name('religions.fetch');
    Route::post('/religions/store', [ReligionController::class, 'store'])->name('religions.store');
    Route::get('/religions/{religion}/edit', [ReligionController::class, 'edit'])->name('religions.edit');
    Route::post('/religions/{religion}/update', [ReligionController::class, 'update'])->name('religions.update');
    Route::delete('/religions/{religion}', [ReligionController::class, 'destroy'])->name('religions.destroy');

    Route::get('/users/index', [UsersController::class, 'index'])->name('users.index');

    Route::get('/answers/index', [AnswersController::class, 'index'])->name('answers.index');

    Route::get('/questions/index', [QuestionsController::class, 'index'])->name('questions.index');
    Route::get('/questions/create', [QuestionsController::class, 'create'])->name('questions.create');
    Route::get('/questions/data', [QuestionsController::class, 'fetch'])->name('questions.fetch');
    Route::post('/questions/store', [QuestionsController::class, 'store'])->name('questions.store');
    Route::get('/questions/{question}/edit', [QuestionsController::class, 'edit'])->name('questions.edit');
    Route::post('/questions/{question}/update', [QuestionsController::class, 'update'])->name('questions.update');
    Route::post('/questions/{question}/toggle-default', [QuestionsController::class, 'toggleDefault'])->name('questions.toggle-default');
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

    Route::get('/onboarding-steps/index', [OnboardingStepController::class, 'index'])->name('onboarding-steps.index');
    Route::get('/onboarding-steps/create', [OnboardingStepController::class, 'create'])->name('onboarding-steps.create');
    Route::get('/onboarding-steps/data', [OnboardingStepController::class, 'fetch'])->name('onboarding-steps.fetch');
    Route::post('/onboarding-steps/store', [OnboardingStepController::class, 'store'])->name('onboarding-steps.store');
    Route::get('/onboarding-steps/{onboarding_step}/edit', [OnboardingStepController::class, 'edit'])->name('onboarding-steps.edit');
    Route::put('/onboarding-steps/{onboarding_step}/update', [OnboardingStepController::class, 'update'])->name('onboarding-steps.update');
    Route::delete('/onboarding-steps/{onboarding_step}', [OnboardingStepController::class, 'destroy'])->name('onboarding-steps.destroy');
});
