<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClinicalController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebsiteController::class, 'home'])->name('home');
foreach (['about', 'departments', 'doctors', 'services', 'contact', 'faq', 'privacy', 'terms', 'emergency'] as $page) {
    Route::get('/'.$page, [WebsiteController::class, 'page'])->defaults('page', $page)->name('site.'.$page);
}
Route::get('/doctors/{doctor}', [WebsiteController::class, 'doctor'])->name('site.doctor');
Route::get('/media/{file}', [WebsiteController::class, 'image'])->where('file', '[A-Za-z0-9]+\.(jpe?g|png|webp)')->name('media');
Route::post('/contact', [WebsiteController::class, 'contact'])->middleware('throttle:4,1')->name('contact.send');
Route::get('/book', [AppointmentController::class, 'form'])->name('booking');
Route::get('/availability/{doctor}', [AppointmentController::class, 'slots'])->middleware('throttle:60,1')->name('slots');
Route::post('/payments/paystack/webhook', [BillingController::class, 'webhook'])->middleware('throttle:120,1')->name('paystack.webhook');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginPage'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:hospital-login')->name('login.store');
    Route::get('/register', [AuthController::class, 'registerPage'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::view('/forgot-password', 'auth.forgot')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:4,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset', compact('token')))->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:4,1')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('role')->prefix('portal')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        foreach (['administrator', 'doctor', 'nurse', 'receptionist', 'patient'] as $role) {
            Route::get('/'.$role, [DashboardController::class, 'show'])->middleware('role:'.$role)->name('dashboard.'.$role);
        }
        Route::get('/account', [AccountController::class, 'profile'])->name('account');
        Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
        Route::put('/account/password', [AccountController::class, 'password'])->middleware('throttle:6,1')->name('account.password');
        Route::get('/notifications', [AccountController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [AccountController::class, 'readNotifications'])->name('notifications.read');

        Route::middleware('role:administrator,doctor,nurse,receptionist,patient')->group(function () {
            Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
            Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
        });
        Route::middleware('role:administrator,receptionist,patient')->patch('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');

        Route::middleware('role:administrator,receptionist,doctor,patient')->group(function () {
            Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
            Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->whereNumber('appointment')->name('appointments.show');
            Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'status'])->name('appointments.status');
        });
        Route::middleware(['role:administrator,receptionist,patient', 'throttle:20,1'])
            ->post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');

        Route::middleware('role:administrator,receptionist')->group(function () {
            Route::view('/patients/new/register', 'portal.patient-create')->name('patients.create');
            Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
            Route::get('/appointments/new', [AppointmentController::class, 'staffForm'])->name('appointments.create');
            Route::patch('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('appointments.reschedule');
        });

        Route::middleware('role:doctor,nurse,patient')->group(function () {
            Route::get('/clinical', [ClinicalController::class, 'index'])->name('clinical');
            Route::get('/records/{record}', [ClinicalController::class, 'record'])->name('records.show');
            Route::get('/records/{record}/attachment', [ClinicalController::class, 'attachment'])->name('records.attachment');
            Route::get('/prescriptions/{prescription}', [ClinicalController::class, 'prescription'])->name('prescriptions.show');
        });
        Route::middleware('role:doctor')->group(function () {
            Route::post('/account/schedule', [AccountController::class, 'schedule'])->name('account.schedule');
            Route::put('/appointments/{appointment}/record', [ClinicalController::class, 'save'])->name('records.save');
            Route::post('/appointments/{appointment}/prescriptions', [ClinicalController::class, 'prescribe'])->name('prescriptions.store');
            Route::patch('/patients/{patient}/history', [ClinicalController::class, 'history'])->name('patients.history');
        });
        Route::post('/patients/{patient}/nursing', [ClinicalController::class, 'nursing'])->middleware('role:nurse')->name('nursing.store');

        Route::middleware('role:administrator,receptionist,patient')->group(function () {
            Route::get('/billing', [BillingController::class, 'index'])->name('billing');
            Route::get('/invoices/{invoice}', [BillingController::class, 'show'])->whereNumber('invoice')->name('invoices.show');
            Route::get('/payments/{payment}/receipt', [BillingController::class, 'receipt'])->name('payments.receipt');
        });
        Route::post('/invoices/{invoice}/checkout', [BillingController::class, 'checkout'])->middleware(['role:patient', 'throttle:12,1'])->name('paystack.checkout');
        Route::get('/payments/paystack/callback', [BillingController::class, 'callback'])->middleware(['role:patient,administrator', 'throttle:25,1'])->name('paystack.callback');

        Route::middleware('role:administrator')->group(function () {
            Route::post('/patients/{patient}/link', [PatientController::class, 'link'])->name('patients.link');
            Route::get('/invoices/new', [BillingController::class, 'form'])->name('invoices.create');
            Route::post('/invoices', [BillingController::class, 'store'])->name('invoices.store');
            Route::post('/invoices/{invoice}/payment', [BillingController::class, 'offline'])->name('payments.offline');
            Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
            Route::get('/staff/new', [StaffController::class, 'form'])->name('staff.create');
            Route::get('/staff/{member}', [StaffController::class, 'form'])->whereNumber('member')->name('staff.edit');
            Route::post('/staff/{member?}', [StaffController::class, 'save'])->name('staff.save');
            Route::post('/nurses/{nurse}/assign', [StaffController::class, 'assign'])->name('nurses.assign');
            Route::post('/doctors/{doctor}/schedule', [StaffController::class, 'schedule'])->name('staff.schedule');
            Route::get('/departments', [ContentController::class, 'departments'])->name('departments.index');
            Route::post('/departments/{department?}', [ContentController::class, 'department'])->name('departments.save');
            Route::delete('/departments/{department}', [ContentController::class, 'deleteDepartment'])->name('departments.delete');
            Route::get('/content', [ContentController::class, 'content'])->name('content.index');
            Route::post('/content/{entry?}', [ContentController::class, 'entry'])->name('content.save');
            Route::delete('/content/{entry}', [ContentController::class, 'deleteEntry'])->name('content.delete');
            Route::get('/settings', [ContentController::class, 'settings'])->name('settings');
            Route::post('/settings', [ContentController::class, 'updateSettings'])->name('settings.update');
            Route::get('/reports', [ReportController::class, 'show'])->name('reports');
            Route::get('/inbox', [DashboardController::class, 'inbox'])->name('inbox');
        });
    });
});
