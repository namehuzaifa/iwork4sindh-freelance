<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SignupController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ManageProjectController;
use App\Http\Controllers\Profile\ClientProfileController;
use App\Http\Controllers\Profile\FreelancerProfileController;
use App\Http\Controllers\Profile\ProfileItemController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\SavedProjectController;
use Illuminate\Support\Facades\Route;

/* ---------- Public pages ---------- */
Route::get('/', HomeController::class)->name('home');
Route::view('/how-it-works', 'pages.guide')->name('guide');
Route::view('/contact', 'pages.contact')->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,10,contact')->name('contact.store');
Route::view('/faq', 'pages.faq')->name('faq');
Route::view('/privacy', 'pages.privacy')->name('privacy');
Route::view('/terms', 'pages.terms')->name('terms');
Route::get('/locations/{country}/cities', [LocationController::class, 'cities'])->name('locations.cities');
Route::get('/freelancers/{slug}', [PublicProfileController::class, 'freelancer'])->name('freelancers.show');
Route::get('/clients/{slug}', [PublicProfileController::class, 'client'])->name('clients.show');
Route::get('/certificates/{certification}', [ProfileItemController::class, 'certificate'])->name('certificates.show');
Route::get('/find-work', [ProjectController::class, 'index'])->name('find-work');
Route::get('/projects/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('/project-files/{attachment}', [ProjectController::class, 'file'])->name('projects.file');

/* ---------- Sign up, log in ----------
   Limits are per internet address and 10 minutes. The last word gives each form its own counter: without it Laravel
   counts all of them together. They are generous because offices and mobile networks share one address; wrong codes
   and wrong passwords also have a strict limit per account. */
Route::middleware('guest')->group(function () {
    Route::get('/signup', [SignupController::class, 'create'])->name('signup');
    Route::post('/signup', [SignupController::class, 'store'])->middleware('throttle:30,10,signup')->name('signup.store');
    Route::get('/verify-email', [VerifyEmailController::class, 'show'])->name('verify.show');
    Route::post('/verify-email', [VerifyEmailController::class, 'store'])->middleware('throttle:60,10,verify')->name('verify.store');
    Route::post('/verify-email/resend', [VerifyEmailController::class, 'resend'])->middleware('throttle:30,10,resend')->name('verify.resend');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::post('/auth/google', [GoogleController::class, 'store'])->middleware('throttle:60,10,google')->name('google.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:20,10,forgot')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:30,10,reset')->name('password.update');
});

/* ---------- Signed-in users ---------- */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/presence', fn () => response()->noContent())->name('presence'); // EnsureAccountIsActive records the time

    Route::middleware('role:freelancer')->prefix('profile')->name('freelancer.profile.')->group(function () {
        Route::get('/create', [FreelancerProfileController::class, 'create'])->name('create');
        Route::post('/', [FreelancerProfileController::class, 'store'])->name('store');
        Route::get('/edit', [FreelancerProfileController::class, 'edit'])->name('edit');
        Route::put('/intro', [FreelancerProfileController::class, 'updateIntro'])->name('intro');
        Route::put('/overview', [FreelancerProfileController::class, 'updateOverview'])->name('overview');
        Route::put('/skills', [FreelancerProfileController::class, 'updateSkills'])->name('skills');
        Route::post('/photo', [FreelancerProfileController::class, 'updatePhoto'])->name('photo');
        Route::delete('/photo', [FreelancerProfileController::class, 'destroyPhoto'])->name('photo.destroy');

        Route::where(['type' => implode('|', array_keys(ProfileItemController::TYPES)), 'id' => '[0-9]+'])->group(function () {
            Route::post('/items/{type}', [ProfileItemController::class, 'store'])->name('items.store');
            Route::put('/items/{type}/{id}', [ProfileItemController::class, 'update'])->name('items.update');
            Route::delete('/items/{type}/{id}', [ProfileItemController::class, 'destroy'])->name('items.destroy');
        });
    });

    Route::middleware('role:client')->group(function () {
        Route::get('/company-profile', [ClientProfileController::class, 'edit'])->name('client.profile.edit');
        Route::put('/company-profile', [ClientProfileController::class, 'update'])->name('client.profile.update');

        Route::get('/post-project', [ManageProjectController::class, 'create'])->name('post-project');
        Route::post('/projects', [ManageProjectController::class, 'store'])->middleware('throttle:20,60,post-project')->name('projects.store');
        Route::get('/projects/{project:slug}/edit', [ManageProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project:slug}', [ManageProjectController::class, 'update'])->name('projects.update');
        Route::post('/projects/{project:slug}/close', [ManageProjectController::class, 'close'])->name('projects.close');
        Route::post('/projects/{project:slug}/reopen', [ManageProjectController::class, 'reopen'])->name('projects.reopen');
    });

    Route::get('/saved', [SavedProjectController::class, 'index'])->name('saved');
    Route::middleware('role:freelancer')->group(function () {
        Route::put('/projects/{project:slug}/save', [SavedProjectController::class, 'store'])->name('projects.save');
        Route::delete('/projects/{project:slug}/save', [SavedProjectController::class, 'destroy'])->name('projects.unsave');
    });
});

/* ---------- Screens of the next modules. Each one is replaced by its real route when that module is built. ---------- */
Route::view('/find-talent', 'pages.coming-soon', ['title' => 'Find Talent'])->name('find-talent');
Route::middleware('auth')->group(function () {
    Route::view('/workspace', 'pages.coming-soon', ['title' => 'Project workspace'])->name('workspace');
    Route::view('/messages', 'pages.coming-soon', ['title' => 'Messages'])->name('messages');
    Route::view('/notifications', 'pages.coming-soon', ['title' => 'Notifications'])->name('notifications');
    Route::view('/settings', 'pages.coming-soon', ['title' => 'Settings'])->name('settings');
    Route::view('/proposals', 'pages.coming-soon', ['title' => 'Proposals & offers'])->middleware('role:freelancer')->name('proposals');
    Route::view('/projects/{slug}/proposal', 'pages.coming-soon', ['title' => 'Sending proposals'])->middleware('role:freelancer')->name('proposals.create');
});
