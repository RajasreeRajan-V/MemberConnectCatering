<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminZoneController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ForgotPasswordController;
use App\Http\Controllers\UnitAdmin\UnitAdminController;
use App\Http\Controllers\UnitAdmin\LoginController as UnitAdminLoginController;
use App\Http\Controllers\UnitAdmin\ZoneManagementController;
use App\Http\Controllers\ZoneAdmin\LoginController as ZoneAdminLoginController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\UnitAdmin\UnitAdminReportController;
use App\Http\Controllers\Admin\RenewalController;
use App\Http\Controllers\UnitAdmin\RenewalController as UnitAdminRenewalController;
use App\Http\Controllers\DistrictAdmin\DistrictAdminController;
use App\Http\Controllers\DistrictAdmin\DistrictZoneController;
use App\Http\Controllers\DistrictAdmin\LoginController as DistrictAdminLoginController;
use App\Http\Controllers\DistrictAdmin\DistrictAdminContentController;
use App\Http\Controllers\DistrictAdmin\DistrictRenewalController;
use App\Http\Controllers\DistrictAdmin\DistrictAdminReportController;
use App\Http\Controllers\Admin\AnnouncementManagementController;
use App\Http\Controllers\Admin\AdvertisementManagementController;
use App\Http\Controllers\Admin\RegistrationFeeController;
use App\Http\Controllers\Admin\BalanceSheetController;
use App\Http\Controllers\Admin\AuditReportController;
use App\Http\Controllers\Admin\CertificateSettingController;

Route::get('/storage/{path}', function (string $path) {
    $base = realpath(storage_path('app/public'));
    $full = $base ? realpath($base . DIRECTORY_SEPARATOR . $path) : false;
    if (!$full || !str_starts_with($full, $base) || !is_file($full)) {
        abort(404);
    }
    return response()->file($full);
})->where('path', '.*');

Route::get('/media/{path}', function (string $path) {
    foreach ([storage_path('app/public'), public_path('storage')] as $root) {
        $base = realpath($root);
        $full = $base ? realpath($base . DIRECTORY_SEPARATOR . $path) : false;
        if ($full && str_starts_with($full, $base) && is_file($full)) {
            return response()->file($full);
        }
    }
    abort(404);
})->where('path', '.*')->name('media.file');

Route::get('/test-mail', function () {
    \Mail::raw('Test Mailtrap Working', function ($message) {
        $message->to('test@example.com')
                ->subject('Test');
    });

    return 'Mail Sent';
});

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

// Redirect root to admin login
Route::get('/', function () {
    return redirect()->route('admin.login');
});
Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

// ─────────────────────────────────
// ADMIN LOGIN (public)
// ─────────────────────────────────
Route::get('/admin/login', [LoginController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [LoginController::class, 'login'])->name('admin.login.post');

// ─────────────────────────────────
// MEGHALA ADMIN LOGIN (public)
// ─────────────────────────────────
Route::get('/meghala-login', [UnitAdminLoginController::class, 'showLogin'])->name('unit-admin.login');
Route::post('/meghala-login', [UnitAdminLoginController::class, 'login'])->name('unit-admin.login.post');
Route::redirect('/unit-admin/login', '/meghala-login');

// ─────────────────────────────────
// ZONE ADMIN LOGIN (public)
// ─────────────────────────────────
Route::get('/zone-admin/login', [ZoneAdminLoginController::class, 'showLogin'])->name('zone-admin.login');
Route::post('/zone-admin/login', [ZoneAdminLoginController::class, 'login'])->name('zone-admin.login.post');


Route::get('/district-admin/login', [DistrictAdminLoginController::class, 'showLogin'])->name('district-admin.login');
Route::post('/district-admin/login', [DistrictAdminLoginController::class, 'login'])->name('district-admin.login.post');

// ─────────────────────────────────
// PASSWORD RESET (public) — MUST be before prefix groups
// ─────────────────────────────────
Route::get('/admin/forgot-password', [ForgotPasswordController::class, 'showForgotForm'])->name('admin.password.forgot');
Route::post('/admin/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->name('admin.password.forgot.post');
Route::get('/admin/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('admin.password.reset.form');
Route::post('/admin/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('admin.password.reset.post');

Route::get('/unit-admin/forgot-password', [ForgotPasswordController::class, 'showForgotForm'])->name('unit-admin.password.forgot');
Route::post('/unit-admin/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->name('unit-admin.password.forgot.post');
Route::get('/unit-admin/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('unit-admin.password.reset.form');
Route::post('/unit-admin/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('unit-admin.password.reset.post');

Route::get('/zone-admin/forgot-password', [ForgotPasswordController::class, 'showForgotForm'])->name('zone-admin.password.forgot');
Route::post('/zone-admin/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->name('zone-admin.password.forgot.post');
Route::get('/zone-admin/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('zone-admin.password.reset.form');
Route::post('/zone-admin/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('zone-admin.password.reset.post');

Route::get('/district-admin/forgot-password', [ForgotPasswordController::class, 'showForgotForm'])->name('district-admin.password.forgot');
Route::post('/district-admin/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->name('district-admin.password.forgot.post');
Route::get('/district-admin/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('district-admin.password.reset.form');
Route::post('/district-admin/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('district-admin.password.reset.post');  


// ── MEMBER PASSWORD RESET PAGE (for email link) ──
Route::get('/reset-password', function () {
    return view('member.reset-password', [
        'token' => request('token'),
        'email' => request('email'),
    ]);
})->name('member.password.reset');


// ─────────────────────────────────
// PROTECTED ADMIN ROUTES
// ─────────────────────────────────
Route::prefix('admin')
    ->name('admin.')
    ->middleware('super_admin')
    ->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/download', [ReportController::class, 'download'])->name('reports.download');
        Route::get('/reports/preview', [ReportController::class, 'preview'])->name('reports.preview');

        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/states', [AdminController::class, 'states'])->name('states');
        Route::post('/states', [AdminController::class, 'storeState'])->name('states.store');
        Route::put('/states', [AdminController::class, 'updateState'])->name('states.update');
        Route::delete('/states', [AdminController::class, 'deleteState'])->name('states.delete');

        Route::get('/districts', [AdminController::class, 'districts'])->name('districts');
        Route::post('/districts', [AdminController::class, 'storeDistrict'])->name('districts.store');
        Route::put('/districts', [AdminController::class, 'updateDistrict'])->name('districts.update');
        Route::delete('/districts', [AdminController::class, 'deleteDistrict'])->name('districts.delete');
        Route::post('/districts/by-state', [AdminController::class, 'getDistrictsByState'])->name('districts.by-state');

        Route::get('/units', [AdminController::class, 'units'])->name('units');
        Route::post('/units', [AdminController::class, 'storeUnit'])->name('units.store');
        Route::put('/units', [AdminController::class, 'updateUnit'])->name('units.update');
        Route::delete('/units', [AdminController::class, 'deleteUnit'])->name('units.delete');

        Route::get('/zones', [AdminZoneController::class, 'zones'])->name('zones');
        Route::post('/zones', [AdminZoneController::class, 'storeZone'])->name('zones.store');
        Route::put('/zones/{zone}', [AdminZoneController::class, 'updateZone'])->name('zones.update');
        Route::post('/zones/{zone}/toggle', [AdminZoneController::class, 'toggleZoneStatus'])->name('zones.toggle');

        Route::get('/zone-admins', [AdminZoneController::class, 'zoneAdmins'])->name('zone-admins');
        Route::post('/zone-admins', [AdminZoneController::class, 'storeZoneAdmin'])->name('zone-admins.store');
        Route::put('/zone-admins/{zoneAdmin}', [AdminZoneController::class, 'updateZoneAdmin'])->name('zone-admins.update');
        Route::post('/zone-admins/{zoneAdmin}/toggle', [AdminZoneController::class, 'toggleZoneAdminStatus'])->name('zone-admins.toggle');
        Route::post('/zone-admins/{zoneAdmin}/reset-password', [AdminZoneController::class, 'resetZoneAdminPassword'])->name('zone-admins.reset-password');

        Route::get('/unit-admins', [AdminController::class, 'unitAdmins'])->name('unit-admins');
        Route::post('/unit-admins', [AdminController::class, 'storeUnitAdmin'])->name('unit-admins.store');
        Route::post('/unit-admins/update', [AdminController::class, 'updateUnitAdmin'])->name('unit-admins.update');
        Route::post('/unit-admins/reset-password', [AdminController::class, 'resetUnitAdminPassword'])->name('unit-admins.reset-password');
        Route::post('/unit-admins/toggle-status', [AdminController::class, 'toggleUnitAdminStatus'])->name('unit-admins.toggle-status');
        Route::delete('/unit-admins', [AdminController::class, 'deleteUnitAdmin'])->name('unit-admins.delete');


Route::get('/district-admins', [AdminController::class, 'districtAdmins'])->name('district-admins');
Route::post('/district-admins', [AdminController::class, 'storeDistrictAdmin'])->name('district-admins.store');
Route::post('/district-admins/update', [AdminController::class, 'updateDistrictAdmin'])->name('district-admins.update');
Route::post('/district-admins/reset-password', [AdminController::class, 'resetDistrictAdminPassword'])->name('district-admins.reset-password');
Route::post('/district-admins/toggle-status', [AdminController::class, 'toggleDistrictAdminStatus'])->name('district-admins.toggle-status');
Route::delete('/district-admins', [AdminController::class, 'deleteDistrictAdmin'])->name('district-admins.delete');

        Route::get('/members', [AdminController::class, 'members'])->name('members');
        Route::post('/members', [AdminController::class, 'storeMember'])->name('members.store');
        Route::get('/members/{id}/detail', [AdminController::class, 'memberDetail'])->name('members.detail');
        Route::post('/members/update', [AdminController::class, 'updateMember'])->name('members.update');
        Route::delete('/members', [AdminController::class, 'deleteMember'])->name('members.delete');
        Route::post('/members/approve', [AdminController::class, 'approveMember'])->name('members.approve');
        Route::post('/members/reject', [AdminController::class, 'rejectMember'])->name('members.reject');

        Route::get('/news', [AdminController::class, 'news'])->name('news');
        Route::post('/news', [AdminController::class, 'storeNews'])->name('news.store');
        Route::post('/news/update', [AdminController::class, 'updateNews'])->name('news.update');
        Route::post('/news/toggle-status', [AdminController::class, 'toggleNewsStatus'])->name('news.toggle-status');
        Route::delete('/news', [AdminController::class, 'deleteNews'])->name('news.delete');

        Route::get('/announcements', [AnnouncementManagementController::class, 'index'])->name('announcements');
        Route::post('/announcements', [AnnouncementManagementController::class, 'store'])->name('announcements.store');
        Route::post('/announcements/update', [AnnouncementManagementController::class, 'update'])->name('announcements.update');
        Route::post('/announcements/toggle-status', [AnnouncementManagementController::class, 'toggleStatus'])->name('announcements.toggle-status');
        Route::delete('/announcements', [AnnouncementManagementController::class, 'destroy'])->name('announcements.delete');

        Route::get('/advertisements', [AdvertisementManagementController::class, 'index'])->name('advertisements');
        Route::post('/advertisements', [AdvertisementManagementController::class, 'store'])->name('advertisements.store');
        Route::post('/advertisements/update', [AdvertisementManagementController::class, 'update'])->name('advertisements.update');
        Route::post('/advertisements/toggle-status', [AdvertisementManagementController::class, 'toggleStatus'])->name('advertisements.toggle-status');
        Route::delete('/advertisements', [AdvertisementManagementController::class, 'destroy'])->name('advertisements.delete');

        Route::get('/events', [AdminController::class, 'events'])->name('events');
        Route::post('/events', [AdminController::class, 'storeEvent'])->name('events.store');
        Route::post('/events/update', [AdminController::class, 'updateEvent'])->name('events.update');
        Route::post('/events/status', [AdminController::class, 'updateEventStatus'])->name('events.status');
        Route::delete('/events', [AdminController::class, 'deleteEvent'])->name('events.delete');
        Route::get('/events/{id}/detail', [AdminController::class, 'eventDetail'])->name('events.detail');
        Route::get('/events/{id}/registrations', [AdminController::class, 'eventRegistrations'])->name('events.registrations');

        Route::get('/change-password', [AdminController::class, 'showChangePassword'])->name('change-password');
        Route::post('/change-password', [AdminController::class, 'changePassword'])->name('change-password.post');
        
        Route::get('/payments',[AdminController::class, 'payments'])->name('payments'); 
        
        Route::get('/fundraising', [AdminController::class, 'fundraising'])->name('fundraising');
        Route::post('/fundraising', [AdminController::class, 'storeFundraisingCampaign'])->name('fundraising.store');
        Route::post('/fundraising/update', [AdminController::class, 'updateFundraisingCampaign'])->name('fundraising.update');
        Route::post('/fundraising/status', [AdminController::class, 'updateFundraisingStatus'])->name('fundraising.status');
        Route::delete('/fundraising', [AdminController::class, 'deleteFundraisingCampaign'])->name('fundraising.delete');
        Route::get('/fundraising/{id}/detail', [AdminController::class, 'fundraisingCampaignDetail'])->name('fundraising.detail');
        
        Route::get('/other-fees', [AdminController::class, 'otherFees'])->name('other-fees');
        Route::post('/other-fees', [AdminController::class, 'storeOtherFee'])->name('other-fees.store');
        Route::put('/other-fees', [AdminController::class, 'updateOtherFee'])->name('other-fees.update');
        Route::put('/other-fees/toggle', [AdminController::class, 'toggleOtherFeeStatus'])->name('other-fees.toggle');
        Route::delete('/other-fees', [AdminController::class, 'deleteOtherFee'])->name('other-fees.delete');
        Route::get('/other-fees/{id}/detail', [AdminController::class, 'otherFeeDetail'])->name('other-fees.detail');
        Route::get('/other-fees/{id}/payers', [AdminController::class, 'otherFeePayers'])->name('other-fees.payers');
        
Route::get('/schemes',                [AdminController::class, 'schemes'])->name('schemes');
Route::post('/schemes/store',         [AdminController::class, 'storeScheme'])->name('schemes.store');
Route::post('/schemes/update',        [AdminController::class, 'updateScheme'])->name('schemes.update');
Route::post('/schemes/toggle-status', [AdminController::class, 'toggleSchemeStatus'])->name('schemes.toggle');
Route::post('/schemes/delete',        [AdminController::class, 'deleteScheme'])->name('schemes.delete');
Route::get('/schemes/{id}/detail',    [AdminController::class, 'schemeDetail'])->name('schemes.detail');
Route::get('/schemes/{id}/payers',    [AdminController::class, 'schemePayers'])->name('schemes.payers');


Route::get('/committees',                     [AdminController::class, 'committees'])->name('committees');
Route::post('/committees/store',              [AdminController::class, 'storeCommittee'])->name('committees.store');
Route::post('/committees/update',             [AdminController::class, 'updateCommittee'])->name('committees.update');
Route::post('/committees/toggle-status',      [AdminController::class, 'toggleCommitteeStatus'])->name('committees.toggle');
Route::post('/committees/delete',             [AdminController::class, 'deleteCommittee'])->name('committees.delete');
Route::get('/committees/{id}/detail',         [AdminController::class, 'committeeDetail'])->name('committees.detail');
Route::get('/committees/{id}/members',        [AdminController::class, 'committeeMembers'])->name('committees.members');
Route::post('/committees/members/add',        [AdminController::class, 'addCommitteeMember'])->name('committees.members.add');
Route::post('/committees/members/update-role',[AdminController::class, 'updateCommitteeMemberRole'])->name('committees.members.update-role');
Route::post('/committees/members/remove',     [AdminController::class, 'removeCommitteeMember'])->name('committees.members.remove');

Route::get('/gallery',           [AdminController::class, 'gallery'])->name('gallery');
Route::post('/gallery/store',    [AdminController::class, 'storeGalleryImages'])->name('gallery.store');
Route::put('/gallery/toggle',    [AdminController::class, 'toggleGalleryImageStatus'])->name('gallery.toggle');
Route::delete('/gallery',        [AdminController::class, 'deleteGalleryImage'])->name('gallery.delete');

Route::get('/renewals-manage',              [RenewalController::class, 'index'])->name('renewals-manage');
Route::post('/renewals-manage',             [RenewalController::class, 'store'])->name('renewals-manage.store');
Route::post('/renewals-manage/update',      [RenewalController::class, 'update'])->name('renewals-manage.update');
Route::delete('/renewals-manage',           [RenewalController::class, 'destroy'])->name('renewals-manage.delete');
Route::get('/renewals-manage/{id}/detail',  [RenewalController::class, 'detail'])->name('renewals-manage.detail');

Route::get('/monthly-fee', [AdminController::class, 'monthlyFee'])->name('monthly-fee');
Route::put('/monthly-fee', [AdminController::class, 'updateMonthlyFee'])->name('monthly-fee.update');

Route::get('/registration-fees', [RegistrationFeeController::class, 'index'])->name('registration-fees');
Route::post('/registration-fees', [RegistrationFeeController::class, 'store'])->name('registration-fees.store');
Route::delete('/registration-fees', [RegistrationFeeController::class, 'destroy'])->name('registration-fees.delete');

        Route::get('/certificate-settings', [CertificateSettingController::class, 'index'])->name('certificate-settings');
        Route::post('/certificate-settings', [CertificateSettingController::class, 'update'])->name('certificate-settings.update');
        Route::get('/certificate-settings/preview', [CertificateSettingController::class, 'preview'])->name('certificate-settings.preview');

Route::get('/expenses', [AdminController::class, 'expenses'])->name('expenses');
Route::post('/expenses', [AdminController::class, 'storeExpense'])->name('expenses.store');
Route::post('/expenses/update', [AdminController::class, 'updateExpense'])->name('expenses.update');
Route::delete('/expenses', [AdminController::class, 'deleteExpense'])->name('expenses.delete');
Route::get('/expenses/{id}/detail', [AdminController::class, 'expenseDetail'])->name('expenses.detail');

        // ── BALANCE SHEET ──
        Route::get('/balance-sheet', [BalanceSheetController::class, 'index'])->name('balance-sheet');
        Route::post('/balance-sheet/sync', [BalanceSheetController::class, 'sync'])->name('balance-sheet.sync');
        Route::get('/balance-sheet/overall', [BalanceSheetController::class, 'overall'])->name('balance-sheet.overall');
        Route::get('/balance-sheet/unit/{unit}', [BalanceSheetController::class, 'unit'])->name('balance-sheet.unit');
        Route::post('/balance-sheet/manual', [BalanceSheetController::class, 'storeManual'])->name('balance-sheet.manual.store');
        Route::post('/balance-sheet/manual/update', [BalanceSheetController::class, 'updateManual'])->name('balance-sheet.manual.update');
        Route::delete('/balance-sheet/manual', [BalanceSheetController::class, 'deleteManual'])->name('balance-sheet.manual.delete');
        Route::get('/balance-sheet/export-csv', [BalanceSheetController::class, 'exportCsv'])->name('balance-sheet.export-csv');
        Route::get('/balance-sheet/export-pdf', [BalanceSheetController::class, 'exportPdf'])->name('balance-sheet.export-pdf');

        // ── AUDIT REPORT ──
        Route::get('/audit-report', [AuditReportController::class, 'index'])->name('audit-report');
        Route::get('/audit-report/unit/{unit}', [AuditReportController::class, 'unit'])->name('audit-report.unit');
        Route::get('/audit-report/export-csv', [AuditReportController::class, 'exportCsv'])->name('audit-report.export-csv');
        Route::get('/audit-report/export-pdf', [AuditReportController::class, 'exportPdf'])->name('audit-report.export-pdf');
        
        
        

        Route::get('/logout', [AdminController::class, 'logout'])->name('logout');

        // ── BULK IMPORT ──
        Route::get(
            '/bulk-import',
            [AdminController::class, 'bulkImport']
        )
            ->name('bulk-import');
        Route::get(
            '/bulk-import/template',
            [AdminController::class, 'downloadTemplate']
        )
            ->name('bulk-import.template');
        Route::post(
            '/bulk-import',
            [AdminController::class, 'processBulkImport']
        )
            ->name('bulk-import.process');
    });

Route::prefix('district-admin')
    ->name('district-admin.')
    ->middleware(['district_admin'])
    ->group(function () {
 
        Route::get('/dashboard', [DistrictAdminController::class, 'dashboard'])->name('dashboard');
 
        Route::get('/units', [DistrictAdminController::class, 'units'])->name('units');
        Route::post('/units', [DistrictAdminController::class, 'storeUnit'])->name('units.store');
        Route::put('/units', [DistrictAdminController::class, 'updateUnit'])->name('units.update');
        Route::delete('/units', [DistrictAdminController::class, 'deleteUnit'])->name('units.delete');

        Route::get('/zones', [DistrictZoneController::class, 'zones'])->name('zones');
        Route::post('/zones', [DistrictZoneController::class, 'storeZone'])->name('zones.store');
        Route::put('/zones/{zone}', [DistrictZoneController::class, 'updateZone'])->name('zones.update');
        Route::post('/zones/{zone}/toggle', [DistrictZoneController::class, 'toggleZoneStatus'])->name('zones.toggle');

        Route::get('/zone-admins', [DistrictZoneController::class, 'zoneAdmins'])->name('zone-admins');
        Route::post('/zone-admins', [DistrictZoneController::class, 'storeZoneAdmin'])->name('zone-admins.store');
        Route::post('/zone-admins/{zoneAdmin}/toggle', [DistrictZoneController::class, 'toggleZoneAdminStatus'])->name('zone-admins.toggle');
        Route::post('/zone-admins/{zoneAdmin}/reset-password', [DistrictZoneController::class, 'resetZoneAdminPassword'])->name('zone-admins.reset-password');
 
        Route::get('/unit-admins', [DistrictAdminController::class, 'unitAdmins'])->name('unit-admins');
        Route::post('/unit-admins', [DistrictAdminController::class, 'storeUnitAdmin'])->name('unit-admins.store');
        Route::post('/unit-admins/update', [DistrictAdminController::class, 'updateUnitAdmin'])->name('unit-admins.update');
        Route::post('/unit-admins/reset-password', [DistrictAdminController::class, 'resetUnitAdminPassword'])->name('unit-admins.reset-password');
        Route::post('/unit-admins/toggle-status', [DistrictAdminController::class, 'toggleUnitAdminStatus'])->name('unit-admins.toggle-status');
        Route::delete('/unit-admins', [DistrictAdminController::class, 'deleteUnitAdmin'])->name('unit-admins.delete');
 
        Route::get('/members', [DistrictAdminController::class, 'members'])->name('members');
        Route::post('/members', [DistrictAdminController::class, 'storeMember'])->name('members.store');
        Route::get('/members/{id}/detail', [DistrictAdminController::class, 'memberDetail'])->name('members.detail');
        Route::post('/members/approve', [DistrictAdminController::class, 'approveMember'])->name('members.approve');
        Route::post('/members/reject', [DistrictAdminController::class, 'rejectMember'])->name('members.reject');
 
        Route::get('/bulk-import', [DistrictAdminController::class, 'bulkImport'])->name('bulk-import');
        Route::get('/bulk-import/template', [DistrictAdminController::class, 'downloadTemplate'])->name('bulk-import.template');
        Route::post('/bulk-import', [DistrictAdminController::class, 'processBulkImport'])->name('bulk-import.process');
        
                // ── NEWS ──
        Route::get('/news', [DistrictAdminContentController::class, 'news'])->name('news');
        Route::post('/news', [DistrictAdminContentController::class, 'storeNews'])->name('news.store');
        Route::post('/news/update', [DistrictAdminContentController::class, 'updateNews'])->name('news.update');
        Route::post('/news/toggle-status', [DistrictAdminContentController::class, 'toggleNewsStatus'])->name('news.toggle-status');
        Route::delete('/news', [DistrictAdminContentController::class, 'deleteNews'])->name('news.delete');

        // ── ANNOUNCEMENTS ──
        Route::get('/announcements', [AnnouncementManagementController::class, 'index'])->name('announcements');
        Route::post('/announcements', [AnnouncementManagementController::class, 'store'])->name('announcements.store');
        Route::post('/announcements/update', [AnnouncementManagementController::class, 'update'])->name('announcements.update');
        Route::post('/announcements/toggle-status', [AnnouncementManagementController::class, 'toggleStatus'])->name('announcements.toggle-status');
        Route::delete('/announcements', [AnnouncementManagementController::class, 'destroy'])->name('announcements.delete');

        // ── EVENTS ──
        Route::get('/events', [DistrictAdminContentController::class, 'events'])->name('events');
        Route::post('/events', [DistrictAdminContentController::class, 'storeEvent'])->name('events.store');
        Route::post('/events/update', [DistrictAdminContentController::class, 'updateEvent'])->name('events.update');
        Route::post('/events/status', [DistrictAdminContentController::class, 'updateEventStatus'])->name('events.status');
        Route::delete('/events', [DistrictAdminContentController::class, 'deleteEvent'])->name('events.delete');
        Route::get('/events/{id}/detail', [DistrictAdminContentController::class, 'eventDetail'])->name('events.detail');
        Route::get('/events/{id}/registrations', [DistrictAdminContentController::class, 'eventRegistrations'])->name('events.registrations');

        // ── FUNDRAISING ──
        Route::get('/fundraising', [DistrictAdminContentController::class, 'fundraising'])->name('fundraising');
        Route::post('/fundraising', [DistrictAdminContentController::class, 'storeFundraisingCampaign'])->name('fundraising.store');
        Route::post('/fundraising/update', [DistrictAdminContentController::class, 'updateFundraisingCampaign'])->name('fundraising.update');
        Route::post('/fundraising/status', [DistrictAdminContentController::class, 'updateFundraisingStatus'])->name('fundraising.status');
        Route::delete('/fundraising', [DistrictAdminContentController::class, 'deleteFundraisingCampaign'])->name('fundraising.delete');
        Route::get('/fundraising/{id}/detail', [DistrictAdminContentController::class, 'fundraisingCampaignDetail'])->name('fundraising.detail');

        // ── COMMITTEES ──
        Route::get('/committees', [DistrictAdminContentController::class, 'committees'])->name('committees');
        Route::post('/committees', [DistrictAdminContentController::class, 'storeCommittee'])->name('committees.store');
        Route::post('/committees/update', [DistrictAdminContentController::class, 'updateCommittee'])->name('committees.update');
        Route::post('/committees/toggle-status', [DistrictAdminContentController::class, 'toggleCommitteeStatus'])->name('committees.toggle');
        Route::delete('/committees', [DistrictAdminContentController::class, 'deleteCommittee'])->name('committees.delete');
        Route::get('/committees/{id}/detail', [DistrictAdminContentController::class, 'committeeDetail'])->name('committees.detail');
        Route::get('/committees/{id}/members', [DistrictAdminContentController::class, 'committeeMembers'])->name('committees.members');
        Route::post('/committees/members/add', [DistrictAdminContentController::class, 'addCommitteeMember'])->name('committees.members.add');
        Route::post('/committees/members/update-role', [DistrictAdminContentController::class, 'updateCommitteeMemberRole'])->name('committees.members.update-role');
        Route::post('/committees/members/remove', [DistrictAdminContentController::class, 'removeCommitteeMember'])->name('committees.members.remove');

        // ── SCHEMES ──
        Route::get('/schemes', [DistrictAdminContentController::class, 'schemes'])->name('schemes');
        Route::post('/schemes', [DistrictAdminContentController::class, 'storeScheme'])->name('schemes.store');
        Route::post('/schemes/update', [DistrictAdminContentController::class, 'updateScheme'])->name('schemes.update');
        Route::post('/schemes/toggle-status', [DistrictAdminContentController::class, 'toggleSchemeStatus'])->name('schemes.toggle');
        Route::delete('/schemes', [DistrictAdminContentController::class, 'deleteScheme'])->name('schemes.delete');
        Route::get('/schemes/{id}/detail', [DistrictAdminContentController::class, 'schemeDetail'])->name('schemes.detail');
        Route::get('/schemes/{id}/payers', [DistrictAdminContentController::class, 'schemePayers'])->name('schemes.payers');

        // ── OTHER FEES ──
        Route::get('/other-fees', [DistrictAdminContentController::class, 'otherFees'])->name('other-fees');
        Route::post('/other-fees', [DistrictAdminContentController::class, 'storeOtherFee'])->name('other-fees.store');
        Route::post('/other-fees/update', [DistrictAdminContentController::class, 'updateOtherFee'])->name('other-fees.update');
        Route::post('/other-fees/toggle-status', [DistrictAdminContentController::class, 'toggleOtherFeeStatus'])->name('other-fees.toggle');
        Route::delete('/other-fees', [DistrictAdminContentController::class, 'deleteOtherFee'])->name('other-fees.delete');
        Route::get('/other-fees/{id}/detail', [DistrictAdminContentController::class, 'otherFeeDetail'])->name('other-fees.detail');
        Route::get('/other-fees/{id}/payers', [DistrictAdminContentController::class, 'otherFeePayers'])->name('other-fees.payers');

        // ── GALLERY ──
        Route::get('/gallery', [DistrictAdminContentController::class, 'gallery'])->name('gallery');
        Route::post('/gallery', [DistrictAdminContentController::class, 'storeGalleryImages'])->name('gallery.store');
        Route::post('/gallery/toggle', [DistrictAdminContentController::class, 'toggleGalleryImageStatus'])->name('gallery.toggle');
        Route::delete('/gallery', [DistrictAdminContentController::class, 'deleteGalleryImage'])->name('gallery.delete');

        // ── EXPENSES ──
        Route::get('/expenses', [DistrictAdminContentController::class, 'expenses'])->name('expenses');
        Route::post('/expenses', [DistrictAdminContentController::class, 'storeExpense'])->name('expenses.store');
        Route::post('/expenses/update', [DistrictAdminContentController::class, 'updateExpense'])->name('expenses.update');
        Route::delete('/expenses', [DistrictAdminContentController::class, 'deleteExpense'])->name('expenses.delete');
        Route::get('/expenses/{id}/detail', [DistrictAdminContentController::class, 'expenseDetail'])->name('expenses.detail');
        
                // ── RENEWALS ──
        Route::get('/renewals-manage',             [DistrictRenewalController::class, 'index'])->name('renewals-manage');
        Route::post('/renewals-manage',            [DistrictRenewalController::class, 'store'])->name('renewals-manage.store');
        Route::post('/renewals-manage/update',     [DistrictRenewalController::class, 'update'])->name('renewals-manage.update');
        Route::delete('/renewals-manage',          [DistrictRenewalController::class, 'destroy'])->name('renewals-manage.delete');
        Route::get('/renewals-manage/{id}/detail', [DistrictRenewalController::class, 'detail'])->name('renewals-manage.detail');

        // ── REGISTRATION FEES ──
        Route::get('/registration-fees', [RegistrationFeeController::class, 'index'])->name('registration-fees');
        Route::post('/registration-fees', [RegistrationFeeController::class, 'store'])->name('registration-fees.store');
        Route::delete('/registration-fees', [RegistrationFeeController::class, 'destroy'])->name('registration-fees.delete');

        // ── REPORTS ──
        Route::get('/reports',          [DistrictAdminReportController::class, 'index'])->name('reports');
        Route::get('/reports/preview',  [DistrictAdminReportController::class, 'preview'])->name('reports.preview');
        Route::get('/reports/download', [DistrictAdminReportController::class, 'download'])->name('reports.download');
 
        Route::get('/payments', [DistrictAdminController::class, 'payments'])->name('payments');
 
        Route::get('/change-password', [DistrictAdminController::class, 'showChangePassword'])->name('change-password');
        Route::post('/change-password', [DistrictAdminController::class, 'changePassword'])->name('change-password.post');
        
        Route::delete('/members/delete', [DistrictAdminController::class, 'deleteMember'])->name('members.delete');
 
        Route::get('/logout', [DistrictAdminController::class, 'logout'])->name('logout');
    });
    
// ─────────────────────────────────
// PROTECTED UNIT ADMIN ROUTES
// ─────────────────────────────────
Route::prefix('meghala-admin')
    ->name('unit-admin.')
    ->middleware(['unit_admin'])
    ->group(function () {
        Route::get('/reports', [UnitAdminReportController::class, 'index'])->name('reports');
        Route::get('/reports/preview', [UnitAdminReportController::class, 'preview'])->name('reports.preview');
        Route::get('/reports/download', [UnitAdminReportController::class, 'download'])->name('reports.download');


        Route::get('/dashboard', [UnitAdminController::class, 'dashboard'])->name('dashboard');

        Route::get('/members', [UnitAdminController::class, 'members'])->name('members');
        Route::post('/members', [UnitAdminController::class, 'storeMember'])->name('members.store');
        Route::get('/members/{id}/detail', [UnitAdminController::class, 'memberDetail'])->name('members.detail');
        Route::post('/members/approve', [UnitAdminController::class, 'approveMember'])->name('members.approve');
        Route::post('/members/reject', [UnitAdminController::class, 'rejectMember'])->name('members.reject');
        Route::post('/members/import-csv', [UnitAdminController::class, 'importMembersCsv'])->name('members.import-csv');
        Route::get('/members/csv-template', [UnitAdminController::class, 'downloadCsvTemplate'])->name('members.csv-template');

        // ── NEWS (unit admin can create/manage) ──
        Route::get('/news', [UnitAdminController::class, 'news'])->name('news');
        Route::post('/news', [UnitAdminController::class, 'storeNews'])->name('news.store');
        Route::post('/news/update', [UnitAdminController::class, 'updateNews'])->name('news.update');
        Route::post('/news/toggle-status', [UnitAdminController::class, 'toggleNewsStatus'])->name('news.toggle-status');
        Route::delete('/news', [UnitAdminController::class, 'deleteNews'])->name('news.delete');

        // ── ANNOUNCEMENTS ──
        Route::get('/announcements', [AnnouncementManagementController::class, 'index'])->name('announcements');
        Route::post('/announcements', [AnnouncementManagementController::class, 'store'])->name('announcements.store');
        Route::post('/announcements/update', [AnnouncementManagementController::class, 'update'])->name('announcements.update');
        Route::post('/announcements/toggle-status', [AnnouncementManagementController::class, 'toggleStatus'])->name('announcements.toggle-status');
        Route::delete('/announcements', [AnnouncementManagementController::class, 'destroy'])->name('announcements.delete');

        // ── EVENTS (unit admin can create/manage) ──
        Route::get('/events', [UnitAdminController::class, 'events'])->name('events');
        Route::post('/events', [UnitAdminController::class, 'storeEvent'])->name('events.store');
        Route::post('/events/update', [UnitAdminController::class, 'updateEvent'])->name('events.update');
        Route::post('/events/status', [UnitAdminController::class, 'updateEventStatus'])->name('events.status');
        Route::delete('/events', [UnitAdminController::class, 'deleteEvent'])->name('events.delete');
        Route::get('/events/{id}/detail', [UnitAdminController::class, 'eventDetail'])->name('events.detail');
        Route::get('/events/{id}/registrations', [UnitAdminController::class, 'eventRegistrations'])->name('events.registrations');


        Route::get('/change-password', [UnitAdminController::class, 'showChangePassword'])->name('change-password');
        Route::post('/change-password', [UnitAdminController::class, 'changePassword'])->name('change-password.post');
        
        Route::get('/payments', [UnitAdminController::class, 'payments'])->name('payments');

        Route::get('/logout', [UnitAdminController::class, 'logout'])->name('logout');

        // ── BULK IMPORT ──
        Route::get(
            '/bulk-import',
            [UnitAdminController::class, 'bulkImport']
        )
            ->name('bulk-import');
        Route::get(
            '/bulk-import/template',
            [UnitAdminController::class, 'downloadTemplate']
        )
            ->name('bulk-import.template');
        Route::post(
            '/bulk-import',
            [UnitAdminController::class, 'processBulkImport']
        )
            ->name('bulk-import.process');
            
            
            
            Route::get('/fundraising', [UnitAdminController::class, 'fundraising'])->name('fundraising');
Route::post('/fundraising/store', [UnitAdminController::class, 'storeFundraisingCampaign'])->name('fundraising.store');
Route::post('/fundraising/update', [UnitAdminController::class, 'updateFundraisingCampaign'])->name('fundraising.update');
Route::post('/fundraising/status', [UnitAdminController::class, 'updateFundraisingStatus'])->name('fundraising.status');
Route::delete('/fundraising/delete', [UnitAdminController::class, 'deleteFundraisingCampaign'])->name('fundraising.delete');
Route::get('/fundraising/{id}/detail', [UnitAdminController::class, 'fundraisingCampaignDetail'])->name('fundraising.detail');


        Route::get('/committees',                     [UnitAdminController::class, 'committees'])->name('committees');
        Route::post('/committees/store',               [UnitAdminController::class, 'storeCommittee'])->name('committees.store');
        Route::post('/committees/update',              [UnitAdminController::class, 'updateCommittee'])->name('committees.update');
        Route::post('/committees/toggle-status',       [UnitAdminController::class, 'toggleCommitteeStatus'])->name('committees.toggle');
        Route::post('/committees/delete',              [UnitAdminController::class, 'deleteCommittee'])->name('committees.delete');
        Route::get('/committees/{id}/detail',          [UnitAdminController::class, 'committeeDetail'])->name('committees.detail');
        Route::get('/committees/{id}/members',         [UnitAdminController::class, 'committeeMembers'])->name('committees.members');
        Route::post('/committees/members/add',         [UnitAdminController::class, 'addCommitteeMember'])->name('committees.members.add');
        Route::post('/committees/members/update-role', [UnitAdminController::class, 'updateCommitteeMemberRole'])->name('committees.members.update-role');
        Route::post('/committees/members/remove',      [UnitAdminController::class, 'removeCommitteeMember'])->name('committees.members.remove');
        
        Route::get('/gallery',        [UnitAdminController::class, 'gallery'])->name('gallery');
        Route::post('/gallery/store', [UnitAdminController::class, 'storeGalleryImages'])->name('gallery.store');
        Route::put('/gallery/toggle', [UnitAdminController::class, 'toggleGalleryImageStatus'])->name('gallery.toggle');
        Route::delete('/gallery',     [UnitAdminController::class, 'deleteGalleryImage'])->name('gallery.delete');
        
        Route::get('/other-fees', [UnitAdminController::class, 'otherFees'])->name('other-fees');
Route::post('/other-fees', [UnitAdminController::class, 'storeOtherFee'])->name('other-fees.store');
Route::put('/other-fees', [UnitAdminController::class, 'updateOtherFee'])->name('other-fees.update');
Route::put('/other-fees/toggle', [UnitAdminController::class, 'toggleOtherFeeStatus'])->name('other-fees.toggle');
Route::delete('/other-fees', [UnitAdminController::class, 'deleteOtherFee'])->name('other-fees.delete');
Route::get('/other-fees/{id}/detail', [UnitAdminController::class, 'otherFeeDetail'])->name('other-fees.detail');
Route::get('/other-fees/{id}/payers', [UnitAdminController::class, 'otherFeePayers'])->name('other-fees.payers');

Route::get('/registration-fees', [RegistrationFeeController::class, 'index'])->name('registration-fees');
Route::post('/registration-fees', [RegistrationFeeController::class, 'store'])->name('registration-fees.store');
Route::delete('/registration-fees', [RegistrationFeeController::class, 'destroy'])->name('registration-fees.delete');

Route::get('/schemes', [UnitAdminController::class, 'schemes'])->name('schemes');
Route::post('/schemes/store', [UnitAdminController::class, 'storeScheme'])->name('schemes.store');
Route::put('/schemes/update', [UnitAdminController::class, 'updateScheme'])->name('schemes.update');
Route::get('/schemes/{id}/detail', [UnitAdminController::class, 'schemeDetail']);
Route::put('/schemes/toggle', [UnitAdminController::class, 'toggleSchemeStatus'])->name('schemes.toggle');
Route::delete('/schemes/delete', [UnitAdminController::class, 'deleteScheme'])->name('schemes.delete');
Route::get('/schemes/{id}/payers', [UnitAdminController::class, 'schemePayers'])->name('schemes.payers');

Route::get('/renewals-manage',              [UnitAdminRenewalController::class, 'index'])->name('renewals-manage');
Route::post('/renewals-manage',             [UnitAdminRenewalController::class, 'store'])->name('renewals-manage.store');
Route::post('/renewals-manage/update',      [UnitAdminRenewalController::class, 'update'])->name('renewals-manage.update');
Route::delete('/renewals-manage',           [UnitAdminRenewalController::class, 'destroy'])->name('renewals-manage.delete');
Route::get('/renewals-manage/{id}/detail',  [UnitAdminRenewalController::class, 'detail'])->name('renewals-manage.detail');


Route::get('/reports', [UnitAdminReportController::class, 'index'])->name('reports');
Route::get('/reports/preview', [UnitAdminReportController::class, 'preview']);
Route::get('/reports/download', [UnitAdminReportController::class, 'download'])->name('reports.download');

Route::get('/expenses',        [UnitAdminController::class, 'expenses'])->name('expenses');
Route::post('/expenses/store', [UnitAdminController::class, 'storeExpense'])->name('expenses.store');
Route::post('/expenses/update',[UnitAdminController::class, 'updateExpense'])->name('expenses.update');
Route::delete('/expenses/delete',[UnitAdminController::class, 'deleteExpense'])->name('expenses.delete');
Route::get('/expenses/{id}/detail', [UnitAdminController::class, 'expenseDetail'])->name('expenses.detail');

Route::delete('/members/delete', [UnitAdminController::class, 'deleteMember'])->name('members.delete');

        // ── ZONE MANAGEMENT (Meghala Admin creates & manages Zones & Zone Admins) ──
        Route::get('/zones', [ZoneManagementController::class, 'index'])->name('zones');
        Route::post('/zones', [ZoneManagementController::class, 'storeZone'])->name('zones.store');
        Route::put('/zones/{zone}', [ZoneManagementController::class, 'updateZone'])->name('zones.update');
        Route::post('/zones/{zone}/toggle', [ZoneManagementController::class, 'toggleZoneStatus'])->name('zones.toggle');
        Route::post('/zone-admins', [ZoneManagementController::class, 'storeZoneAdmin'])->name('zone-admins.store');
        Route::put('/zone-admins/{zoneAdmin}', [ZoneManagementController::class, 'updateZoneAdmin'])->name('zone-admins.update');
        Route::post('/zone-admins/{zoneAdmin}/toggle', [ZoneManagementController::class, 'toggleZoneAdminStatus'])->name('zone-admins.toggle');
        Route::post('/zone-admins/{zoneAdmin}/reset-password', [ZoneManagementController::class, 'resetZoneAdminPassword'])->name('zone-admins.reset-password');
        Route::get('/balance-sheet', [UnitAdminReportController::class, 'balanceSheet'])->name('balance-sheet');
        
        
    });

Route::get('/unit-admin/{any?}', function (?string $any = null) {
    return redirect('/meghala-admin' . ($any ? '/' . $any : ''));
})->where('any', '.*');

// ─────────────────────────────────
// PROTECTED ZONE ADMIN ROUTES
// ─────────────────────────────────
Route::prefix('zone-admin')
    ->name('zone-admin.')
    ->middleware(['zone_admin'])
    ->group(function () {
        Route::get('/dashboard', [UnitAdminController::class, 'dashboard'])->name('dashboard');

        Route::get('/members', [UnitAdminController::class, 'members'])->name('members');
        Route::post('/members', [UnitAdminController::class, 'storeMember'])->name('members.store');
        Route::get('/members/{id}/detail', [UnitAdminController::class, 'memberDetail'])->name('members.detail');
        Route::post('/members/approve', [UnitAdminController::class, 'approveMember'])->name('members.approve');
        Route::post('/members/reject', [UnitAdminController::class, 'rejectMember'])->name('members.reject');
        Route::post('/members/import-csv', [UnitAdminController::class, 'importMembersCsv'])->name('members.import-csv');
        Route::get('/members/csv-template', [UnitAdminController::class, 'downloadCsvTemplate'])->name('members.csv-template');
        Route::delete('/members/delete', [UnitAdminController::class, 'deleteMember'])->name('members.delete');

        Route::get('/bulk-import', [UnitAdminController::class, 'bulkImport'])->name('bulk-import');
        Route::get('/bulk-import/template', [UnitAdminController::class, 'downloadTemplate'])->name('bulk-import.template');
        Route::post('/bulk-import', [UnitAdminController::class, 'processBulkImport'])->name('bulk-import.process');

        Route::get('/news', [UnitAdminController::class, 'news'])->name('news');
        Route::post('/news', [UnitAdminController::class, 'storeNews'])->name('news.store');
        Route::post('/news/update', [UnitAdminController::class, 'updateNews'])->name('news.update');
        Route::post('/news/toggle-status', [UnitAdminController::class, 'toggleNewsStatus'])->name('news.toggle-status');
        Route::delete('/news', [UnitAdminController::class, 'deleteNews'])->name('news.delete');

        // ── ANNOUNCEMENTS ──
        Route::get('/announcements', [AnnouncementManagementController::class, 'index'])->name('announcements');
        Route::post('/announcements', [AnnouncementManagementController::class, 'store'])->name('announcements.store');
        Route::post('/announcements/update', [AnnouncementManagementController::class, 'update'])->name('announcements.update');
        Route::post('/announcements/toggle-status', [AnnouncementManagementController::class, 'toggleStatus'])->name('announcements.toggle-status');
        Route::delete('/announcements', [AnnouncementManagementController::class, 'destroy'])->name('announcements.delete');

        Route::get('/events', [UnitAdminController::class, 'events'])->name('events');
        Route::post('/events', [UnitAdminController::class, 'storeEvent'])->name('events.store');
        Route::post('/events/update', [UnitAdminController::class, 'updateEvent'])->name('events.update');
        Route::post('/events/status', [UnitAdminController::class, 'updateEventStatus'])->name('events.status');
        Route::delete('/events', [UnitAdminController::class, 'deleteEvent'])->name('events.delete');
        Route::get('/events/{id}/detail', [UnitAdminController::class, 'eventDetail'])->name('events.detail');
        Route::get('/events/{id}/registrations', [UnitAdminController::class, 'eventRegistrations'])->name('events.registrations');

        Route::get('/fundraising', [UnitAdminController::class, 'fundraising'])->name('fundraising');
        Route::post('/fundraising/store', [UnitAdminController::class, 'storeFundraisingCampaign'])->name('fundraising.store');
        Route::post('/fundraising/update', [UnitAdminController::class, 'updateFundraisingCampaign'])->name('fundraising.update');
        Route::post('/fundraising/status', [UnitAdminController::class, 'updateFundraisingStatus'])->name('fundraising.status');
        Route::delete('/fundraising/delete', [UnitAdminController::class, 'deleteFundraisingCampaign'])->name('fundraising.delete');
        Route::get('/fundraising/{id}/detail', [UnitAdminController::class, 'fundraisingCampaignDetail'])->name('fundraising.detail');

        Route::get('/committees', [UnitAdminController::class, 'committees'])->name('committees');
        Route::post('/committees/store', [UnitAdminController::class, 'storeCommittee'])->name('committees.store');
        Route::post('/committees/update', [UnitAdminController::class, 'updateCommittee'])->name('committees.update');
        Route::post('/committees/toggle-status', [UnitAdminController::class, 'toggleCommitteeStatus'])->name('committees.toggle');
        Route::post('/committees/delete', [UnitAdminController::class, 'deleteCommittee'])->name('committees.delete');
        Route::get('/committees/{id}/detail', [UnitAdminController::class, 'committeeDetail'])->name('committees.detail');
        Route::get('/committees/{id}/members', [UnitAdminController::class, 'committeeMembers'])->name('committees.members');
        Route::post('/committees/members/add', [UnitAdminController::class, 'addCommitteeMember'])->name('committees.members.add');
        Route::post('/committees/members/update-role', [UnitAdminController::class, 'updateCommitteeMemberRole'])->name('committees.members.update-role');
        Route::post('/committees/members/remove', [UnitAdminController::class, 'removeCommitteeMember'])->name('committees.members.remove');

        Route::get('/gallery', [UnitAdminController::class, 'gallery'])->name('gallery');
        Route::post('/gallery/store', [UnitAdminController::class, 'storeGalleryImages'])->name('gallery.store');
        Route::put('/gallery/toggle', [UnitAdminController::class, 'toggleGalleryImageStatus'])->name('gallery.toggle');
        Route::delete('/gallery', [UnitAdminController::class, 'deleteGalleryImage'])->name('gallery.delete');

        Route::get('/other-fees', [UnitAdminController::class, 'otherFees'])->name('other-fees');
        Route::post('/other-fees', [UnitAdminController::class, 'storeOtherFee'])->name('other-fees.store');
        Route::put('/other-fees', [UnitAdminController::class, 'updateOtherFee'])->name('other-fees.update');
        Route::put('/other-fees/toggle', [UnitAdminController::class, 'toggleOtherFeeStatus'])->name('other-fees.toggle');
        Route::delete('/other-fees', [UnitAdminController::class, 'deleteOtherFee'])->name('other-fees.delete');
        Route::get('/other-fees/{id}/detail', [UnitAdminController::class, 'otherFeeDetail'])->name('other-fees.detail');
        Route::get('/other-fees/{id}/payers', [UnitAdminController::class, 'otherFeePayers'])->name('other-fees.payers');

        Route::get('/schemes', [UnitAdminController::class, 'schemes'])->name('schemes');
        Route::post('/schemes/store', [UnitAdminController::class, 'storeScheme'])->name('schemes.store');
        Route::put('/schemes/update', [UnitAdminController::class, 'updateScheme'])->name('schemes.update');
        Route::get('/schemes/{id}/detail', [UnitAdminController::class, 'schemeDetail'])->name('schemes.detail');
        Route::put('/schemes/toggle', [UnitAdminController::class, 'toggleSchemeStatus'])->name('schemes.toggle');
        Route::delete('/schemes/delete', [UnitAdminController::class, 'deleteScheme'])->name('schemes.delete');
        Route::get('/schemes/{id}/payers', [UnitAdminController::class, 'schemePayers'])->name('schemes.payers');

        Route::get('/expenses', [UnitAdminController::class, 'expenses'])->name('expenses');
        Route::post('/expenses/store', [UnitAdminController::class, 'storeExpense'])->name('expenses.store');
        Route::post('/expenses/update', [UnitAdminController::class, 'updateExpense'])->name('expenses.update');
        Route::delete('/expenses/delete', [UnitAdminController::class, 'deleteExpense'])->name('expenses.delete');
        Route::get('/expenses/{id}/detail', [UnitAdminController::class, 'expenseDetail'])->name('expenses.detail');

        Route::get('/renewals-manage', [UnitAdminRenewalController::class, 'index'])->name('renewals-manage');
        Route::post('/renewals-manage', [UnitAdminRenewalController::class, 'store'])->name('renewals-manage.store');
        Route::post('/renewals-manage/update', [UnitAdminRenewalController::class, 'update'])->name('renewals-manage.update');
        Route::delete('/renewals-manage', [UnitAdminRenewalController::class, 'destroy'])->name('renewals-manage.delete');
        Route::get('/renewals-manage/{id}/detail', [UnitAdminRenewalController::class, 'detail'])->name('renewals-manage.detail');

        Route::get('/payments', [UnitAdminController::class, 'payments'])->name('payments');
        Route::get('/reports', [UnitAdminReportController::class, 'index'])->name('reports');
        Route::get('/reports/preview', [UnitAdminReportController::class, 'preview'])->name('reports.preview');
        Route::get('/reports/download', [UnitAdminReportController::class, 'download'])->name('reports.download');
        Route::get('/balance-sheet', [UnitAdminReportController::class, 'balanceSheet'])->name('balance-sheet');

        Route::get('/change-password', [UnitAdminController::class, 'showChangePassword'])->name('change-password');
        Route::post('/change-password', [UnitAdminController::class, 'changePassword'])->name('change-password.post');
        Route::get('/logout', [UnitAdminController::class, 'logout'])->name('logout');
    });