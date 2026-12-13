<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CandidateJobController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\ApplicationViewController;
use App\Http\Controllers\CandidateNotificationController;
use App\Http\Controllers\MyJobsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecruiterController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CandidateJobController::class, 'home'])->name('home');
Route::view('/employers', 'recruiter.landing')->name('recruiter.home');
Route::get('/jobs', [CandidateJobController::class, 'listings'])->name('jobs.index');
Route::get('/jobs/{job}', [CandidateJobController::class, 'show'])->name('jobs.show');
Route::middleware('auth')->prefix('employers')->name('recruiter.')->controller(RecruiterController::class)->group(function () {
    Route::get('/account', 'account')->name('account');
    Route::get('/settings', 'settings')->name('settings');
    Route::patch('/settings', 'updateSettings')->middleware('throttle:15,1')->name('settings.update');
    Route::post('/settings/application-key', [ApplicationViewController::class, 'issueKey'])->name('key.issue');
    Route::delete('/settings/application-key', [ApplicationViewController::class, 'revokeKey'])->name('key.revoke');
    Route::post('/account', 'saveAccount');
    Route::get('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/post', 'start')->name('new');
    Route::get('/post/{job}/{step}', 'edit')->whereNumber('step')->name('edit');
    Route::post('/steps/{step}/{job?}', 'save')->whereNumber('step')->name('save');
    Route::post('/preview/{job}', 'preview')->name('preview');
    Route::post('/close/{job}', 'close')->name('close');
});
Route::middleware('auth')->group(function () {
    Route::patch('/jobs/{job}/commute', [CandidateJobController::class, 'commute'])->name('jobs.commute');
    Route::get('/rate-us', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('/rate-us', [ReviewController::class, 'save'])->middleware('throttle:12,1')->name('reviews.save');
    Route::delete('/rate-us/{topic}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::controller(JobApplicationController::class)->name('applications.')->group(function () {
        Route::get('/jobs/{job}/apply', 'review')->name('review');
        Route::post('/jobs/{job}/apply', 'submit')->name('submit');
        Route::post('/jobs/{job}/apply/draft', 'saveDraft')->name('draft');
        Route::get('/jobs/{job}/apply/draft/resume', 'draftResume')->name('draft-resume');
        Route::get('/applications/{application}/submitted', 'submitted')->name('submitted');
        Route::post('/applications/{application}/feedback', 'feedback')->name('feedback');
        Route::get('/employers/applications', 'inbox')->name('inbox');
        Route::get('/employers/applications/{application}', 'show')->name('show');
        Route::get('/employers/applications/{application}/resume', 'resume')->name('resume');
        Route::post('/employers/applications/{application}/decision', 'decide')->name('decide');
    });
    Route::get('/notifications', [CandidateNotificationController::class, 'index'])->name('candidate.notifications');
    Route::post('/notifications/{id}', [CandidateNotificationController::class, 'update'])->whereUuid('id')->name('candidate.notifications.update');
    Route::get('/my-jobs', [MyJobsController::class, 'index'])->name('my-jobs');
    Route::post('/my-jobs/{job}', [MyJobsController::class, 'update'])->name('my-jobs.update');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::patch('/profile/preferences', [ProfileController::class, 'preferences']);
    Route::post('/profile/resume', [ProfileController::class, 'uploadResume']);
    Route::get('/profile/resume', [ProfileController::class, 'downloadResume'])->name('profile.resume');
    Route::delete('/profile/resume', [ProfileController::class, 'removeResume']);
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/profile/photo', [ProfileController::class, 'showPhoto'])->name('profile.photo.show');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
