<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GmailOAuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect('/'.Auth::user()->role) : redirect('/login');
});

// Sign in
Route::redirect('/login', '/login/student')->name('login');
Route::get('/login/{role}', [AuthController::class, 'showLogin'])
    ->whereIn('role', ['student', 'coordinator', 'supervisor']);
Route::post('/login/{role}', [AuthController::class, 'login'])
    ->whereIn('role', ['student', 'coordinator', 'supervisor'])
    ->name('login.role');

// Register
Route::get('/register', [AuthController::class, 'showRegisterSelect']);
Route::get('/register/{role}', [AuthController::class, 'showRegister'])
    ->whereIn('role', ['student', 'coordinator', 'supervisor']);
Route::post('/register/{role}', [AuthController::class, 'register'])
    ->whereIn('role', ['student', 'coordinator', 'supervisor'])
    ->name('register.role');

// Forgot / reset password
Route::get('/forgot-password', [PasswordController::class, 'showForgot']);
Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordController::class, 'showReset'])->name('password.reset');
Route::post('/reset-password', [PasswordController::class, 'reset'])->name('password.update');

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Role pages (sign-in required; PageController blocks other roles)
Route::middleware('auth')->group(function () {
    Route::get('/auth/google/redirect', [GmailOAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GmailOAuthController::class, 'callback'])->name('google.callback');
    Route::get('/student', [PageController::class, 'student'])->name('student.dashboard');
    Route::get('/student/time-logs', [PageController::class, 'student'])->name('student.time-logs');
    Route::get('/student/journal', [PageController::class, 'student'])->name('student.journal');
    Route::get('/student/documents', [PageController::class, 'student'])->name('student.documents');
    Route::get('/student/profile', [PageController::class, 'editProfile'])->name('student.profile');
    Route::get('/student/messages', [PageController::class, 'student'])->name('student.messages');
    Route::get('/coordinator', [PageController::class, 'coordinator']);
    Route::get('/coordinator/students', [PageController::class, 'coordinator'])->name('coordinator.students');
    Route::get('/coordinator/classes/{coordinatorClass}', [PageController::class, 'showCoordinatorClass'])->name('coordinator.classes.show');
    Route::get('/coordinator/classes/{coordinatorClass}/edit', [PageController::class, 'editCoordinatorClass'])->name('coordinator.classes.edit');
    Route::put('/coordinator/classes/{coordinatorClass}', [WorkflowController::class, 'updateCoordinatorClass'])->name('coordinator.classes.update');
    Route::post('/coordinator/classes/{coordinatorClass}/students', [WorkflowController::class, 'assignCoordinatorClassStudent'])->name('coordinator.classes.students.store');
    Route::delete('/coordinator/classes/{coordinatorClass}', [WorkflowController::class, 'destroyCoordinatorClass'])->name('coordinator.classes.destroy');
    Route::post('/coordinator/classes/{coordinatorClass}/schedules', [WorkflowController::class, 'storeCoordinatorClassSchedule'])->name('coordinator.classes.schedules.store');
    Route::put('/coordinator/classes/{coordinatorClass}/schedules/{classSchedule}', [WorkflowController::class, 'updateCoordinatorClassSchedule'])->name('coordinator.classes.schedules.update');
    Route::delete('/coordinator/classes/{coordinatorClass}/schedules/{classSchedule}', [WorkflowController::class, 'destroyCoordinatorClassSchedule'])->name('coordinator.classes.schedules.destroy');
    Route::get('/coordinator/required-hours', [PageController::class, 'coordinator'])->name('coordinator.required-hours');
    Route::get('/coordinator/document-review', [PageController::class, 'coordinator'])->name('coordinator.document-review');
    Route::get('/coordinator/ojt-report', [PageController::class, 'coordinator'])->name('coordinator.ojt-report');
    Route::get('/coordinator/profile', [PageController::class, 'editProfile'])->name('coordinator.profile');
    Route::get('/coordinator/messages', [PageController::class, 'coordinator'])->name('coordinator.messages');
    Route::get('/supervisor', [PageController::class, 'supervisor']);
    Route::get('/supervisor/approvals', [PageController::class, 'supervisor'])->name('supervisor.approvals');
    Route::get('/supervisor/company', [PageController::class, 'supervisor'])->name('supervisor.company');
    Route::get('/supervisor/profile', [PageController::class, 'editProfile'])->name('supervisor.profile');
    Route::get('/supervisor/messages', [PageController::class, 'supervisor'])->name('supervisor.messages');
    Route::get('/admin', [PageController::class, 'admin']);
    Route::get('/profile', [PageController::class, 'editProfile'])->name('profile.edit');
    Route::patch('/profile', [PageController::class, 'updateProfile'])->name('profile.update');

    Route::post('/placements', [WorkflowController::class, 'storePlacement'])->name('placements.store');
    Route::post('/coordinator/classes', [WorkflowController::class, 'storeCoordinatorClass'])->name('coordinator-classes.store');
    Route::post('/time-logs', [WorkflowController::class, 'storeTimeLog'])->name('time-logs.store');
    Route::post('/student/schedule-notes', [WorkflowController::class, 'storeScheduleNote'])->name('student.schedule-notes.store');
    Route::patch('/time-logs/{timeLog}', [WorkflowController::class, 'reviewTimeLog'])->name('time-logs.review');
    Route::get('/time-logs/{timeLog}/evidence', [WorkflowController::class, 'downloadTimeLogEvidence'])->name('time-logs.evidence');
    Route::post('/documents', [WorkflowController::class, 'storeDocument'])->name('documents.store');
    Route::get('/documents/{document}', [WorkflowController::class, 'downloadDocument'])->name('documents.download');
    Route::get('/documents/{document}/preview', [WorkflowController::class, 'previewDocument'])->name('documents.preview');
    Route::patch('/documents/{document}', [WorkflowController::class, 'reviewDocument'])->name('documents.review');
    Route::post('/journals', [WorkflowController::class, 'storeJournal'])->name('journals.store');
    Route::get('/journals/{journal}/picture', [WorkflowController::class, 'previewJournalPicture'])->name('journals.picture');
    Route::patch('/journals/{journal}', [WorkflowController::class, 'reviewJournal'])->name('journals.review');
    Route::post('/messages', [WorkflowController::class, 'storeMessage'])->name('messages.store');
    Route::get('/messages/{message}/attachment', [WorkflowController::class, 'downloadMessageAttachment'])->name('messages.attachment');
    Route::post('/messages/{message}/reactions', [WorkflowController::class, 'toggleMessageReaction'])->name('messages.reactions.toggle');
    Route::post('/messages/presence', [WorkflowController::class, 'updateMessagePresence'])->middleware('throttle:30,1')->name('messages.presence');
});

Route::get('/ping', fn () => 'It works');
