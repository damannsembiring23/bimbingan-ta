<?php

use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PublicSiteController;
use App\Livewire\Admin\AnnouncementManager;
use App\Livewire\Admin\AuditLogIndex;
use App\Livewire\Admin\CampusSettings;
use App\Livewire\Admin\RoleManager;
use App\Livewire\Admin\UserManager;
use App\Livewire\Dashboard;
use App\Livewire\Master\FacultyManager;
use App\Livewire\Master\StudyProgramManager;
use Illuminate\Support\Facades\Route;

// Website publik (tanpa login, boleh diindeks mesin pencari). Halaman khusus aplikasi ada di routes/app.php.
Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
Route::get('/pengumuman', [PublicSiteController::class, 'announcements'])->name('public.announcements');
Route::get('/pengumuman/{announcement:slug}', [PublicSiteController::class, 'announcement'])->name('public.announcement');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('public.sitemap');

// Notifikasi pembayaran QRIS dari payment gateway (diverifikasi tanda tangan, tanpa login).
Route::post('/webhooks/midtrans', [PaymentWebhookController::class, 'midtrans'])->middleware('throttle:60,1')->name('webhooks.midtrans');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::view('/profil', 'profile.show')->name('profile');

    Route::prefix('master')->name('master.')->middleware('permission:master.manage')->group(function () {
        Route::get('/fakultas', FacultyManager::class)->name('faculties');
        Route::get('/prodi', StudyProgramManager::class)->name('programs');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/pengguna', UserManager::class)->middleware('permission:users.manage')->name('users');
        Route::get('/peran', RoleManager::class)->middleware('permission:roles.manage')->name('roles');
        Route::get('/audit', AuditLogIndex::class)->middleware('permission:audit.view')->name('audit');
        Route::get('/pengaturan', CampusSettings::class)->middleware('permission:settings.manage')->name('settings');
        Route::get('/pengumuman', AnnouncementManager::class)->middleware('permission:announcements.manage')->name('announcements');
    });
});

// Rute khusus aplikasi ini.
require __DIR__.'/app.php';
