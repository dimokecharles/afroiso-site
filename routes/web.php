<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// Public website
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/about', [SiteController::class, 'about'])->name('about');
Route::get('/consulting', [SiteController::class, 'consulting'])->name('consulting');
Route::get('/courses', [SiteController::class, 'courses'])->name('courses.index');
Route::permanentRedirect('/courses/lead-auditor', '/courses/internal-auditor');
Route::get('/courses/{course}', [SiteController::class, 'course'])->name('courses.show');
Route::get('/publications', [SiteController::class, 'publications'])->name('publications');
Route::get('/verify', [SiteController::class, 'verify'])->name('verify')->middleware('throttle:30,1');
Route::get('/contact', [SiteController::class, 'contact'])->name('contact');
// Enrol on a course or buy a publication, then pay on the order's private pay page
Route::get('/courses/{course}/enrol', [CheckoutController::class, 'enrol'])->name('enrol.create');
Route::post('/courses/{course}/enrol', [CheckoutController::class, 'storeEnrolment'])->name('enrol.store')->middleware('throttle:10,1');
Route::get('/publications/{publication}/buy', [CheckoutController::class, 'buy'])->name('buy.create');
Route::post('/publications/{publication}/buy', [CheckoutController::class, 'storeOrder'])->name('buy.store')->middleware('throttle:10,1');
Route::get('/pay/{order:token}', [CheckoutController::class, 'show'])->name('pay.show');
Route::post('/pay/{order:token}', [CheckoutController::class, 'pay'])->name('pay.process')->middleware('throttle:20,1');

Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('sitemap');
Route::post('/contact', [SiteController::class, 'sendEnquiry'])->name('contact.send')->middleware('throttle:5,1');
Route::get('/{policy}', [SiteController::class, 'policy'])
    ->whereIn('policy', ['privacy-policy', 'terms', 'refund-policy'])
    ->name('policy');

// Admin panel
Route::prefix('admin')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1');

    Route::middleware(['auth', 'area:self'])->name('admin.')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('account', [Admin\AccountController::class, 'edit'])->name('account');
        Route::put('account', [Admin\AccountController::class, 'update'])->name('account.update');
        Route::post('notes', [Admin\NoteController::class, 'store'])->name('notes.store');

        // Each group below is one area of the panel. A staff member's role decides which areas they can open.
        Route::middleware('area:content')->group(function () {
            Route::resource('courses', Admin\CourseController::class)->except('show');
            Route::post('courses/{course}/intakes', [Admin\IntakeController::class, 'store'])->name('intakes.store');
            Route::put('intakes/{intake}', [Admin\IntakeController::class, 'update'])->name('intakes.update');
            Route::delete('intakes/{intake}', [Admin\IntakeController::class, 'destroy'])->name('intakes.destroy');
            Route::resource('publications', Admin\PublicationController::class)->except('show');
            Route::resource('certificates', Admin\CertificateController::class)->except('show');
            Route::get('certificates/{certificate}/qr', [Admin\CertificateController::class, 'qr'])->name('certificates.qr');
            Route::get('texts', [Admin\TextController::class, 'index'])->name('texts.index');
            Route::post('texts/publish', [Admin\TextController::class, 'publish'])->name('texts.publish');
            Route::get('texts/{key}', [Admin\TextController::class, 'edit'])->name('texts.edit');
            Route::put('texts/{key}', [Admin\TextController::class, 'update'])->name('texts.update');
        });
        Route::middleware('area:enquiries')->group(function () {
            Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
            Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
            Route::post('enquiries/{enquiry}/reply', [Admin\MessageController::class, 'reply'])->name('enquiries.reply');
            Route::post('enquiries/{enquiry}/received', [Admin\MessageController::class, 'received'])->name('enquiries.received');
            Route::post('enquiries/{enquiry}/done', [Admin\MessageController::class, 'done'])->name('enquiries.done');
        });
        Route::middleware('area:contacts')->group(function () {
            Route::resource('contacts', Admin\ContactController::class)->except('destroy');
        });
        Route::middleware('area:enrolments')->group(function () {
            Route::get('enrolments', [Admin\EnrolmentController::class, 'index'])->name('enrolments.index');
        });
        Route::middleware('area:consulting')->group(function () {
            Route::resource('projects', Admin\ProjectController::class)->except('destroy');
        });
        Route::middleware('area:payments')->group(function () {
            Route::get('orders/reconciliation', [Admin\ReconciliationController::class, 'index'])->name('orders.reconciliation');
            Route::get('orders/reconciliation/export', [Admin\ReconciliationController::class, 'export'])->name('orders.export');
            Route::resource('orders', Admin\OrderController::class)->only(['index', 'create', 'store', 'show', 'update']);
            Route::post('orders/{order}/send', [Admin\OrderController::class, 'send'])->name('orders.send');
        });
        Route::middleware('area:staff')->group(function () {
            Route::resource('staff', Admin\StaffController::class)->except(['show', 'destroy']);
        });
    });
});
