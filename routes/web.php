<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Landing Page
Route::get('/', function () {
    return response()
        ->view('landing')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->name('home');

// Quick Report QR Scan
Route::get('/q/{code}', [\App\Http\Controllers\QrCodeController::class, 'handle'])->name('qr.scan');

// Contact Form
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'submit'])->name('contact.submit');

// Static Pages
Route::get('/privacy', [\App\Http\Controllers\PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [\App\Http\Controllers\PageController::class, 'terms'])->name('terms');
Route::get('/about', [\App\Http\Controllers\PageController::class, 'about'])->name('about');
Route::get('/blog', [\App\Http\Controllers\PageController::class, 'blog'])->name('blog');

// Legacy URL redirects (301) - old school-era URLs -> new tenant URLs
Route::redirect('/school/profile', '/tenant/profile', 301);
Route::redirect('/admin/schools', '/admin/tenants', 301);
Route::redirect('/admin/schools/{school}', '/admin/tenants/{school}', 301);
Route::redirect('/dashboard/admin-sekolah', '/dashboard/admin-tenant', 301);
Route::redirect('/dashboard/manajemen-sekolah', '/dashboard/admin-tenant', 301);
Route::redirect('/dashboard/staf-kesiswaan', '/dashboard/staff-tenant', 301);
Route::redirect('/dashboard/guru', '/dashboard/mahasiswa', 301);
Route::redirect('/dashboard/siswa', '/dashboard/mahasiswa', 301);

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [\App\Http\Controllers\TenantController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [\App\Http\Controllers\TenantController::class, 'register'])->name('register.store');

    // Self-Registration with Join Code
    Route::get('/register/join', [\App\Http\Controllers\JoinTenantController::class, 'showRegistrationForm'])->name('register.join');
    Route::post('/register/join', [\App\Http\Controllers\JoinTenantController::class, 'register']);

    // Password Reset Routes
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});


Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Pending Approval Notice (for authenticated but unapproved users)
Route::get('/pending-approval', function () {
    return view('auth.pending-approval');
})->name('approval.notice')->middleware('auth');


// API Routes (Authenticated)
Route::middleware('auth')->prefix('api')->group(function () {
    Route::get('/critical-reports/check', [\App\Http\Controllers\Api\CriticalReportController::class, 'check']);
});


// Protected Routes (Authenticated Users)
Route::middleware(['auth', 'approved'])->group(function () {
    // Main Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Leaderboard
    Route::get('/leaderboard', [\App\Http\Controllers\LeaderboardController::class, 'index'])->name('leaderboard.index');

    // Profile & Settings - All authenticated users
    Route::prefix('profile')->group(function () {
        Route::get('/', [\App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
        Route::put('/', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/avatar', [\App\Http\Controllers\ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');
        Route::put('/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password');

        // Session management
        Route::get('/sessions', [\App\Http\Controllers\ProfileController::class, 'sessions'])->name('profile.sessions');
        Route::delete('/sessions/{session}', [\App\Http\Controllers\ProfileController::class, 'destroySession'])->name('profile.sessions.destroy');
        Route::delete('/sessions', [\App\Http\Controllers\ProfileController::class, 'destroyOtherSessions'])->name('profile.sessions.destroy-others');
    });
    Route::get('/settings', [\App\Http\Controllers\ProfileController::class, 'settings'])->name('settings');
    Route::put('/settings', [\App\Http\Controllers\ProfileController::class, 'updateSettings'])->name('settings.update');

    // Auto-assignment Settings (Admin only)
    Route::middleware(RoleMiddleware::class . ':admin_tenant')->prefix('settings')->group(function () {
        Route::get('/auto-assignment', [\App\Http\Controllers\CategoryAssignmentController::class, 'index'])->name('settings.auto-assignment');
        Route::post('/auto-assignment', [\App\Http\Controllers\CategoryAssignmentController::class, 'store'])->name('settings.auto-assignment.store');
        Route::delete('/auto-assignment/{assignment}', [\App\Http\Controllers\CategoryAssignmentController::class, 'destroy'])->name('settings.auto-assignment.destroy');

        // QR Code Settings
        Route::get('/qr-codes', [\App\Http\Controllers\QrCodeController::class, 'index'])->name('settings.qr-codes.index');
        Route::post('/qr-codes', [\App\Http\Controllers\QrCodeController::class, 'store'])->name('settings.qr-codes.store');
        Route::get('/qr-codes/{qrCode}/print', [\App\Http\Controllers\QrCodeController::class, 'show'])->name('settings.qr-codes.show');
        Route::delete('/qr-codes/{qrCode}', [\App\Http\Controllers\QrCodeController::class, 'destroy'])->name('settings.qr-codes.destroy');
    });

    // Audit Logs (Admin & Manajemen only)
    Route::middleware(RoleMiddleware::class . ':admin_tenant')->group(function () {
        Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/reports/{report}/audit', [\App\Http\Controllers\AuditLogController::class, 'show'])->name('audit.show');
    });

    // Role-specific dashboard routes
    Route::get('/dashboard/super-admin', [DashboardController::class, 'superAdmin'])
        ->middleware(RoleMiddleware::class . ':super_admin')
        ->name('dashboard.super-admin');

    Route::get('/dashboard/admin-tenant', [DashboardController::class, 'adminTenant'])
        ->middleware(RoleMiddleware::class . ':admin_tenant')
        ->name('dashboard.admin-tenant');

    Route::get('/dashboard/staff-tenant', [DashboardController::class, 'staffTenant'])
        ->middleware(RoleMiddleware::class . ':staff_tenant')
        ->name('dashboard.staff-tenant');

    Route::get('/dashboard/mahasiswa', [DashboardController::class, 'mahasiswa'])
        ->middleware(RoleMiddleware::class . ':mahasiswa')
        ->name('dashboard.mahasiswa');

    // Analytics for tenant admins
    Route::middleware(RoleMiddleware::class . ':admin_tenant,super_admin')->group(function () {
        Route::get('/analytics', [\App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/export', [\App\Http\Controllers\AnalyticsController::class, 'export'])->name('analytics.export');
    });

    // Reports
    Route::get('/reports/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPdfList'])
        ->name('reports.export-pdf');
    Route::get('/reports/{report}/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPdfDetail'])
        ->name('reports.detail.export-pdf');
    Route::resource('reports', \App\Http\Controllers\ReportController::class)
        ->except(['edit', 'update']);
    Route::post('/reports/{report}/reanalyze', [\App\Http\Controllers\ReportController::class, 'reanalyze'])
        ->name('reports.reanalyze');
    Route::patch('/reports/{report}/status', [\App\Http\Controllers\ReportController::class, 'updateStatus'])
        ->name('reports.status');
    Route::patch('/reports/{report}/classification', [\App\Http\Controllers\ReportController::class, 'updateClassification'])
        ->name('reports.classification');
    Route::post('/reports/{report}/comments', [\App\Http\Controllers\ReportController::class, 'storeComment'])
        ->name('reports.comments.store');
    Route::post('/reports/{report}/assign', [\App\Http\Controllers\ReportController::class, 'assignReport'])
        ->name('reports.assign');
    Route::delete('/reports/{report}/assign', [\App\Http\Controllers\ReportController::class, 'unassignReport'])
        ->name('reports.unassign');


    // Users Management - Admin Kampus only
    Route::middleware(RoleMiddleware::class . ':admin_tenant')->group(function () {
        // Import routes - must be before resource to avoid conflicts
        Route::get('/users/import', [\App\Http\Controllers\UserController::class, 'showImport'])->name('users.import');
        Route::post('/users/import', [\App\Http\Controllers\UserController::class, 'processImport'])->name('users.import.process');
        Route::get('/users/import/template', [\App\Http\Controllers\UserController::class, 'downloadTemplate'])->name('users.import.template');

        Route::resource('users', \App\Http\Controllers\UserController::class)
            ->except(['show']);

        // User Approval
        Route::post('/users/{user}/approve', [\App\Http\Controllers\UserController::class, 'approve'])->name('users.approve');
        Route::delete('/users/{user}/reject', [\App\Http\Controllers\UserController::class, 'reject'])->name('users.reject');

        // Password Reset by Admin
        Route::post('/users/{user}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.reset-password');
    });

    // Analytics - Admin & Pimpinan
    Route::middleware(RoleMiddleware::class . ':admin_tenant')->group(function () {
        Route::get('/analytics', [\App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/export', [\App\Http\Controllers\AnalyticsController::class, 'export'])->name('analytics.export');
    });

    // PDF Export - Admin, Pimpinan, Staf Kemahasiswaan
    Route::middleware(RoleMiddleware::class . ':admin_tenant,staff_tenant')->prefix('pdf')->group(function () {
        Route::get('/student/{user}', [\App\Http\Controllers\PdfExportController::class, 'studentReportCard'])->name('pdf.student');
        Route::get('/monthly', [\App\Http\Controllers\PdfExportController::class, 'monthlySummary'])->name('pdf.monthly');
        Route::get('/analytics', [\App\Http\Controllers\PdfExportController::class, 'analyticsDashboard'])->name('pdf.analytics');
    });

    // Tenant Profile - Admin Kampus only
    Route::middleware(RoleMiddleware::class . ':admin_tenant')->group(function () {
        Route::get('/tenant/profile', [\App\Http\Controllers\TenantController::class, 'profile'])->name('tenant.profile');
        Route::put('/tenant/profile', [\App\Http\Controllers\TenantController::class, 'updateProfile'])->name('tenant.profile.update');
    });




    // Student Cases - Staf Kemahasiswaan, Manajemen, Admin
    Route::middleware(RoleMiddleware::class . ':admin_tenant,staff_tenant')->prefix('student-cases')->group(function () {
        Route::get('/', [\App\Http\Controllers\StudentCaseController::class, 'index'])->name('student-cases.index');
        Route::post('/', [\App\Http\Controllers\StudentCaseController::class, 'store'])->name('student-cases.store');
        Route::get('/{studentCase}', [\App\Http\Controllers\StudentCaseController::class, 'show'])->name('student-cases.show');
        Route::patch('/{studentCase}', [\App\Http\Controllers\StudentCaseController::class, 'update'])->name('student-cases.update');
        Route::post('/{studentCase}/resolve', [\App\Http\Controllers\StudentCaseController::class, 'resolve'])->name('student-cases.resolve');
        Route::post('/{studentCase}/follow-ups', [\App\Http\Controllers\StudentCaseController::class, 'addFollowUp'])->name('student-cases.follow-ups.store');
        Route::post('/{studentCase}/link-report', [\App\Http\Controllers\StudentCaseController::class, 'linkReport'])->name('student-cases.link-report');
        Route::post('/{studentCase}/reassign', [\App\Http\Controllers\StudentCaseController::class, 'reassignCase'])->name('student-cases.reassign');
        Route::get('/student/{student}/profile', [\App\Http\Controllers\StudentCaseController::class, 'studentProfile'])->name('student-cases.student-profile');
    });
    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'all'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::get('/api/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.api');

    // Contact Support (for Tenant Admin and other authenticated users)
    Route::get('/contact-support', [\App\Http\Controllers\ContactController::class, 'supportPage'])->name('contact.support');
    Route::post('/contact-support', [\App\Http\Controllers\ContactController::class, 'submitSupport'])->name('contact.support.submit');
    Route::post('/contact-support/reply/{message}', [\App\Http\Controllers\ContactController::class, 'storeUserReply'])->name('contact.support.reply');
    Route::get('/contact-support/api/messages', [\App\Http\Controllers\ContactController::class, 'getMessages'])->name('contact.support.api.messages');
    Route::get('/contact-support/api/thread/{message}', [\App\Http\Controllers\ContactController::class, 'getMessageThread'])->name('contact.support.api.thread');

    // Super Admin Routes
    Route::middleware(RoleMiddleware::class . ':super_admin')->prefix('admin')->group(function () {
        Route::get('/tenants', [\App\Http\Controllers\AdminController::class, 'tenants'])->name('admin.tenants');
        Route::get('/tenants/{tenant}', [\App\Http\Controllers\AdminController::class, 'tenantDetail'])->name('admin.tenant.detail');
        Route::post('/tenants/{tenant}/toggle-status', [\App\Http\Controllers\AdminController::class, 'toggleTenantStatus'])->name('admin.tenant.toggle-status');
        Route::get('/audit-logs', [\App\Http\Controllers\AdminController::class, 'auditLogs'])->name('admin.audit-logs');
        Route::get('/backup', [\App\Http\Controllers\AdminController::class, 'backup'])->name('admin.backup');

        // New superadmin features
        Route::get('/analytics', [\App\Http\Controllers\AdminController::class, 'analytics'])->name('admin.analytics');
        Route::get('/student-cases', [\App\Http\Controllers\AdminController::class, 'allStudentCases'])->name('admin.student-cases');
        Route::get('/export/csv/{type}', [\App\Http\Controllers\AdminController::class, 'exportCsv'])->name('admin.export.csv');
        Route::get('/export/pdf', [\App\Http\Controllers\AdminController::class, 'exportPdf'])->name('admin.export.pdf');

        // Messages Management
        Route::get('/messages', [\App\Http\Controllers\ContactController::class, 'index'])->name('admin.messages');
        Route::get('/messages/unread-count', [\App\Http\Controllers\ContactController::class, 'unreadCount'])->name('admin.messages.unread-count');
        Route::get('/messages/{message}', [\App\Http\Controllers\ContactController::class, 'show'])->name('admin.messages.show');
        Route::post('/messages/{message}/read', [\App\Http\Controllers\ContactController::class, 'markAsRead'])->name('admin.messages.read');
        Route::post('/messages/{message}/reply', [\App\Http\Controllers\ContactController::class, 'reply'])->name('admin.messages.reply');
        Route::put('/messages/{message}/status', [\App\Http\Controllers\ContactController::class, 'updateStatus'])->name('admin.messages.status');
        Route::get('/messages/{message}/replies', [\App\Http\Controllers\ContactController::class, 'getAdminReplies'])->name('admin.messages.replies');    });
});
