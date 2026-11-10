<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductMasterController;
use App\Http\Controllers\ChecklistConfigController;
use App\Http\Controllers\ChecklistCategoryController;
use App\Http\Controllers\ChecklistQuestionController;
use App\Http\Controllers\BatchFormController;
use App\Http\Controllers\BatchRepositoryController;
use App\Http\Controllers\TaskApprovalController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SopConfigController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email')->middleware('throttle:10,1');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store')->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::post('/password/change', [PasswordChangeController::class, 'update'])->name('password.change.update');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // User Management (System Administrator only)
    Route::middleware('role:System Administrator,Super Admin')->group(function () {
        Route::get('/user-management', [UserManagementController::class, 'index'])->name('user-management.index');
        Route::get('/user-management/create', [UserManagementController::class, 'create'])->name('user-management.create');
        Route::post('/user-management', [UserManagementController::class, 'store'])->name('user-management.store');
        Route::get('/user-management/{user}/edit', [UserManagementController::class, 'edit'])->name('user-management.edit');
        Route::put('/user-management/{user}', [UserManagementController::class, 'update'])->name('user-management.update');
        Route::delete('/user-management/{user}', [UserManagementController::class, 'destroy'])->name('user-management.destroy');
        Route::post('/user-management/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('user-management.reset-password');
        Route::post('/user-management/{user}/unlock', [UserManagementController::class, 'unlock'])->name('user-management.unlock');
    });

    // SOP Configuration & Master Data (Supervisor, System Administrator, Super Admin)
    Route::middleware('role:Supervisor,System Administrator,Super Admin')->group(function () {
        // SOP Configuration
        Route::get('/sop-config', [SopConfigController::class, 'index'])->name('sop-config.index');
        Route::put('/sop-config', [SopConfigController::class, 'update'])->name('sop-config.update');

        // Master Data (Product Master & Checklist Config)
        Route::get('/product-master', [ProductMasterController::class, 'index'])->name('product-master.index');
        Route::get('/product-master/create', [ProductMasterController::class, 'create'])->name('product-master.create');
        Route::post('/product-master', [ProductMasterController::class, 'store'])->name('product-master.store');
        Route::get('/product-master/{product}/edit', [ProductMasterController::class, 'edit'])->name('product-master.edit');
        Route::put('/product-master/{product}', [ProductMasterController::class, 'update'])->name('product-master.update');
        Route::delete('/product-master/{product}', [ProductMasterController::class, 'destroy'])->name('product-master.destroy');

        Route::get('/checklist-config/{line?}/{category?}', [ChecklistConfigController::class, 'index'])->name('checklist-config.index');
        Route::post('/checklist-categories', [ChecklistCategoryController::class, 'store'])->name('checklist-categories.store');
        Route::put('/checklist-categories/{category}', [ChecklistCategoryController::class, 'update'])->name('checklist-categories.update');
        Route::delete('/checklist-categories/{category}', [ChecklistCategoryController::class, 'destroy'])->name('checklist-categories.destroy');

        Route::post('/checklist-categories/{category}/questions', [ChecklistQuestionController::class, 'store'])->name('checklist-questions.store');
        Route::put('/checklist-questions/{question}', [ChecklistQuestionController::class, 'update'])->name('checklist-questions.update');
        Route::delete('/checklist-questions/{question}', [ChecklistQuestionController::class, 'destroy'])->name('checklist-questions.destroy');
        Route::patch('/checklist-questions/{question}/toggle-status', [ChecklistQuestionController::class, 'toggleStatus'])->name('checklist-questions.toggle-status');
    });

    // Batch Form Creation & Edit (Admin, Supervisor for revision, & System Administrator)
    Route::middleware('role:Admin,Supervisor,System Administrator,Super Admin')->group(function () {
        Route::get('/batch-form/create/{line?}', [BatchFormController::class, 'create'])->name('batch-form.create');
        Route::post('/batch-form', [BatchFormController::class, 'store'])->name('batch-form.store');
        Route::get('/batch-form/{batch}/edit', [BatchFormController::class, 'edit'])->name('batch-form.edit');
        Route::put('/batch-form/{batch}', [BatchFormController::class, 'update'])->name('batch-form.update');
    });

    // Batch Repository
    Route::get('/batch-repository', [BatchRepositoryController::class, 'index'])->name('batch-repository.index');
    Route::get('/batch-repository/export/excel', [BatchRepositoryController::class, 'exportExcel'])->name('batch-repository.export-excel');
    Route::get('/batch-repository/export/pdf', [BatchRepositoryController::class, 'exportPdf'])->name('batch-repository.export-pdf');
    Route::get('/batch-repository/{batch}', [BatchRepositoryController::class, 'show'])->name('batch-repository.show');
    Route::get('/batch-repository/{batch}/pdf', [BatchRepositoryController::class, 'pdf'])->name('batch-repository.pdf');
    Route::get('/batch-repository/{batch}/pdf/download', [BatchRepositoryController::class, 'pdfDownload'])->name('batch-repository.pdf-download');
    Route::post('/batch-repository/{batch}/reopen', [BatchRepositoryController::class, 'reopen'])
        ->name('batch-repository.reopen')
        ->middleware('role:Manager,System Administrator,Super Admin');

    // Task Approval (Supervisor, Manager & System Administrator only)
    Route::middleware('role:Supervisor,Manager,System Administrator,Super Admin')->group(function () {
        Route::get('/task-approval', [TaskApprovalController::class, 'index'])->name('task-approval.index');
        Route::post('/task-approval/{batch}/approve', [TaskApprovalController::class, 'approve'])->name('task-approval.approve');
        Route::post('/task-approval/{batch}/return', [TaskApprovalController::class, 'return'])->name('task-approval.return');
        Route::post('/task-approval/{batch}/reject', [TaskApprovalController::class, 'reject'])->name('task-approval.reject');
    });

    // Audit Trail: Admin can view only; Export is restricted to SPV, Manager, and System Administrator / Super Admin
    Route::middleware('role:Admin,Supervisor,Manager,System Administrator,Super Admin')->group(function () {
        Route::get('/audit-trail', [AuditTrailController::class, 'index'])
            ->name('audit-trail.index');
    });

    Route::middleware('role:Supervisor,Manager,System Administrator,Super Admin')->group(function () {
        Route::get('/audit-trail/export/excel', [AuditTrailController::class, 'exportExcel'])
            ->name('audit-trail.export-excel');
        Route::get('/audit-trail/export/pdf', [AuditTrailController::class, 'exportPdf'])
            ->name('audit-trail.export-pdf');
    });
    // Notifications (dipanggil AJAX dari bell icon)
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
});

Route::get('/', function () {
    return redirect()->route('login');
});
