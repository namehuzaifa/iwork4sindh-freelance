<?php

/* Every route here is served under /admin and named admin.* (see bootstrap/app.php). */

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BidController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CodeController;
use App\Http\Controllers\Admin\ContractController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EarningController;
use App\Http\Controllers\Admin\IdentityController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PeopleController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\TwoStepController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/login/code', [TwoStepController::class, 'show'])->name('login.code');
    Route::post('/login/code', [TwoStepController::class, 'store'])->middleware('throttle:30,10,admin-login-code')->name('login.code.store');
    Route::post('/login/code/resend', [TwoStepController::class, 'resend'])->middleware('throttle:10,10,admin-login-code-resend')->name('login.code.resend');
});

Route::middleware(['auth:admin', 'admin.active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/search', SearchController::class)->name('search');

    Route::get('/freelancers', [PeopleController::class, 'freelancers'])->name('freelancers');
    Route::get('/clients', [PeopleController::class, 'clients'])->name('clients');
    Route::get('/people/{role}/export', [PeopleController::class, 'export'])->whereIn('role', ['freelancers', 'clients'])->middleware('admin.active:super')->name('people.export');

    Route::redirect('/users', '/admin/freelancers')->name('users.old'); // was one list of all accounts
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/reactivate', [UserController::class, 'reactivate'])->name('users.reactivate');
    Route::post('/users/{user}/verify-email', [UserController::class, 'verifyEmail'])->name('users.verify-email');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::post('/projects/{project}/remove', [ProjectController::class, 'remove'])->name('projects.remove');
    Route::post('/projects/{project}/restore', [ProjectController::class, 'restore'])->name('projects.restore');
    Route::post('/projects/{project}/feature', [ProjectController::class, 'feature'])->name('projects.feature');

    Route::get('/bids', [BidController::class, 'index'])->name('bids.index');
    Route::get('/bids/{bid}', [BidController::class, 'show'])->name('bids.show');

    Route::get('/earnings', [EarningController::class, 'index'])->name('earnings');
    Route::get('/earnings/export', [EarningController::class, 'export'])->middleware('admin.active:super')->name('earnings.export');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/export', [PaymentController::class, 'export'])->middleware('admin.active:super')->name('payments.export');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::post('/services/{service}/remove', [ServiceController::class, 'remove'])->name('services.remove');
    Route::post('/services/{service}/restore', [ServiceController::class, 'restore'])->name('services.restore');

    Route::get('/contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::get('/contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
    Route::get('/contracts/{contract}/undertaking', [ContractController::class, 'undertaking'])->name('contracts.undertaking');
    Route::get('/contracts/{contract}/messages', [ContractController::class, 'messages'])->middleware('admin.active:super')->name('contracts.messages');
    Route::post('/contracts/{contract}/cancel', [ContractController::class, 'cancel'])->name('contracts.cancel');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::put('/reports/{report}', [ReportController::class, 'update'])->name('reports.update');

    Route::middleware('admin.active:identity')->prefix('identity')->name('identity.')->group(function () {
        Route::get('/', [IdentityController::class, 'index'])->name('index');
        Route::get('/{check}', [IdentityController::class, 'show'])->name('show');
        Route::get('/{check}/{kind}', [IdentityController::class, 'picture'])->whereIn('kind', ['front', 'back', 'selfie'])->name('picture');
        Route::post('/{check}/approve', [IdentityController::class, 'approve'])->name('approve');
        Route::post('/{check}/reject', [IdentityController::class, 'reject'])->name('reject');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');

    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/hide', [ReviewController::class, 'hide'])->name('reviews.hide');
    Route::post('/reviews/{review}/restore', [ReviewController::class, 'restore'])->name('reviews.restore');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/skills', [SkillController::class, 'index'])->name('skills.index');
    Route::post('/skills', [SkillController::class, 'store'])->name('skills.store');
    Route::put('/skills/{skill}', [SkillController::class, 'update'])->name('skills.update');
    Route::post('/skills/{skill}/merge', [SkillController::class, 'merge'])->name('skills.merge');
    Route::delete('/skills/{skill}', [SkillController::class, 'destroy'])->name('skills.destroy');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
    Route::put('/messages/{message}', [MessageController::class, 'update'])->name('messages.update');

    Route::get('/account', [AccountController::class, 'edit'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::post('/account/two-step', [TwoStepController::class, 'setup'])->middleware('throttle:10,10,admin-two-step')->name('account.two-step');
    Route::post('/account/two-step/confirm', [TwoStepController::class, 'confirm'])->middleware('throttle:30,10,admin-two-step-confirm')->name('account.two-step.confirm');

    Route::middleware('admin.active:super')->group(function () {
        Route::get('/admins', [AdminController::class, 'index'])->name('admins.index');
        Route::post('/admins', [AdminController::class, 'store'])->name('admins.store');
        Route::put('/admins/{admin}', [AdminController::class, 'update'])->name('admins.update');
        Route::post('/admins/{admin}/reset-password', [AdminController::class, 'resetPassword'])->name('admins.reset-password');
        Route::get('/activity', [ActivityController::class, 'index'])->name('activity');

        Route::get('/settings/{group?}', [SettingsController::class, 'edit'])->name('settings');
        Route::put('/settings/{group}', [SettingsController::class, 'update'])->name('settings.update');
        Route::delete('/settings/{group}', [SettingsController::class, 'reset'])->name('settings.reset');
        Route::get('/seo', [SeoController::class, 'edit'])->name('seo');
        Route::put('/seo', [SeoController::class, 'update'])->name('seo.update');
        Route::get('/code', [CodeController::class, 'edit'])->name('code');
        Route::put('/code', [CodeController::class, 'update'])->middleware('throttle:20,10,admin-code')->name('code.update');
    });
});
