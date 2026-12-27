<?php

use App\Http\Controllers\Admin\AssessmentRegulationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentMonitoringController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SchoolDriveController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OperatorInviteController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Operator\ArchiveDriveController;
use App\Http\Controllers\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\Operator\PredictionWizardController;
use App\Http\Controllers\Operator\StandbyController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('operator.dashboard');
    }

    return view('welcome');
})->name('home');

// Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
    Route::get('/sso/login', [SsoController::class, 'redirect'])->name('sso.login');
    Route::get('/auth/redirect', [SsoController::class, 'redirect'])->name('sso.redirect');
});

Route::get('/sso/callback', [SsoController::class, 'callback'])->name('sso.callback');
Route::get('/auth/callback', [SsoController::class, 'callback'])->name('sso.auth-callback');
Route::get('/invite/{token}', [OperatorInviteController::class, 'show'])->name('operator.invite.show');
Route::post('/invite/{token}', [OperatorInviteController::class, 'claim'])->name('operator.invite.claim');

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Shared In-App Notifications (Async Admin <-> Operator Alerts)
Route::middleware('auth')
    ->prefix('notifications')
    ->as('notifications.')
    ->group(function (): void {
        Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
        Route::get('/{id}/open', [NotificationController::class, 'open'])->name('open');
    });

// Administrator Routes
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->as('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/workflow/step-4', [DashboardController::class, 'completeWorkflowStep4'])->name('workflow.step4');

        // Profil & Keamanan Akun Administrator Yayasan
        Route::prefix('profile')->as('profile.')->group(function (): void {
            Route::get('/', [ProfileController::class, 'edit'])->name('edit');
            Route::put('/', [ProfileController::class, 'update'])->name('update');
            Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        });

        // Manajemen Akun Operator & Serah Terima Unit Sekolah
        Route::post('operators/sync-mdm', [OperatorController::class, 'syncMdm'])
            ->name('operators.sync-mdm');
        Route::post('operators/handover', [OperatorController::class, 'handover'])
            ->name('operators.handover');
        Route::post('operators/{operator}/invite', [OperatorController::class, 'regenerateInvite'])
            ->name('operators.invite');
        Route::resource('operators', OperatorController::class)->except(['show']);
        Route::patch('operators/{operator}/toggle-status', [OperatorController::class, 'toggleStatus'])
            ->name('operators.toggle-status');

        // Monitoring Dokumen Operator (Khusus Prediksi Akreditasi)
        Route::prefix('monitoring')->as('monitoring.')->group(function (): void {
            Route::get('/', [DocumentMonitoringController::class, 'index'])->name('index');
            Route::get('/predictions/{prediction}', [DocumentMonitoringController::class, 'showPrediction'])->name('prediction.show');
            Route::get('/predictions/{prediction}/report', [DocumentMonitoringController::class, 'reportPrediction'])->name('prediction.report');
            Route::get('/{document}', [DocumentMonitoringController::class, 'show'])->name('show');
            Route::patch('/{document}/status', [DocumentMonitoringController::class, 'updateStatus'])->name('update-status');
            Route::get('/{document}/download', [DocumentMonitoringController::class, 'download'])->name('download');
            Route::get('/{document}/preview', [DocumentMonitoringController::class, 'preview'])->name('preview');
        });

        // Drive Sekolah per Lembaga (Hanya Pantau / Read-Only, Tanpa Upload/Edit/Hapus)
        Route::prefix('drive-sekolah')->as('drives.')->group(function (): void {
            Route::get('/', [SchoolDriveController::class, 'index'])->name('index');
            Route::get('/{unit}/files/{file}/preview', [SchoolDriveController::class, 'previewFile'])->name('files.preview');
            Route::get('/{unit}/files/{file}/download', [SchoolDriveController::class, 'downloadFile'])->name('files.download');
        });

        // Peraturan Penilaian BAN-PDM (Upload Otomatis / Manual, Review & Pengesahan, Riwayat)
        Route::resource('regulations', AssessmentRegulationController::class)->except(['show']);
        Route::get('regulations/{regulation}/review', [AssessmentRegulationController::class, 'review'])
            ->name('regulations.review');
        Route::put('regulations/{regulation}/structure', [AssessmentRegulationController::class, 'saveStructure'])
            ->name('regulations.save-structure');
        Route::patch('regulations/{regulation}/activate', [AssessmentRegulationController::class, 'activate'])
            ->name('regulations.activate');
        Route::get('regulations/{regulation}/download', [AssessmentRegulationController::class, 'download'])
            ->name('regulations.download');
        Route::get('regulations/{regulation}/preview', [AssessmentRegulationController::class, 'preview'])
            ->name('regulations.preview');
    });

// Operator Portal Routes (Strictly Isolated Per Operator + Per-Unit Logo Theme Branding)
Route::middleware(['auth', 'operator'])
    ->prefix('operator')
    ->as('operator.')
    ->group(function (): void {
        Route::get('/dashboard', [OperatorDashboardController::class, 'index'])->name('dashboard');
        Route::get('/standby', [StandbyController::class, 'index'])->name('standby');

        // Internal Yayasan Private Drive Archive (Strict per-operator isolation, zero Admin access)
        Route::prefix('drive')->as('drive.')->group(function (): void {
            Route::get('/', [ArchiveDriveController::class, 'index'])->name('index');
            Route::post('/folders', [ArchiveDriveController::class, 'storeFolder'])->name('folders.store');
            Route::put('/folders/{folder}', [ArchiveDriveController::class, 'updateFolder'])->name('folders.update');
            Route::delete('/folders/{folder}', [ArchiveDriveController::class, 'destroyFolder'])->name('folders.destroy');
            Route::post('/files', [ArchiveDriveController::class, 'uploadFile'])->name('files.store');
            Route::get('/files/{file}/preview', [ArchiveDriveController::class, 'previewFile'])->name('files.preview');
            Route::get('/files/{file}/download', [ArchiveDriveController::class, 'downloadFile'])->name('files.download');
            Route::delete('/files/{file}', [ArchiveDriveController::class, 'destroyFile'])->name('files.destroy');
        });

        // Guided BAN-PDM Prediction Wizard & SAW History
        Route::prefix('prediksi')->as('predictions.')->group(function (): void {
            Route::get('/', [PredictionWizardController::class, 'index'])->name('index');
            Route::post('/mulai', [PredictionWizardController::class, 'start'])->name('start');
            Route::get('/{prediction}/dokumen', [PredictionWizardController::class, 'documentsStep'])->name('documents');
            Route::post('/{prediction}/dokumen', [PredictionWizardController::class, 'saveComponentDocuments'])->name('documents.save');
            Route::get('/{prediction}/pertanyaan', [PredictionWizardController::class, 'questionsStep'])->name('questions');
            Route::post('/{prediction}/pertanyaan', [PredictionWizardController::class, 'saveComponentQuestions'])->name('questions.save');
            Route::get('/{prediction}/berkas/{document}/preview', [PredictionWizardController::class, 'previewDocument'])->name('document-preview');
            Route::delete('/{prediction}/berkas/{document}', [PredictionWizardController::class, 'destroyDocument'])->name('document-destroy');
        });

        // Prediction History & In-Place Component Repair
        Route::get('/riwayat', [PredictionWizardController::class, 'history'])->name('predictions.history');
        Route::get('/riwayat/{prediction}', [PredictionWizardController::class, 'show'])->name('predictions.show');
        Route::get('/riwayat/{prediction}/report', [PredictionWizardController::class, 'report'])->name('predictions.report');
        Route::patch('/riwayat/{prediction}/arsip', [PredictionWizardController::class, 'archive'])->name('predictions.archive');
        Route::patch('/riwayat/{prediction}/pulihkan', [PredictionWizardController::class, 'restore'])->name('predictions.restore');
        Route::delete('/riwayat/{prediction}', [PredictionWizardController::class, 'destroy'])->name('predictions.destroy');
    });
