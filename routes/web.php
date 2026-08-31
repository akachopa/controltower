<?php

use App\Http\Controllers\ActionController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AppSettingsController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\IdeaController;
use App\Http\Controllers\MoneyController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\WaitingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('today')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/today', TodayController::class)->name('today');
    Route::redirect('/dashboard', '/today')->name('dashboard');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/actions', [ProjectController::class, 'storeAction'])->name('projects.actions.store');
    Route::post('/projects/{project}/notes', [ProjectController::class, 'storeNote'])->name('projects.notes.store');
    Route::post('/projects/{project}/decisions', [ProjectController::class, 'storeDecision'])->name('projects.decisions.store');

    Route::patch('/actions/{action}', [ActionController::class, 'update'])->name('actions.update');
    Route::post('/actions/{action}/start', [ActionController::class, 'start'])->middleware('throttle:60,1')->name('actions.start');
    Route::post('/actions/{action}/complete', [ActionController::class, 'complete'])->middleware('throttle:60,1')->name('actions.complete');
    Route::post('/actions/{action}/snooze', [ActionController::class, 'snooze'])->name('actions.snooze');

    Route::get('/waiting', [WaitingController::class, 'index'])->name('waiting.index');
    Route::post('/waiting', [WaitingController::class, 'store'])->name('waiting.store');
    Route::post('/waiting/{waiting}/contacted', [WaitingController::class, 'contacted'])->name('waiting.contacted');
    Route::post('/waiting/{waiting}/resolve', [WaitingController::class, 'resolve'])->name('waiting.resolve');
    Route::post('/waiting/{waiting}/snooze', [WaitingController::class, 'snooze'])->name('waiting.snooze');

    Route::get('/money', [MoneyController::class, 'index'])->name('money.index');
    Route::post('/contracts', [MoneyController::class, 'storeContract'])->middleware('throttle:30,1')->name('contracts.store');
    Route::post('/opportunities', [MoneyController::class, 'storeOpportunity'])->middleware('throttle:30,1')->name('opportunities.store');
    Route::post('/receivables', [MoneyController::class, 'storeReceivable'])->middleware('throttle:30,1')->name('receivables.store');
    Route::post('/receivables/{receivable}/payments', [MoneyController::class, 'storePayment'])->middleware('throttle:30,1')->name('receivables.payments.store');

    Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::patch('/goals/{goal}', [GoalController::class, 'update'])->name('goals.update');

    Route::get('/ideas', [IdeaController::class, 'index'])->name('ideas.index');
    Route::post('/ideas', [IdeaController::class, 'store'])->name('ideas.store');
    Route::patch('/ideas/{idea}', [IdeaController::class, 'update'])->name('ideas.update');
    Route::post('/ideas/{idea}/activate', [IdeaController::class, 'activate'])->name('ideas.activate');

    Route::get('/activity', ActivityController::class)->name('activity.index');
    Route::get('/settings/control-tower', AppSettingsController::class)->name('settings.control-tower');
});

require __DIR__.'/settings.php';
