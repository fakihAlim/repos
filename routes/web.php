<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DocumentViewerController;
use App\Http\Controllers\OaiPmhController;
use App\Http\Controllers\PublicRepositoryController;
use App\Livewire\Admin\PortalSettings;
use App\Livewire\Admin\SystemSettings;
use App\Livewire\Dashboard\UserDashboard;
use App\Livewire\Staff\ReviewSubmission;
use App\Livewire\Staff\ValidationQueue;
use App\Livewire\Submissions\JurnalForm;
use App\Livewire\Submissions\SkripsiForm;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicRepositoryController::class, 'index'])
    ->middleware('throttle:search')
    ->name('home');

Route::get('/faq', [PublicRepositoryController::class, 'faq'])->name('public.faq');
Route::get('/kontak', [PublicRepositoryController::class, 'contact'])->name('public.contact');
Route::get('/portal-banner', [PublicRepositoryController::class, 'bannerImage'])->name('portal.banner');

Route::get('/works/{submission:uuid}', [PublicRepositoryController::class, 'show'])
    ->name('works.show');

Route::get('/works/{submission:uuid}/files/{documentFile:uuid}/pdf', [PublicRepositoryController::class, 'publicPdf'])
    ->name('works.public-pdf');

Route::get('/viewer/{documentFile:uuid}', [DocumentViewerController::class, 'show'])
    ->name('viewer.show');

Route::post('/viewer/{documentFile:uuid}/sign-page', [DocumentViewerController::class, 'signPage'])
    ->middleware('throttle:document-stream')
    ->name('documents.sign-page');

Route::get('/documents/{documentFile:uuid}/page/{page}', [DocumentViewerController::class, 'streamPage'])
    ->whereNumber('page')
    ->middleware(['signed', 'throttle:document-stream'])
    ->name('documents.page');

Route::get('/verify/{uuid}', [CertificateController::class, 'verify'])
    ->name('certificates.verify');

Route::get('/oai-pmh', [OaiPmhController::class, 'handle'])
    ->middleware('throttle:search')
    ->name('oai-pmh');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', UserDashboard::class)->name('dashboard');

    Route::get('/submissions/skripsi/create', SkripsiForm::class)->name('submissions.skripsi.create');
    Route::get('/submissions/skripsi/{submission:uuid}/edit', SkripsiForm::class)->name('submissions.skripsi.edit');

    Route::get('/submissions/jurnal/create', JurnalForm::class)->name('submissions.jurnal.create');
    Route::get('/submissions/jurnal/{submission:uuid}/edit', JurnalForm::class)->name('submissions.jurnal.edit');

    Route::get('/certificates/{certificate:uuid}/download', [CertificateController::class, 'download'])
        ->name('certificates.download');

    Route::middleware(['role:petugas_perpus|super_admin', 'admin.ip'])->group(function (): void {
        Route::get('/staff/queue', ValidationQueue::class)->name('staff.queue');
        Route::get('/staff/review/{submission:uuid}', ReviewSubmission::class)->name('staff.review');
        Route::get('/admin/settings', SystemSettings::class)->name('admin.settings');
        Route::get('/admin/portal', PortalSettings::class)->name('admin.portal');
    });
});
