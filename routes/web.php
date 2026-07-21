<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QuestionsController;
use App\Http\Controllers\Admin\ApplicantsController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\MsGraphController;

Route::middleware(['auth'])->group(function () {
    Route::get('/ms/connect',  [MsGraphController::class,'connect'])->name('ms.connect');
    Route::get('/ms/callback', [MsGraphController::class,'callback'])->name('ms.callback');

    Route::post('/ms365/availability', [MsGraphController::class,'getAvailability'])->name('ms.availability');
    Route::post('/ms365/invite',       [MsGraphController::class,'sendInvite'])->name('ms.invite');
});

Route::middleware(['auth', 'is_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('admins', AdminUserController::class)->except(['show']);
});

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    // Route::get('/dashboard', [ApplicantsController::class, 'dashboard'])->name('dashboard'); 
    Route::resource('questions', QuestionsController::class)->except(['show']);
    Route::resource('admins', AdminUserController::class)->except(['show']);
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class,'index'])
        ->name('admin.dashboard');

});
Route::prefix('admin')->middleware(['auth'])->group(function () {
    Route::get('/applicants', [ApplicantsController::class, 'index'])->name('admin.applicants.index');
    Route::get('/applicants/{applicant}', [ApplicantsController::class, 'show'])->name('admin.applicants.show');
    Route::post('/applicants/{applicant}/tag', [ApplicantsController::class, 'tag'])->name('admin.applicants.tag');
    
});
// Redirect root to login
Route::get('/', fn () => redirect('/login'));

// Auth routes (registration disabled)
 Auth::routes(['register' => false]);

// Login/Logout
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Admin Dashboard (only for logged in users)
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
});

// Chat routes
Route::get('/chat', [InterviewController::class, 'showChat']);
Route::post('/chat', [InterviewController::class, 'handleChat']);
Route::post('/reset', [InterviewController::class, 'resetChat']);
Route::post('/start-edit', [InterviewController::class, 'startEdit']);
Route::post('/edit-answer', [InterviewController::class, 'editAnswer']);
Route::post('/edit-applicant-field', [InterviewController::class, 'editApplicantField']);

// Clear session helper
Route::get('/clear-session', function () {
    session()->forget('editing_answer_slug');
    session()->forget('chat_log');
    session()->forget('chat_stage');
    return 'Session cleared!';
});

// Home route (default after login if not admin)
Route::get('/home', [HomeController::class, 'index'])->name('home');
