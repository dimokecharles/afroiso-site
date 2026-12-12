<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\Student;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// Public website
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/about', [SiteController::class, 'about'])->name('about');
Route::get('/consulting', [SiteController::class, 'consulting'])->name('consulting');
Route::get('/search', [SearchController::class, 'index'])->name('search')->middleware('throttle:60,1');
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
Route::post('/pay/{order:token}/coupon', [CheckoutController::class, 'coupon'])->name('pay.coupon')->middleware('throttle:10,1,coupon');
Route::post('/pay/{order:token}/free', [CheckoutController::class, 'free'])->name('pay.free')->middleware('throttle:10,1,pay-free');
Route::post('/pay/{order:token}/proof', [CheckoutController::class, 'proof'])->name('pay.proof')->middleware('throttle:6,1,pay-proof');

// Team packages: a company buys seats on a course and invites its staff
Route::get('/team-packages/{package}', [TeamController::class, 'show'])->name('team.buy');
Route::post('/team-packages/{package}', [TeamController::class, 'store'])->name('team.store')->middleware('throttle:10,1,team-buy');
Route::get('/team/{purchase:token}', [TeamController::class, 'manage'])->name('team.manage');
Route::post('/team/{purchase:token}/members', [TeamController::class, 'invite'])->name('team.invite')->middleware('throttle:30,1,team-invite');
Route::post('/team/{purchase:token}/members/{seat}/resend', [TeamController::class, 'resend'])->name('team.resend')->middleware('throttle:10,1,team-resend');
Route::delete('/team/{purchase:token}/members/{seat}', [TeamController::class, 'remove'])->name('team.remove');

// Student registration and the student portal
Route::get('/register', [RegistrationController::class, 'create'])->name('register.create');
Route::post('/register', [RegistrationController::class, 'store'])->name('register.store')->middleware('throttle:10,1,register');
Route::get('/register/{application:token}', [RegistrationController::class, 'show'])->name('register.status');
Route::post('/register/{application:token}/verify', [RegistrationController::class, 'verify'])->name('register.verify')->middleware('throttle:10,1,register-verify');
Route::post('/register/{application:token}/resend', [RegistrationController::class, 'resend'])->name('register.resend')->middleware('throttle:5,1,register-resend');
Route::post('/register/{application:token}/documents', [RegistrationController::class, 'addDocuments'])->name('register.documents')->middleware('throttle:10,1');
Route::prefix('student')->name('student.')->group(function () {
    Route::get('/login', [Student\AuthController::class, 'show'])->name('login');
    Route::post('/login', [Student\AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1,student-login');
    Route::get('/forgot-password', [Student\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [Student\PasswordResetController::class, 'email'])->name('password.email')->middleware('throttle:5,1,student-forgot');
    Route::get('/reset-password/{token}', [Student\PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [Student\PasswordResetController::class, 'update'])->name('password.store')->middleware('throttle:10,1,student-reset');
    Route::middleware(['auth:student', 'student.active'])->group(function () {
        Route::post('/logout', [Student\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [Student\PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/courses/{course}', [Student\CourseController::class, 'show'])->name('course');
        Route::get('/lessons/{lesson}', [Student\CourseController::class, 'lesson'])->name('lesson');
        Route::post('/lessons/{lesson}/complete', [Student\CourseController::class, 'complete'])->name('lesson.complete');
        Route::get('/files/{file}', [Student\CourseController::class, 'file'])->name('file');
        Route::get('/assignments/{assignment}', [Student\AssignmentController::class, 'show'])->name('assignment');
        Route::post('/assignments/{assignment}', [Student\AssignmentController::class, 'submit'])->name('assignment.submit')->middleware('throttle:10,1,assignment');
        Route::get('/submissions/{submission}/file', [Student\AssignmentController::class, 'file'])->name('submission.file');
        Route::get('/quizzes/{quiz}', [Student\QuizController::class, 'show'])->name('quiz');
        Route::post('/quizzes/{quiz}/start', [Student\QuizController::class, 'start'])->name('quiz.start');
        Route::post('/quizzes/{quiz}', [Student\QuizController::class, 'submit'])->name('quiz.submit')->middleware('throttle:20,1,quiz');
        Route::get('/quiz-results/{attempt}', [Student\QuizController::class, 'result'])->name('quiz.result');
        Route::get('/certificates/{certificate}', [Student\PortalController::class, 'certificate'])->name('certificate');
        Route::get('/messages', [Student\MessageController::class, 'index'])->name('messages');
        Route::post('/messages', [Student\MessageController::class, 'store'])->name('messages.store')->middleware('throttle:10,1,student-message');
        Route::get('/messages/{conversation}', [Student\MessageController::class, 'show'])->name('messages.show');
        Route::post('/messages/{conversation}', [Student\MessageController::class, 'reply'])->name('messages.reply')->middleware('throttle:20,1,student-reply');
        Route::get('/announcements', [Student\PortalController::class, 'announcements'])->name('announcements');
        Route::get('/profile', [Student\PortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [Student\PortalController::class, 'updateProfile'])->name('profile.update');
        Route::put('/password', [Student\PortalController::class, 'updatePassword'])->name('password.update');
    });
});

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::post('/newsletter', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe')->middleware('throttle:6,1,newsletter');
Route::get('/newsletter/unsubscribe/{subscriber:token}', [NewsletterController::class, 'confirm'])->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{subscriber:token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe.confirm')->middleware('throttle:10,1,newsletter-leave');

Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('sitemap');
Route::post('/contact', [SiteController::class, 'sendEnquiry'])->name('contact.send')->middleware('throttle:5,1');
Route::get('/{policy}', [SiteController::class, 'policy'])
    ->whereIn('policy', ['privacy-policy', 'terms', 'refund-policy'])
    ->name('policy');

// Admin panel
Route::prefix('admin')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:10,1');
    Route::get('/two-factor-challenge', [Admin\AuthController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [Admin\AuthController::class, 'verifyChallenge'])->name('two-factor.verify')->middleware('throttle:10,1');

    Route::middleware(['auth:web', 'area:self'])->name('admin.')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('account', [Admin\AccountController::class, 'edit'])->name('account');
        Route::put('account', [Admin\AccountController::class, 'update'])->name('account.update');
        Route::put('account/profile', [Admin\AccountController::class, 'updateProfile'])->name('account.profile');
        Route::get('two-factor', [Admin\TwoFactorController::class, 'show'])->name('two-factor.show');
        Route::post('two-factor', [Admin\TwoFactorController::class, 'confirm'])->name('two-factor.confirm')->middleware('throttle:10,1');
        Route::post('two-factor/recovery-codes', [Admin\TwoFactorController::class, 'regenerate'])->name('two-factor.regenerate')->middleware('throttle:10,1');
        Route::delete('two-factor', [Admin\TwoFactorController::class, 'disable'])->name('two-factor.disable')->middleware('throttle:10,1');
        Route::post('notes', [Admin\NoteController::class, 'store'])->name('notes.store');

        // Each group below is one area of the panel. A staff member's role decides which areas they can open.
        Route::middleware('area:content')->group(function () {
            Route::resource('courses', Admin\CourseController::class)->except('show');
            Route::get('courses/{course}/content', [Admin\ContentController::class, 'index'])->name('content.index');
            Route::post('courses/{course}/modules', [Admin\ContentController::class, 'storeModule'])->name('modules.store');
            Route::put('modules/{module}', [Admin\ContentController::class, 'updateModule'])->name('modules.update');
            Route::delete('modules/{module}', [Admin\ContentController::class, 'destroyModule'])->name('modules.destroy');
            Route::get('modules/{module}/lessons/create', [Admin\ContentController::class, 'createLesson'])->name('lessons.create');
            Route::post('modules/{module}/lessons', [Admin\ContentController::class, 'storeLesson'])->name('lessons.store');
            Route::get('lessons/{lesson}/edit', [Admin\ContentController::class, 'editLesson'])->name('lessons.edit');
            Route::put('lessons/{lesson}', [Admin\ContentController::class, 'updateLesson'])->name('lessons.update');
            Route::delete('lessons/{lesson}', [Admin\ContentController::class, 'destroyLesson'])->name('lessons.destroy');
            Route::get('lesson-files/{file}', [Admin\ContentController::class, 'file'])->name('lesson-files.show');
            Route::delete('lesson-files/{file}', [Admin\ContentController::class, 'destroyFile'])->name('lesson-files.destroy');
            Route::get('courses/{course}/assignments/create', [Admin\AssignmentController::class, 'create'])->name('assignments.create');
            Route::post('courses/{course}/assignments', [Admin\AssignmentController::class, 'store'])->name('assignments.store');
            Route::get('assignments/{assignment}/edit', [Admin\AssignmentController::class, 'edit'])->name('assignments.edit');
            Route::put('assignments/{assignment}', [Admin\AssignmentController::class, 'update'])->name('assignments.update');
            Route::delete('assignments/{assignment}', [Admin\AssignmentController::class, 'destroy'])->name('assignments.destroy');
            Route::get('courses/{course}/quizzes/create', [Admin\QuizController::class, 'create'])->name('quizzes.create');
            Route::post('courses/{course}/quizzes', [Admin\QuizController::class, 'store'])->name('quizzes.store');
            Route::get('quizzes/{quiz}/edit', [Admin\QuizController::class, 'edit'])->name('quizzes.edit');
            Route::put('quizzes/{quiz}', [Admin\QuizController::class, 'update'])->name('quizzes.update');
            Route::delete('quizzes/{quiz}', [Admin\QuizController::class, 'destroy'])->name('quizzes.destroy');
            Route::post('quizzes/{quiz}/questions', [Admin\QuizController::class, 'storeQuestion'])->name('questions.store');
            Route::get('questions/{question}/edit', [Admin\QuizController::class, 'editQuestion'])->name('questions.edit');
            Route::put('questions/{question}', [Admin\QuizController::class, 'updateQuestion'])->name('questions.update');
            Route::delete('questions/{question}', [Admin\QuizController::class, 'destroyQuestion'])->name('questions.destroy');
            Route::post('courses/{course}/intakes', [Admin\IntakeController::class, 'store'])->name('intakes.store');
            Route::put('intakes/{intake}', [Admin\IntakeController::class, 'update'])->name('intakes.update');
            Route::delete('intakes/{intake}', [Admin\IntakeController::class, 'destroy'])->name('intakes.destroy');
            Route::resource('publications', Admin\PublicationController::class)->except('show');
            Route::resource('posts', Admin\PostController::class)->except('show');
            Route::resource('testimonials', Admin\TestimonialController::class)->except('show');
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
        Route::middleware('area:marking')->group(function () {
            Route::get('student-messages', [Admin\StudentMessageController::class, 'index'])->name('student-messages.index');
            Route::get('student-messages/{conversation}', [Admin\StudentMessageController::class, 'show'])->name('student-messages.show');
            Route::post('student-messages/{conversation}', [Admin\StudentMessageController::class, 'reply'])->name('student-messages.reply');
            Route::get('announcements', [Admin\AnnouncementController::class, 'index'])->name('announcements.index');
            Route::post('announcements', [Admin\AnnouncementController::class, 'store'])->name('announcements.store');
            Route::delete('announcements/{announcement}', [Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
            Route::get('marking', [Admin\MarkingController::class, 'index'])->name('marking.index');
            Route::get('marking/{submission}', [Admin\MarkingController::class, 'show'])->name('marking.show');
            Route::put('marking/{submission}', [Admin\MarkingController::class, 'update'])->name('marking.update');
            Route::get('marking/{submission}/file', [Admin\MarkingController::class, 'file'])->name('marking.file');
        });
        Route::middleware('area:applications')->group(function () {
            Route::resource('applications', Admin\ApplicationController::class)->only(['index', 'show', 'update']);
            Route::get('applications/{application}/documents/{document}', [Admin\ApplicationController::class, 'document'])->name('applications.document');
        });
        Route::middleware('area:contacts')->group(function () {
            Route::resource('contacts', Admin\ContactController::class)->except('destroy');
            Route::get('subscribers', [Admin\SubscriberController::class, 'index'])->name('subscribers.index');
            Route::get('subscribers/export', [Admin\SubscriberController::class, 'export'])->name('subscribers.export');
            Route::delete('subscribers/{subscriber}', [Admin\SubscriberController::class, 'destroy'])->name('subscribers.destroy');
        });
        Route::middleware('area:enrolments')->group(function () {
            Route::get('enrolments', [Admin\EnrolmentController::class, 'index'])->name('enrolments.index');
            Route::get('learning', [Admin\LearningController::class, 'index'])->name('learning.index');
            Route::get('courses/{course}/progress', [Admin\ProgressController::class, 'index'])->name('progress.index');
            Route::get('quizzes/{quiz}/results', [Admin\QuizController::class, 'results'])->name('quizzes.results');
            Route::get('quiz-attempts/{attempt}', [Admin\QuizController::class, 'attempt'])->name('quizzes.attempt');
        });
        Route::middleware('area:consulting')->group(function () {
            Route::resource('projects', Admin\ProjectController::class)->except('destroy');
        });
        Route::middleware('area:payments')->group(function () {
            Route::resource('coupons', Admin\CouponController::class)->except('show');
            Route::resource('team-packages', Admin\TeamPackageController::class)->except('show');
            Route::get('orders/{order}/proof', [Admin\OrderController::class, 'proof'])->name('orders.proof');
            Route::get('orders/reconciliation', [Admin\ReconciliationController::class, 'index'])->name('orders.reconciliation');
            Route::get('orders/reconciliation/export', [Admin\ReconciliationController::class, 'export'])->name('orders.export');
            Route::resource('orders', Admin\OrderController::class)->only(['index', 'create', 'store', 'show', 'update']);
            Route::post('orders/{order}/send', [Admin\OrderController::class, 'send'])->name('orders.send');
        });
        Route::middleware('area:staff')->group(function () {
            Route::resource('staff', Admin\StaffController::class)->except(['show', 'destroy']);
            Route::post('staff/{staff}/reset-two-factor', [Admin\StaffController::class, 'resetTwoFactor'])->name('staff.reset-two-factor');
            Route::get('activity', [Admin\ActivityController::class, 'index'])->name('activity.index');
            Route::get('activity/export', [Admin\ActivityController::class, 'export'])->name('activity.export');
            Route::get('logins', [Admin\ActivityController::class, 'logins'])->name('logins.index');
        });
    });
});
