<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginCodeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SignupController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractFileController;
use App\Http\Controllers\ContractReportController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ManageProjectController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\MyServiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\Profile\ClientProfileController;
use App\Http\Controllers\Profile\FreelancerProfileController;
use App\Http\Controllers\Profile\ProfileItemController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectProposalController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\SavedProjectController;
use App\Http\Controllers\SavedTalentController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ServiceOrderController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TalentController;
use App\Http\Controllers\UndertakingController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::pattern('milestone', '[0-9]+');

/* ---------- Public pages ---------- */
Route::get('/', HomeController::class)->name('home');
Route::view('/how-it-works', 'pages.guide')->name('guide');
Route::view('/contact', 'pages.contact')->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,10,contact')->name('contact.store');
Route::view('/faq', 'pages.faq')->name('faq');
Route::view('/privacy', 'pages.privacy')->name('privacy');
Route::view('/terms', 'pages.terms')->name('terms');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/locations/{country}/cities', [LocationController::class, 'cities'])->name('locations.cities');
Route::get('/freelancers/{slug}', [PublicProfileController::class, 'freelancer'])->name('freelancers.show');
Route::get('/freelancers/{slug}/portfolio/{id}', [PublicProfileController::class, 'portfolio'])->whereNumber('id')->name('freelancers.portfolio');
Route::get('/clients/{slug}', [PublicProfileController::class, 'client'])->name('clients.show');
Route::get('/certificates/{certification}', [ProfileItemController::class, 'certificate'])->name('certificates.show');
Route::get('/find-work', [ProjectController::class, 'index'])->name('find-work');
Route::get('/projects/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('/project-files/{attachment}', [ProjectController::class, 'file'])->name('projects.file');
Route::get('/proposal-files/{attachment}', [ProposalController::class, 'file'])->name('proposals.file');
Route::get('/workspace-files/{id}', [ContractFileController::class, 'download'])->name('contracts.file');
Route::get('/report-files/{id}', [ContractReportController::class, 'download'])->name('reports.file');
Route::get('/find-talent', [TalentController::class, 'index'])->name('find-talent');
Route::get('/services', [ServiceController::class, 'index'])->name('services');
Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');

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
    Route::get('/login/code', [LoginCodeController::class, 'show'])->name('login.code');
    Route::post('/login/code', [LoginCodeController::class, 'store'])->middleware('throttle:60,10,login-code')->name('login.code.store');
    Route::post('/login/code/resend', [LoginCodeController::class, 'resend'])->middleware('throttle:30,10,login-code-resend')->name('login.code.resend');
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
        Route::put('/settings', [FreelancerProfileController::class, 'updateSettings'])->name('settings');
        Route::put('/video', [FreelancerProfileController::class, 'updateVideo'])->middleware('throttle:20,10,profile-video')->name('video');
        Route::put('/links', [FreelancerProfileController::class, 'updateLinks'])->name('links');
        Route::get('/portfolio/create', [ProfileItemController::class, 'portfolioEditor'])->name('portfolio.create');
        Route::get('/portfolio/{id}/edit', [ProfileItemController::class, 'portfolioEditor'])->whereNumber('id')->name('portfolio.edit');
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

        Route::put('/freelancers/{slug}/save', [SavedTalentController::class, 'store'])->name('talent.save');
        Route::delete('/freelancers/{slug}/save', [SavedTalentController::class, 'destroy'])->name('talent.unsave');
        Route::post('/freelancers/{slug}/invite', [InvitationController::class, 'store'])->middleware('throttle:60,60,invite')->name('talent.invite');

        Route::get('/services/{slug}/order', [ServiceOrderController::class, 'create'])->name('services.order');
        Route::post('/services/{slug}/order', [ServiceOrderController::class, 'store'])->middleware('throttle:20,60,service-order')->name('services.order.store');
        Route::post('/projects/{project:slug}/open', [ServiceOrderController::class, 'open'])->name('projects.open');

        Route::get('/projects/{project:slug}/proposals', [ProjectProposalController::class, 'index'])->name('projects.proposals');
        Route::post('/proposals/{id}/shortlist', [ProjectProposalController::class, 'shortlist'])->name('proposals.shortlist');
        Route::post('/proposals/{id}/archive', [ProjectProposalController::class, 'archive'])->name('proposals.archive');
        Route::post('/proposals/{id}/accept', [ProjectProposalController::class, 'accept'])->middleware('throttle:30,60,proposal-accept')->name('proposals.accept');
        Route::post('/proposals/{id}/ask-identity', [ProjectProposalController::class, 'askIdentity'])->middleware('throttle:20,60,ask-identity')->name('proposals.ask-identity');
        Route::post('/offers/{id}/withdraw', [OfferController::class, 'withdraw'])->name('offers.withdraw'); // offers sent before bids were accepted directly
        Route::post('/workspace/{id}/milestones/{milestone}/approve', [MilestoneController::class, 'approve'])->name('milestones.approve');
        Route::post('/workspace/{id}/milestones/{milestone}/changes', [MilestoneController::class, 'changes'])->name('milestones.changes');
    });

    Route::get('/saved', [SavedProjectController::class, 'index'])->name('saved');
    Route::middleware('role:freelancer')->group(function () {
        Route::put('/projects/{project:slug}/save', [SavedProjectController::class, 'store'])->name('projects.save');
        Route::delete('/projects/{project:slug}/save', [SavedProjectController::class, 'destroy'])->name('projects.unsave');

        Route::get('/my-services', [MyServiceController::class, 'index'])->name('my-services');
        Route::get('/my-services/create', [MyServiceController::class, 'create'])->name('my-services.create');
        Route::post('/my-services', [MyServiceController::class, 'store'])->middleware('throttle:30,60,service')->name('my-services.store');
        Route::get('/my-services/{id}/edit', [MyServiceController::class, 'edit'])->name('my-services.edit');
        Route::put('/my-services/{id}', [MyServiceController::class, 'update'])->middleware('throttle:60,60,service-edit')->name('my-services.update');
        Route::post('/my-services/{id}/toggle', [MyServiceController::class, 'toggle'])->name('my-services.toggle');
        Route::delete('/my-services/{id}', [MyServiceController::class, 'destroy'])->name('my-services.destroy');

        Route::get('/proposals', [ProposalController::class, 'index'])->name('proposals');
        Route::get('/projects/{project:slug}/proposal', [ProposalController::class, 'create'])->name('proposals.create');
        Route::post('/projects/{project:slug}/proposal', [ProposalController::class, 'store'])->middleware('throttle:30,60,proposal')->name('proposals.store');
        Route::get('/proposals/{id}', [ProposalController::class, 'show'])->name('proposals.show');
        Route::get('/proposals/{id}/edit', [ProposalController::class, 'edit'])->name('proposals.edit');
        Route::put('/proposals/{id}', [ProposalController::class, 'update'])->middleware('throttle:30,60,proposal-terms')->name('proposals.update');
        Route::post('/proposals/{id}/withdraw', [ProposalController::class, 'withdraw'])->name('proposals.withdraw');
        Route::post('/invitations/{id}/decline', [InvitationController::class, 'decline'])->name('invitations.decline');
        Route::post('/offers/{id}/accept', [OfferController::class, 'accept'])->name('offers.accept');
        Route::post('/offers/{id}/decline', [OfferController::class, 'decline'])->name('offers.decline');
        Route::post('/workspace/{id}/milestones/{milestone}/submit', [MilestoneController::class, 'submit'])->middleware('throttle:30,60,milestone-submit')->name('milestones.submit');
    });

    // Both sides of an offer or a contract (offers: those sent before bids were accepted directly)
    Route::get('/offers/{id}', [OfferController::class, 'show'])->name('offers.show');
    Route::get('/workspace', [ContractController::class, 'index'])->name('workspace');
    Route::get('/workspace/{id}', [ContractController::class, 'show'])->name('contracts.show');
    Route::post('/workspace/{id}/files', [ContractFileController::class, 'store'])->middleware('throttle:30,60,contract-files')->name('contracts.files.store');
    Route::post('/workspace/{id}/end', [ContractController::class, 'end'])->name('contracts.end');
    Route::post('/workspace/{id}/review', [ContractController::class, 'review'])->name('contracts.review');
    Route::get('/workspace/{id}/undertaking', [UndertakingController::class, 'show'])->name('contracts.undertaking');
    Route::post('/workspace/{id}/undertaking', [UndertakingController::class, 'store'])->middleware('throttle:20,60,undertaking')->name('contracts.undertaking.store');
    Route::post('/workspace/{id}/report', [ContractReportController::class, 'store'])->middleware('throttle:10,60,contract-report')->name('contracts.report');

    Route::get('/messages', [ConversationController::class, 'index'])->name('messages');
    Route::get('/messages/{id}', [ConversationController::class, 'show'])->name('messages.show');
    Route::post('/messages/{id}', [ConversationController::class, 'store'])->middleware('throttle:300,10,message')->name('messages.store');
    Route::get('/messages/{id}/updates', [ConversationController::class, 'updates'])->middleware('throttle:900,10,message-updates')->name('messages.updates');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');

    Route::get('/identity', [IdentityController::class, 'show'])->name('identity');
    Route::post('/identity', [IdentityController::class, 'store'])->middleware('throttle:20,60,identity')->name('identity.store');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::put('/settings/account', [SettingsController::class, 'updateAccount'])->name('settings.account');
    Route::post('/settings/email', [SettingsController::class, 'requestEmail'])->middleware('throttle:10,60,email-change')->name('settings.email');
    Route::post('/settings/email/confirm', [SettingsController::class, 'confirmEmail'])->middleware('throttle:30,10,email-confirm')->name('settings.email.confirm');
    Route::delete('/settings/email', [SettingsController::class, 'cancelEmail'])->name('settings.email.cancel');
    Route::put('/settings/emails', [SettingsController::class, 'updateEmails'])->name('settings.emails');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->middleware('throttle:20,10,password-change')->name('settings.password');
    Route::put('/settings/two-step', [SettingsController::class, 'updateTwoStep'])->middleware('throttle:20,10,two-step')->name('settings.two-step');
});
