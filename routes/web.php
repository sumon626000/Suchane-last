<?php

use App\Http\Controllers\Admin\AdmissionCatalogueController;
use App\Http\Controllers\Admin\ApiTokenOfficeController;
use App\Http\Controllers\Admin\ApplicationReviewController;
use App\Http\Controllers\Admin\AttendanceReportController;
use App\Http\Controllers\Admin\CampusDirectoryController;
use App\Http\Controllers\Admin\CatalogueReportsController;
use App\Http\Controllers\Admin\CertificateOfficeController;
use App\Http\Controllers\Admin\CommunicationsController;
use App\Http\Controllers\Admin\MerchantPaymentController;
use App\Http\Controllers\Admin\OfficeAccountController;
use App\Http\Controllers\Admin\OfficeAuthController;
use App\Http\Controllers\Admin\OfficeUsersController;
use App\Http\Controllers\Admin\OperationsController;
use App\Http\Controllers\Admin\PortalContentController;
use App\Http\Controllers\Admin\PortalMenuController;
use App\Http\Controllers\Admin\PortalSettingsController;
use App\Http\Controllers\Admin\SmtpSettingsController;
use App\Http\Controllers\AdmissionSelectionController;
use App\Http\Controllers\ApplicationPaymentController;
use App\Http\Controllers\ApplicationTrackingController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EbtApplicationController;
use App\Http\Controllers\EbtDocumentController;
use App\Http\Controllers\LanguagePreferenceController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\PortalMediaController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\StudentAccountController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\SupportRequestController;
use App\Http\Controllers\TrainingCertificateController;
use App\Http\Middleware\EnsureAccountSession;
use App\Support\PortalSection;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/apply', fn () => to_route('account.admission-selection'))->name('apply.legacy');
Route::get('/downloads/{slug}.txt', [PublicPortalController::class, 'demoDownload'])
    ->where('slug', 'demo-[a-z0-9-]+')->name('portal.demo-download');
Route::get('/install-app', [PwaController::class, 'install'])->name('pwa.install');
Route::get('/downloads/suchana-android.apk', [PwaController::class, 'downloadAndroid'])->name('pwa.android');
Route::withoutMiddleware('web')->group(function (): void {
    Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
    Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');
    Route::get('/sw.js', [PwaController::class, 'worker'])->name('pwa.sw');
});
Route::post('/language/{locale}', LanguagePreferenceController::class)->name('language.update');
Route::get('/sitemap.xml', [PublicPortalController::class, 'sitemap'])->name('portal.sitemap');
Route::get('/portal-media/{asset}', PortalMediaController::class)->whereNumber('asset')->name('portal.media');
Route::get('/courses', [PublicPortalController::class, 'courses'])->name('courses.index');
Route::get('/courses/{code}', [PublicPortalController::class, 'course'])->name('courses.show');
Route::get('/branches', [PublicPortalController::class, 'branches'])->name('branches.index');
Route::get('/track', [ApplicationTrackingController::class, 'show'])->name('applications.track');
Route::post('/track', [ApplicationTrackingController::class, 'lookup'])->middleware('throttle:10,1')->name('applications.track.lookup');
Route::post('/support', [SupportRequestController::class, 'store'])->middleware('throttle:support-messages')->name('support.store');
Route::get('/verify', [TrainingCertificateController::class, 'verifyForm'])->name('verify');
Route::post('/verify', [TrainingCertificateController::class, 'verify'])->middleware('throttle:certificate-lookup')->name('verify.post');
Route::get('/verify/{code}', [TrainingCertificateController::class, 'verifyCode'])
    ->where('code', '[A-Za-z0-9_-]{1,128}')->middleware('throttle:certificate-lookup')->name('verify.code');
Route::get('/certificate/{number}', [TrainingCertificateController::class, 'show'])
    ->where('number', '[A-Za-z0-9_-]{1,60}')->name('certificate.show');
Route::get('/certificate/{number}/pdf', [TrainingCertificateController::class, 'pdf'])
    ->where('number', '[A-Za-z0-9_-]{1,60}')->middleware('throttle:certificate-files')->name('certificate.pdf');
Route::get('/a/{token}', [AttendanceController::class, 'capture'])->where('token', '[a-f0-9]{32}')
    ->middleware('throttle:attendance-capture')->name('attendance.capture');
Route::get('/payments/return/{provider}', [ApplicationPaymentController::class, 'returned'])
    ->whereIn('provider', ['bkash', 'nagad'])->middleware('throttle:30,1')->name('payments.return');
Route::get('/login', [StudentAccountController::class, 'loginForm'])->name('login');
Route::post('/login', [StudentAccountController::class, 'login'])->middleware('throttle:account-login')->name('login.store');
Route::get('/register', [StudentAccountController::class, 'registerForm'])->name('register');
Route::post('/register', [StudentAccountController::class, 'register'])->middleware('throttle:account-recovery')->name('register.store');
Route::get('/forgot-password', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordRecoveryController::class, 'send'])->middleware('throttle:account-recovery')->name('password.email');
Route::post('/forgot-password/code', [PasswordRecoveryController::class, 'sendCode'])->middleware('throttle:account-recovery')->name('password.code.send');
Route::get('/forgot-password/code', [PasswordRecoveryController::class, 'codeForm'])->name('password.code.form');
Route::post('/forgot-password/code/verify', [PasswordRecoveryController::class, 'resetByCode'])->middleware('throttle:account-recovery')->name('password.code.verify');
Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:account-recovery')->name('password.update');
Route::middleware(EnsureAccountSession::class)->group(function (): void {
    Route::get('/student', StudentDashboardController::class)->name('account.dashboard');
    Route::put('/student/notifications/{notification}/read', [StudentDashboardController::class, 'readNotification'])->whereNumber('notification')->name('account.notifications.read');
    Route::get('/trainer', [AttendanceController::class, 'trainer'])->name('attendance.trainer');
    Route::get('/attendance', [AttendanceController::class, 'trainer'])->name('attendance.trainer.legacy');
    Route::get('/attendance/scan', [AttendanceController::class, 'scan'])->name('attendance.scan');
    Route::post('/attendance/scan', [AttendanceController::class, 'checkIn'])->middleware('throttle:attendance-check-in')->name('attendance.check');
    Route::prefix('attendance/batches/{batch}')->whereNumber('batch')->name('attendance.')->group(function (): void {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::post('/marks', [AttendanceController::class, 'store'])->name('store');
        Route::post('/check-in', [AttendanceController::class, 'open'])->middleware('throttle:attendance-open')->name('open');
        Route::post('/close', [AttendanceController::class, 'close'])->name('close');
        Route::get('/qr', [AttendanceController::class, 'qr'])->name('qr');
    });
    Route::get('/account/admission-selection', [AdmissionSelectionController::class, 'show'])->name('account.admission-selection');
    Route::post('/account/admission-selection', [AdmissionSelectionController::class, 'store'])->name('account.admission-selection.store');
    Route::prefix('account/ebt')->name('account.ebt.')->group(function (): void {
        Route::get('/', [EbtApplicationController::class, 'index'])->name('index');
        Route::post('/', [EbtApplicationController::class, 'start'])->name('start');
        Route::prefix('{application}')->whereNumber('application')->group(function (): void {
            Route::get('/', [EbtApplicationController::class, 'edit'])->name('edit');
            Route::put('/', [EbtApplicationController::class, 'update'])->name('update');
            Route::get('/preview', [EbtApplicationController::class, 'preview'])->name('preview');
            Route::post('/submit', [EbtApplicationController::class, 'submit'])->middleware('throttle:20,1')->name('submit');
            Route::post('/payment/{provider}', [ApplicationPaymentController::class, 'start'])
                ->whereIn('provider', ['bkash', 'nagad'])->middleware('throttle:12,1')->name('payments.start');
            Route::post('/payment/{checkout}/verify', [ApplicationPaymentController::class, 'verify'])
                ->whereUuid('checkout')->middleware('throttle:12,1')->name('payments.verify');
            Route::get('/receipt', [ApplicationPaymentController::class, 'receipt'])->name('payments.receipt');
            Route::post('/uploads/{kind}', [EbtDocumentController::class, 'store'])
                ->where('kind', '[a-z_]+')->middleware('throttle:ebt-upload')->name('documents.store');
            Route::get('/documents/{document}', [EbtDocumentController::class, 'show'])->whereNumber('document')->name('documents.show');
        });
    });
    Route::get('/account', [StudentAccountController::class, 'show'])->name('account.profile');
    Route::put('/account', [StudentAccountController::class, 'update'])->name('account.profile.update');
    Route::get('/student/profile', [StudentAccountController::class, 'show'])->name('account.profile.legacy');
    Route::post('/student/profile', [StudentAccountController::class, 'update'])->name('account.profile.update-legacy');
    Route::get('/account/photo', [StudentAccountController::class, 'photo'])->name('account.photo');
    Route::post('/logout', [StudentAccountController::class, 'logout'])->name('logout');
});

Route::prefix('admin/catalogue')->name('catalogue.')->middleware(EnsureAccountSession::class.':office')->group(function (): void {
    Route::get('/directory/{directory}', [CampusDirectoryController::class, 'index'])->name('directory.index');
    Route::get('/directory/{directory}/create', [CampusDirectoryController::class, 'create'])->name('directory.create');
    Route::post('/directory/{directory}', [CampusDirectoryController::class, 'store'])->name('directory.store');
    Route::get('/directory/{directory}/{record}/edit', [CampusDirectoryController::class, 'edit'])->whereNumber('record')->name('directory.edit');
    Route::put('/directory/{directory}/{record}', [CampusDirectoryController::class, 'update'])->whereNumber('record')->name('directory.update');
    Route::delete('/directory/{directory}/{record}', [CampusDirectoryController::class, 'remove'])->whereNumber('record')->name('directory.remove');
    Route::get('/sessions', [AdmissionCatalogueController::class, 'index'])->name('sessions.index');
    Route::get('/sessions/create', [AdmissionCatalogueController::class, 'create'])->name('sessions.create');
    Route::post('/sessions', [AdmissionCatalogueController::class, 'store'])->name('sessions.store');
    Route::prefix('sessions/{session}')->whereNumber('session')->group(function (): void {
        Route::get('/', [AdmissionCatalogueController::class, 'show'])->name('sessions.show');
        Route::get('/edit', [AdmissionCatalogueController::class, 'edit'])->name('sessions.edit');
        Route::put('/', [AdmissionCatalogueController::class, 'update'])->name('sessions.update');
        Route::post('/publication', [AdmissionCatalogueController::class, 'publication'])->name('sessions.publication');
        Route::post('/versions', [AdmissionCatalogueController::class, 'storeVersion'])->name('versions.store');
        Route::post('/versions/{version}/publish', [AdmissionCatalogueController::class, 'publishVersion'])->whereNumber('version')->name('versions.publish');
        Route::post('/offerings', [AdmissionCatalogueController::class, 'storeOffering'])->name('offerings.store');
        Route::prefix('offerings/{offering}')->whereNumber('offering')->group(function (): void {
            Route::get('/', [AdmissionCatalogueController::class, 'offering'])->name('offerings.show');
            Route::put('/', [AdmissionCatalogueController::class, 'updateOffering'])->name('offerings.update');
            Route::post('/batches', [AdmissionCatalogueController::class, 'storeBatch'])->name('batches.store');
            Route::put('/batches/{batch}', [AdmissionCatalogueController::class, 'updateBatch'])->whereNumber('batch')->name('batches.update');
        });
    });
    Route::get('/reports', [CatalogueReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/{dataset}/export', [CatalogueReportsController::class, 'export'])->whereIn('dataset', ['totals', 'students', 'applications'])->name('reports.export');
});
Route::get('/{section}/{slug}', [PublicPortalController::class, 'entry'])
    ->whereIn('section', PortalSection::publicPaths())->name('portal.entry');
Route::get('/{section}', [PublicPortalController::class, 'section'])
    ->whereIn('section', PortalSection::publicPaths())->name('portal.section');

Route::prefix('admin')->name('office.')->group(function (): void {
    Route::get('/', [OfficeAuthController::class, 'loginForm'])->name('entry');
    Route::get('/login', [OfficeAuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [OfficeAuthController::class, 'login'])->middleware('throttle:account-login')->name('login.store');
    Route::get('/verification', [OfficeAuthController::class, 'challenge'])->name('challenge');
    Route::post('/verification', [OfficeAuthController::class, 'verify'])->middleware('throttle:office-challenge')->name('challenge.verify');
    Route::middleware(EnsureAccountSession::class.':office')->group(function (): void {
        Route::get('/dashboard', [OfficeAccountController::class, 'dashboard'])->name('dashboard');
        Route::get('/recovery-codes', [OfficeAuthController::class, 'recovery'])->name('recovery');
        Route::post('/logout', [OfficeAuthController::class, 'logout'])->name('logout');
        Route::get('/settings', [OfficeAccountController::class, 'settings'])->name('settings');
        Route::middleware('can:manage-office-tokens')->name('smtp.')->group(function (): void {
            Route::get('/settings/smtp', [SmtpSettingsController::class, 'index'])->name('index');
            Route::post('/settings/smtp/test', [SmtpSettingsController::class, 'test'])->middleware('throttle:3,1')->name('test');
        });
        Route::put('/settings', [OfficeAccountController::class, 'update'])->middleware('throttle:office-challenge')->name('settings.update');
        Route::get('/accounts', [OfficeUsersController::class, 'index'])->name('users');
        Route::put('/accounts/{account}', [OfficeUsersController::class, 'update'])->name('users.update');
        Route::delete('/accounts/{account}', [OfficeUsersController::class, 'remove'])->name('users.remove');
        Route::get('/audit', [OfficeAccountController::class, 'audit'])->middleware('can:view-office-audit')->name('audit');
        Route::middleware('can:manage-operations')->name('operations.')->group(function (): void {
            Route::get('/backups', [OperationsController::class, 'index'])->name('index');
            Route::post('/backups', [OperationsController::class, 'create'])->name('create');
            Route::get('/backups/{backup}/download', [OperationsController::class, 'download'])->whereUlid('backup')->name('download');
            Route::delete('/backups/{backup}', [OperationsController::class, 'remove'])->whereUlid('backup')->name('delete');
            Route::post('/operations/incidents/{incident}', [OperationsController::class, 'acknowledge'])->whereNumber('incident')->name('acknowledge');
            Route::get('/operations/health', [OperationsController::class, 'health'])->name('health');
        });
        Route::prefix('api-tokens')->name('api-tokens.')->middleware('can:manage-office-tokens')->group(function (): void {
            Route::get('/', [ApiTokenOfficeController::class, 'index'])->name('index');
            Route::post('/', [ApiTokenOfficeController::class, 'store'])->middleware('throttle:office-challenge')->name('store');
            Route::delete('/{token}', [ApiTokenOfficeController::class, 'destroy'])->whereNumber('token')->name('destroy');
        });
        Route::get('/attendance/report', [AttendanceReportController::class, 'index'])->name('attendance.report');
        Route::get('/attendance/export', [AttendanceReportController::class, 'export'])->name('attendance.export');
        Route::prefix('certificates')->name('certificates.')->middleware('can:manage-certificates')->group(function (): void {
            Route::get('/', [CertificateOfficeController::class, 'index'])->name('index');
            Route::post('/', [CertificateOfficeController::class, 'store'])->name('store');
            Route::post('/auto', [CertificateOfficeController::class, 'auto'])->name('auto');
            Route::post('/{certificate}/pdf', [CertificateOfficeController::class, 'upload'])->whereNumber('certificate')->name('upload');
            Route::put('/{certificate}/showcase', [CertificateOfficeController::class, 'showcase'])->whereNumber('certificate')->name('showcase');
        });
        Route::name('communications.')->middleware('can:manage-communications')->group(function (): void {
            Route::get('/support', [CommunicationsController::class, 'inbox'])->name('inbox');
            Route::put('/support/{ticket}', [CommunicationsController::class, 'supportStatus'])->whereNumber('ticket')->name('status');
            Route::delete('/support/{ticket}', [CommunicationsController::class, 'archive'])->whereNumber('ticket')->name('archive');
            Route::get('/communications', [CommunicationsController::class, 'index'])->name('index');
            Route::put('/communications/templates', [CommunicationsController::class, 'template'])->name('template');
            Route::post('/communications/notices/{notice}', [CommunicationsController::class, 'broadcast'])->whereNumber('notice')->name('broadcast');
            Route::post('/communications/deliveries/{delivery}/retry', [CommunicationsController::class, 'retry'])->whereNumber('delivery')->name('retry');
        });
        Route::get('/applications', [ApplicationReviewController::class, 'index'])->name('applications.index');
        Route::put('/applications/{application}/assignment', [ApplicationReviewController::class, 'assign'])->whereNumber('application')->name('applications.assign');
        Route::put('/applications/{application}/private-note', [ApplicationReviewController::class, 'privateNote'])->whereNumber('application')->name('applications.private-note');
        Route::get('/applications/export', [ApplicationReviewController::class, 'export'])->name('applications.export');
        Route::get('/applications/{application}', [ApplicationReviewController::class, 'show'])->whereNumber('application')->name('applications.show');
        Route::put('/applications/{application}', [ApplicationReviewController::class, 'update'])->whereNumber('application')->name('applications.update');
        Route::get('/applications/{application}/documents/{document}', [ApplicationReviewController::class, 'document'])
            ->whereNumber(['application', 'document'])->name('applications.documents');
        Route::prefix('payments')->name('payments.')->middleware('can:manage-payments')->group(function (): void {
            Route::get('/', [MerchantPaymentController::class, 'index'])->name('index');
            Route::get('/export', [MerchantPaymentController::class, 'export'])->name('export');
            Route::post('/providers/{provider}', [MerchantPaymentController::class, 'configure'])
                ->whereIn('provider', ['bkash', 'nagad'])->middleware('throttle:10,1')->name('configure');
            Route::post('/{attempt}/verify', [MerchantPaymentController::class, 'reconcile'])
                ->whereNumber('attempt')->middleware('throttle:15,1')->name('verify');
            Route::post('/{attempt}/refund-history', [MerchantPaymentController::class, 'refund'])
                ->whereNumber('attempt')->middleware('throttle:10,1')->name('refund');
        });
    });
});

Route::prefix('admin/portal')->name('portal-admin.')->middleware([EnsureAccountSession::class.':office', 'can:manage-portal-content'])->group(function (): void {
    Route::resource('contents', PortalContentController::class)->except(['show', 'destroy'])->parameters(['contents' => 'entry']);
    Route::get('/contents/{entry}/preview', [PortalContentController::class, 'preview'])->name('contents.preview');
    Route::delete('/contents/{entry}', [PortalContentController::class, 'archive'])->name('contents.archive');
    Route::put('/contents/{entry}/assets/{asset}', [PortalContentController::class, 'updateAsset'])->name('contents.assets.update');
    Route::delete('/contents/{entry}/assets/{asset}', [PortalContentController::class, 'removeAsset'])->name('contents.assets.remove');
    Route::get('/menu', [PortalMenuController::class, 'index'])->name('menu.index');
    Route::post('/menu', [PortalMenuController::class, 'store'])->name('menu.store');
    Route::put('/menu/{item}', [PortalMenuController::class, 'update'])->name('menu.update');
    Route::get('/settings', [PortalSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [PortalSettingsController::class, 'update'])->name('settings.update');
});
