<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VolunteerApplicationController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/volunteer', [PublicController::class, 'volunteerForm'])->name('volunteer.form');
Route::post('/volunteer', [PublicController::class, 'submitVolunteer'])->name('volunteer.submit');
Route::get('/volunteer/thanks', [PublicController::class, 'volunteerThanks'])->name('volunteer.thanks');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Public invitation landing
Route::get('/invite/{token}', [TeamInvitationController::class, 'showPublic'])->name('invites.show');

// Guest authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Authenticated user routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profile & password
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'showPasswordForm'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::match(['post', 'patch'], '/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::match(['post', 'patch'], '/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Teams, join requests, invitations
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::patch('/teams/{team}/disband', [TeamController::class, 'disband'])->name('teams.disband');

    Route::get('/teams/{team}/join-requests', [TeamJoinRequestController::class, 'index'])->name('teams.join-requests.index');
    Route::post('/teams/{team}/join-requests', [TeamJoinRequestController::class, 'store'])->name('teams.join-requests.store');
    Route::delete('/teams/{team}/join-requests', [TeamJoinRequestController::class, 'destroy'])->name('teams.join-requests.destroy');
    Route::patch('/teams/{team}/join-requests/{joinRequest}', [TeamJoinRequestController::class, 'review'])->name('teams.join-requests.review');

    Route::delete('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::delete('/teams/{team}/members/{user}', [TeamController::class, 'removeMember'])->name('teams.members.remove');
    Route::patch('/teams/{team}/captain', [TeamController::class, 'transferCaptain'])->name('teams.captain.transfer');

    Route::get('/teams/{team}/invitations', [TeamInvitationController::class, 'index'])->name('teams.invitations.index');
    Route::post('/teams/{team}/invitations', [TeamInvitationController::class, 'store'])->name('teams.invitations.store');
    Route::delete('/teams/{team}/invitations/{invitation}', [TeamInvitationController::class, 'destroy'])->name('teams.invitations.destroy');

    Route::post('/invite/{token}/accept', [TeamInvitationController::class, 'accept'])->name('invites.accept');

    // Team event registration
    Route::post('/events/{event}/registrations', [EventRegistrationController::class, 'store'])->name('events.registrations.store');
    Route::delete('/events/{event}/registrations', [EventRegistrationController::class, 'destroy'])->name('events.registrations.destroy');
});

// Admin-only routes (declared before /events/{event} wildcard!)
Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::patch('/events/{event}/status', [EventController::class, 'changeStatus'])->name('events.status');
    Route::delete('/events/{event}/registrations/{registration}', [EventRegistrationController::class, 'exclude'])->name('events.registrations.exclude');
    Route::put('/events/{event}/attendance', [EventController::class, 'storeAttendance'])->name('events.attendance.store');

    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/export.csv', [UserManagementController::class, 'exportCsv'])->name('users.export');
    Route::patch('/users/{user}/block', [UserManagementController::class, 'block'])->name('users.block');
    Route::patch('/users/{user}/unblock', [UserManagementController::class, 'unblock'])->name('users.unblock');

    Route::get('/applications', [VolunteerApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [VolunteerApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{application}/approve', [VolunteerApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [VolunteerApplicationController::class, 'reject'])->name('applications.reject');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/events/{event}.csv', [ReportController::class, 'exportEventCsv'])->name('reports.events.csv');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
});

// Public Events Catalog & Detail (wildcard after /events/new!)
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

// Public Teams Directory
Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
