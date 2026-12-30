<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BoardListController;
use App\Http\Controllers\CardAttachmentController;
use App\Http\Controllers\CardCommentController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\ChecklistItemController;
use App\Http\Controllers\DataPortabilityController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UploadLimitRequestController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/ads.php';

// Guest Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth')->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth')->name('register.store');

    Route::get('/verify-otp', [OtpController::class, 'show'])->name('otp.show');
    Route::post('/verify-otp', [OtpController::class, 'verify'])->middleware('throttle:auth')->name('otp.verify');
    Route::post('/verify-otp/resend', [OtpController::class, 'resend'])->middleware('throttle:auth')->name('otp.resend');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetOtp'])->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:auth')->name('password.update');
    Route::post('/forgot-password/resend', [PasswordResetController::class, 'resend'])->middleware('throttle:auth')->name('password.resend');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:auth')->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:auth')->name('auth.google.callback');

    Route::get('/invitations/{token}', [InvitationController::class, 'showAccept'])->name('invitations.accept.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'accept'])->middleware('throttle:auth')->name('invitations.accept.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Signed One-Click Approval Routes (from .env notification emails)
Route::middleware('signed')->prefix('approvals')->group(function (): void {
    Route::get('/admin/{user}', [ApprovalController::class, 'approveAdmin'])->name('approvals.admin.approve');
    Route::get('/upload-limit/{user}/{limitMb}', [ApprovalController::class, 'approveUploadLimit'])
        ->whereNumber('limitMb')
        ->name('approvals.upload-limit.approve');
});

// Authenticated gTask Workspace Routes
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/', [BoardController::class, 'index'])->name('home');

    Route::prefix('api')->middleware(['approved', 'throttle:api'])->group(function (): void {
        Route::get('/bootstrap', [BoardController::class, 'bootstrap'])->name('api.bootstrap');
        Route::post('/session/switch-user', [BoardController::class, 'switchUser'])->name('api.session.switch');
        Route::post('/session/exit-preview', [BoardController::class, 'exitPreview'])->name('api.session.exit-preview');

        // Workspaces
        Route::post('/workspaces', [WorkspaceController::class, 'store'])->name('api.workspaces.store');
        Route::put('/workspaces/{workspace}', [WorkspaceController::class, 'update'])->name('api.workspaces.update');
        Route::delete('/workspaces/{workspace}', [WorkspaceController::class, 'destroy'])->name('api.workspaces.destroy');

        // Board Lists
        Route::post('/workspaces/{workspace}/lists', [BoardListController::class, 'store'])->name('api.lists.store');
        Route::post('/workspaces/{workspace}/lists/reorder', [BoardListController::class, 'reorder'])->name('api.lists.reorder');
        Route::put('/lists/{boardList}', [BoardListController::class, 'update'])->name('api.lists.update');
        Route::delete('/lists/{boardList}', [BoardListController::class, 'destroy'])->name('api.lists.destroy');

        // Cards
        Route::post('/cards', [CardController::class, 'store'])->name('api.cards.store');
        Route::put('/cards/{card}', [CardController::class, 'update'])->name('api.cards.update');
        Route::patch('/cards/{card}/move', [CardController::class, 'move'])->name('api.cards.move');
        Route::delete('/cards/{card}', [CardController::class, 'destroy'])->name('api.cards.destroy');

        // Checklist Items
        Route::post('/cards/{card}/checklists', [ChecklistItemController::class, 'store'])->name('api.checklists.store');
        Route::patch('/checklists/{checklistItem}', [ChecklistItemController::class, 'update'])->name('api.checklists.update');
        Route::delete('/checklists/{checklistItem}', [ChecklistItemController::class, 'destroy'])->name('api.checklists.destroy');

        // Card Attachments
        Route::post('/cards/{card}/attachments', [CardAttachmentController::class, 'store'])->name('api.attachments.store');
        Route::get('/attachments/{attachment}/download', [CardAttachmentController::class, 'show'])->name('api.attachments.show');
        Route::delete('/attachments/{attachment}', [CardAttachmentController::class, 'destroy'])->name('api.attachments.destroy');
        Route::post('/upload-limit/request', [UploadLimitRequestController::class, 'store'])->name('api.upload-limit.request');

        // Card Comments
        Route::post('/cards/{card}/comments', [CardCommentController::class, 'store'])->name('api.comments.store');
        Route::delete('/comments/{comment}', [CardCommentController::class, 'destroy'])->name('api.comments.destroy');

        // Team & RBAC
        Route::post('/users', [TeamController::class, 'store'])->name('api.users.store');
        Route::patch('/users/{user}/role', [TeamController::class, 'updateRole'])->name('api.users.role');
        Route::patch('/users/{user}/workspaces', [TeamController::class, 'updateWorkspaces'])->name('api.users.workspaces');
        Route::patch('/users/{user}/status', [TeamController::class, 'toggleStatus'])->name('api.users.status');

        // Invitations
        Route::post('/invitations', [InvitationController::class, 'store'])->name('api.invitations.store');
        Route::post('/invitations/{invitation}/resend', [InvitationController::class, 'resend'])->name('api.invitations.resend');
        Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('api.invitations.destroy');

        // Export / Import / Demo Reset
        Route::get('/export', [DataPortabilityController::class, 'export'])->name('api.export');
        Route::post('/import', [DataPortabilityController::class, 'import'])->name('api.import');
        Route::post('/reset-demo', [DataPortabilityController::class, 'resetDemo'])->name('api.reset-demo');

        // Platform Governance (ACCOUNT_APPROVAL_EMAIL / UPLOAD_LIMIT_REQUEST_EMAIL operator only)
        Route::prefix('governance')->middleware('platform.operator')->group(function (): void {
            Route::get('/', [GovernanceController::class, 'index'])->name('api.governance.index');
            Route::post('/accounts/{user}/approve', [GovernanceController::class, 'approveAccount'])->name('api.governance.accounts.approve');
            Route::post('/accounts/{user}/reject', [GovernanceController::class, 'rejectAccount'])->name('api.governance.accounts.reject');
            Route::post('/limit-requests/{limitRequest}/approve', [GovernanceController::class, 'approveLimitRequest'])->name('api.governance.limit-requests.approve');
            Route::post('/limit-requests/{limitRequest}/reject', [GovernanceController::class, 'rejectLimitRequest'])->name('api.governance.limit-requests.reject');
            Route::patch('/clients/{user}/upload-limit', [GovernanceController::class, 'updateClientLimit'])->name('api.governance.clients.upload-limit');
        });
    });
});
