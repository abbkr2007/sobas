<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Security\RolePermission;
use App\Http\Controllers\Security\RoleController;
use App\Http\Controllers\Security\PermissionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\RegistrationSettingsController;
use App\Http\Controllers\Admin\PaymentHistoryController;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\SlipController;
use App\Http\Controllers\Auth\BulkUserController;
use App\Http\Controllers\ApplicantController;
use App\Http\Controllers\ConfirmationPaymentController;
use App\Http\Controllers\TuitionPaymentController;
use App\Http\Controllers\StudentIdCardController;

// Packages


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
// routes/web.php
// Route::get('/test-env', function () {
//     return response()->json([
//         'app_name' => env('APP_NAME'),
//         'env' => env('APP_ENV'),
//         'debug' => env('APP_DEBUG'),
//     ]);
// });

// Route::get('/send-test-email', function () {
//     // Send a test email
//     Mail::raw('This is a test email using Mailtrap SMTP!', function ($message) {
//         $message->to('abbkr2007@gmail.com')
//                 ->subject('Test Email');
//     });

//     return 'Test email sent successfully!';
// });


require __DIR__ . '/auth.php';

Route::get('/storage', function () {
    Artisan::call('storage:link');
});

// GET ZONE AND BRANCH MENUS
// Route::get('get-Zone', [ZoneAndBranchController::class, 'getZone']);
// Route::post('get-branch', [ZoneAndBranchController::class, 'getBranch'])->name('get-branch');
//UI Pages Routs
Route::get('/d', [HomeController::class, 'uisheet'])->name('uisheet');

Route::get('/clear', function () {

    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('config:cache');
    Artisan::call('view:clear');

    return "Cleared!";

});

    Route::get('/payment/redirect', [RegisteredUserController::class, 'redirectToGateway'])->name('payment.redirectToGateway');
    Route::get('/payment/callback', [RegisteredUserController::class, 'handleGatewayCallback'])->name('payment.callback');
    Route::get('/confirmation-payment/callback', [ConfirmationPaymentController::class, 'callback'])->name('confirmation-payment.callback');
    Route::get('/slip', [SlipController::class, 'index'])->name('slip');

    Route::group(['middleware' => 'auth:admin,web'], function () {

    Route::middleware('admin.access:admin.applicants')->group(function () {
        Route::get('/applications-data', [ApplicantController::class, 'index'])->name('applications.data');
        Route::get('/applicants', [ApplicantController::class, 'index'])->name('applicants.index');
        Route::get('/applicant/{id}', [ApplicantController::class, 'show'])->name('applicants.show');
        Route::get('/applicant/{id}/details', [ApplicantController::class, 'details'])->name('applicants.details');
        Route::post('/applicant/{id}/update-field', [ApplicantController::class, 'updateField'])->name('applicants.update-field');
        Route::post('/applicants/admit-all', [ApplicantController::class, 'admitAllPending'])->name('applicants.admit-all');
        Route::post('/applicants/{id}/update-status', [ApplicantController::class, 'updateStatus'])->name('applicants.update-status');
        Route::get('/applicant/{id}/download-biodata', [ApplicantController::class, 'downloadBiodata'])->name('applicants.download-biodata');
        Route::view('/applicants/simple', 'applicants.simple')->name('applicants.simple');
        Route::get('/applicants/export', [ApplicantController::class, 'export'])->name('applicants.export');
    });

    Route::middleware('admin.access:admin.admissions')->group(function () {
        Route::get('/admissions', [ApplicantController::class, 'admissionList'])->name('admissions.index');
        Route::get('/admissions/export', [ApplicantController::class, 'exportAdmissions'])->name('admissions.export');
        Route::post('/admissions/{id}/programme', [ApplicantController::class, 'updateOfferedProgramme'])->name('admissions.programme');
        Route::post('/admissions/{id}/confirm', [ApplicantController::class, 'confirmAdmission'])->name('admissions.confirm');
        Route::get('/applicant/{id}/admission-letter', [ApplicantController::class, 'admissionLetter'])->name('applicants.admission-letter');
        Route::get('/applicant/{id}/download-admission-letter', [ApplicantController::class, 'downloadAdmissionLetter'])->name('applicant.download-admission-letter');
    });

    Route::middleware('admin.access:admin.confirmations')->group(function () {
        Route::get('/confirmations', [ApplicantController::class, 'confirmationList'])->name('confirmations.index');
        Route::get('/confirmations/export', [ApplicantController::class, 'exportConfirmations'])->name('confirmations.export');
        Route::get('/applicant/{id}/download-confirmation-letter', [ApplicantController::class, 'downloadConfirmationLetter'])->name('applicant.download-confirmation-letter');
    });

    Route::middleware('admin.access:admin.student-id-cards')->group(function () {
        Route::get('/student-id-cards', [StudentIdCardController::class, 'index'])->name('student-id-cards.index');
        Route::get('/student-id-cards/{id}/print', [StudentIdCardController::class, 'printCard'])
            ->whereNumber('id')->name('student-id-cards.print');
    });

    Route::post('/confirmation-payment/checkout', [ConfirmationPaymentController::class, 'checkout'])->name('confirmation-payment.checkout');
    Route::post('/tuition-payment/{instalment}/checkout', [TuitionPaymentController::class, 'checkout'])
        ->where('instalment', '[012]')->name('tuition-payment.checkout');
    Route::get('/tuition-payment/callback', [TuitionPaymentController::class, 'callback'])->name('tuition-payment.callback');
    Route::get('/my-payment-history', [PaymentHistoryController::class, 'applicantIndex'])->name('my-payment-history.index');
    Route::get('/my-payment-history/pending-rechecks', [PaymentHistoryController::class, 'applicantPendingRechecks'])->name('my-payment-history.pending-rechecks');
    Route::post('/my-payment-history/{source}/{id}/recheck', [PaymentHistoryController::class, 'applicantRecheck'])->middleware('throttle:120,1')->name('my-payment-history.recheck');
    Route::get('/my-payment-history/{source}/{id}/receipt', [PaymentHistoryController::class, 'applicantReceipt'])->name('my-payment-history.receipt');

    // Application Form
    Route::get('/application', [ApplicationController::class, 'create'])->name('application.form');
    Route::post('/application-submit', [ApplicationController::class, 'store'])->name('application.submit');
    Route::get('/application-preview/{id}', [ApplicationController::class, 'show'])->name('application.preview');
    Route::get('/application/slip', [ApplicationController::class, 'slip'])->name('application.slip');
    Route::get('/applications/{id}/acknowledgment', [ApplicationController::class, 'show'])->name('applications.show');
    Route::middleware('admin.access:admin.users')->group(function () {
        Route::get('/bulk-users/create', [BulkUserController::class, 'showBulkForm'])->name('bulk-users.create');
        Route::post('/bulk-users/create', [BulkUserController::class, 'create'])->name('bulk-users.create');
        Route::delete('/users/by-session', [UserController::class, 'destroyBySession'])->name('users.destroy-by-session');
        Route::get('/users/export', [UserController::class, 'export'])->name('users.export');
        Route::get('/users/create', [BulkUserController::class, 'showBulkForm'])->name('users.create');
        Route::resource('users', UserController::class)->only(['index', 'destroy']);
        Route::post('/users/inline-update', [UserController::class, 'inlineUpdate'])->name('users.inline-update');
    });

    Route::post('/academic-sessions/create', [BulkUserController::class, 'createSession'])
        ->middleware('admin.access:admin.settings')->name('academic-sessions.create');

    Route::middleware('admin.access')->group(function () {
        Route::resource('admin-users', AdminUserController::class)->except('show');
        Route::get('/role-permission', [RolePermission::class, 'index'])->name('role.permission.list');
        Route::resource('permission', PermissionController::class);
        Route::resource('role', RoleController::class);
        Route::put('/role-permission-update', [RoleController::class, 'update'])->name('role-permission.update');
    });

    // Dashboard Routes
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');
    Route::redirect('/submit-paper', '/application')->name('submit-paper');
    Route::get('/document/history', [DocumentController::class, 'history'])->name('document.history');
    Route::get('/documents/{id}', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{id}', [DocumentController::class, 'destroy'])->name('documents.destroy');

   



    Route::post('/documents', [DocumentController::class, 'store'])->name('document.store');

    Route::prefix('admin')->middleware('admin.access:admin.payments')->group(function () {
        Route::get('/payment-history', [PaymentHistoryController::class, 'index'])->name('payment-history.index');
        Route::get('/payment-history/pending-rechecks', [PaymentHistoryController::class, 'pendingRechecks'])->name('payment-history.pending-rechecks');
        Route::post('/payment-history/{source}/{id}/recheck', [PaymentHistoryController::class, 'recheck'])->middleware('throttle:120,1')->name('payment-history.recheck');
        Route::get('/payment-history/{source}/{id}/receipt', [PaymentHistoryController::class, 'receipt'])->name('payment-history.receipt');
    });

    Route::prefix('admin')->middleware('admin.access:admin.settings')->group(function () {
        Route::get('/registration-settings', [RegistrationSettingsController::class, 'index'])->name('admin.registration.index');
        Route::post('/registration-settings/toggle', [RegistrationSettingsController::class, 'toggle'])->name('admin.registration.toggle');
        Route::post('/registration-settings/update', [RegistrationSettingsController::class, 'update'])->name('admin.registration.update');
    });



    Route::get('/documents', [HomeController::class, 'index'])->name('documents.index');


    Route::match(['get', 'post'], '/signup', [HomeController::class, 'signup'])->name('auth.signup');

   

});

//App Details Page => 'Dashboard'], function() {
Route::group(['prefix' => 'menu-style'], function () {
    //MenuStyle Page Routs
    Route::get('horizontal', [HomeController::class, 'horizontal'])->name('menu-style.horizontal');
    Route::get('dual-horizontal', [HomeController::class, 'dualhorizontal'])->name('menu-style.dualhorizontal');
    Route::get('dual-compact', [HomeController::class, 'dualcompact'])->name('menu-style.dualcompact');
    Route::get('boxed', [HomeController::class, 'boxed'])->name('menu-style.boxed');
    Route::get('boxed-fancy', [HomeController::class, 'boxedfancy'])->name('menu-style.boxedfancy');
});

//App Details Page => 'special-pages'], function() {
Route::group(['prefix' => 'special-pages'], function () {
    //Example Page Routs
    Route::get('billing', [HomeController::class, 'billing'])->name('special-pages.billing');
    Route::get('calender', [HomeController::class, 'calender'])->name('special-pages.calender');
    Route::get('kanban', [HomeController::class, 'kanban'])->name('special-pages.kanban');
    Route::get('pricing', [HomeController::class, 'pricing'])->name('special-pages.pricing');
    Route::get('rtl-support', [HomeController::class, 'rtlsupport'])->name('special-pages.rtlsupport');
    Route::get('timeline', [HomeController::class, 'timeline'])->name('special-pages.timeline');
});

//Widget Routs
Route::group(['prefix' => 'widget'], function () {
    Route::get('widget-basic', [HomeController::class, 'widgetbasic'])->name('widget.widgetbasic');
    Route::get('widget-chart', [HomeController::class, 'widgetchart'])->name('widget.widgetchart');
    Route::get('widget-card', [HomeController::class, 'widgetcard'])->name('widget.widgetcard');
});

//Maps Routs
Route::group(['prefix' => 'maps'], function () {
    Route::get('google', [HomeController::class, 'google'])->name('maps.google');
    Route::get('vector', [HomeController::class, 'vector'])->name('maps.vector');
});

//Auth pages Routs
Route::group(['prefix' => 'auth'], function () {

    Route::get('signin', [HomeController::class, 'signin'])->name('auth.signin');

    Route::get('confirmmail', [HomeController::class, 'confirmmail'])->name('auth.confirmmail');
    Route::get('lockscreen', [HomeController::class, 'lockscreen'])->name('auth.lockscreen');
    Route::get('recoverpw', [HomeController::class, 'recoverpw'])->name('auth.recoverpw');
    Route::get('userprivacysetting', [HomeController::class, 'userprivacysetting'])->name('auth.userprivacysetting');
});

//Error Page Route
Route::group(['prefix' => 'errors'], function () {
    Route::get('error404', [HomeController::class, 'error404'])->name('errors.error404');
    Route::get('error500', [HomeController::class, 'error500'])->name('errors.error500');
    Route::get('maintenance', [HomeController::class, 'maintenance'])->name('errors.maintenance');
});


//Forms Pages Routs
Route::group(['prefix' => 'forms'], function () {
    Route::get('element', [HomeController::class, 'element'])->name('forms.element');
    Route::get('wizard', [HomeController::class, 'wizard'])->name('forms.wizard');
    Route::get('validation', [HomeController::class, 'validation'])->name('forms.validation');
});


//Table Page Routs
Route::group(['prefix' => 'table'], function () {
    Route::get('bootstraptable', [HomeController::class, 'bootstraptable'])->name('table.bootstraptable');
    Route::get('datatable', [HomeController::class, 'datatable'])->name('table.datatable');
});

//Icons Page Routs
Route::group(['prefix' => 'icons'], function () {
    Route::get('solid', [HomeController::class, 'solid'])->name('icons.solid');
    Route::get('outline', [HomeController::class, 'outline'])->name('icons.outline');
    Route::get('dualtone', [HomeController::class, 'dualtone'])->name('icons.dualtone');
    Route::get('colored', [HomeController::class, 'colored'])->name('icons.colored');
});
//Extra Page Routs
Route::get('privacy-policy', [HomeController::class, 'privacypolicy'])->name('pages.privacy-policy');
Route::get('terms-of-use', [HomeController::class, 'termsofuse'])->name('pages.term-of-use');
