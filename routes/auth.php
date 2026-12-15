<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

//email test
use Illuminate\Support\Facades\Mail;
use App\Mail\SomeMail;

// Route::get('/test-email', function () {
//     Mail::to('abbkr2007@gmail.com')->send(new SomeMail());
//     return 'Email sent!';
// });

//email test
Route::get('/', [RegisteredUserController::class, 'create'])
    ->middleware('guest:admin,web')
    ->name('register');

Route::post('/', [RegisteredUserController::class, 'store']);

Route::get('/payment/callback', [RegisteredUserController::class, 'handleGatewayCallback'])
    ->middleware('guest:admin,web')
    ->name('payment.callback');

Route::get('/payment/redirect', [RegisteredUserController::class, 'redirectToGateway'])
    ->middleware('guest:admin,web')
    ->name('payment.redirectToGateway');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])
                ->middleware('guest:admin,web')
                ->name('login');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])
                ->middleware('guest:admin,web');

Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
                ->middleware('guest:admin,web')
                ->name('password.request');

Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
                ->middleware('guest:admin,web')
                ->name('password.email');

Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
                ->middleware('guest:admin,web')
                ->name('password.reset');

Route::post('/reset-password', [NewPasswordController::class, 'store'])
                ->middleware('guest:admin,web')
                ->name('password.update');

Route::get('/verify-email', [EmailVerificationPromptController::class, '__invoke'])
                ->middleware('auth:admin,web')
                ->name('verification.notice');

Route::get('/verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
                ->middleware(['auth:admin,web', 'signed', 'throttle:6,1'])
                ->name('verification.verify');

Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
                ->middleware(['auth:admin,web', 'throttle:6,1'])
                ->name('verification.send');

Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])
                ->middleware('auth:admin,web')
                ->name('password.confirm');

Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store'])
                ->middleware('auth:admin,web');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
                ->middleware('auth:admin,web')
                ->name('logout');
                
