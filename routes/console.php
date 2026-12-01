<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Creates the admin account, or resets its password, from ADMIN_EMAIL and ADMIN_PASSWORD in .env.
// deploy.sh runs this when ADMIN_PASSWORD has changed. The password is never printed.
Artisan::command('afroiso:sync-admin', function () {
    $email = config('afroiso.admin_email');
    $password = config('afroiso.admin_password');

    if (! $email || ! $password) {
        $this->error('ADMIN_EMAIL or ADMIN_PASSWORD is empty in .env. Nothing was changed.');

        return 1;
    }

    $user = User::firstOrNew(['email' => $email]);
    $user->name = $user->name ?: 'Administrator';
    $user->password = Hash::make($password);
    $user->role = 'admin';
    $user->is_active = true;
    $user->save();

    $this->info('Admin login updated for ' . $email . '.');

    return 0;
})->purpose('Create the admin account or reset its password from .env');

// Daily reminders to students, by email:
//  - an invoice still unpaid three days after the application was approved (sent once);
//  - a course not finished and the portal not opened for seven days (at most once every seven days).
// Students who switched off announcement and reminder emails get the payment reminder only.
// The server runs this through the scheduler; see the cron line in the README.
Artisan::command('afroiso:reminders', function () {
    $send = function (string $email, \App\Mail\StudentNotice $notice): bool {
        try {
            \Illuminate\Support\Facades\Mail::to($email)->send($notice);

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Reminder email could not be sent: ' . $e->getMessage());

            return false;
        }
    };
    $payment = 0;
    $nudges = 0;

    $unpaid = \App\Models\Application::with(['student', 'course', 'order'])->where('status', 'approved')->whereNull('payment_reminded_at')->where('reviewed_at', '<=', now()->subDays(3))->get();
    foreach ($unpaid as $application) {
        if (! $application->order || ! $application->order->canBePaid()) {
            continue;
        }
        $notice = new \App\Mail\StudentNotice('Reminder: your invoice for ' . $application->course?->title, 'Your application was approved and invoice ' . $application->order->reference . ' for ' . $application->order->amountLabel() . ' is waiting to be paid. Your enrolment is confirmed and your student portal opens as soon as the payment is received.', 'View and pay your invoice', $application->order->payUrl(), $application->student);
        if ($send($application->student->email, $notice)) {
            $application->forceFill(['payment_reminded_at' => now()])->save();
            $payment++;
        }
    }

    $quiet = \App\Models\Student::where('is_active', true)->where('notify_email', true)
        ->where(fn ($query) => $query->whereNull('last_seen_at')->orWhere('last_seen_at', '<=', now()->subDays(7)))
        ->where(fn ($query) => $query->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<=', now()->subDays(7)))
        ->whereHas('applications', fn ($query) => $query->where('status', 'enrolled')->whereNull('completed_at'))
        ->get();
    foreach ($quiet as $student) {
        $application = $student->applications()->with('course')->where('status', 'enrolled')->whereNull('completed_at')->first();
        if (! $application?->course || count($application->course->publishedLessonIds()) === 0) {
            continue;
        }
        $progress = $student->progressFor($application->course);
        $notice = new \App\Mail\StudentNotice('Your course is waiting: ' . $application->course->title, 'You have completed ' . $progress['done'] . ' of ' . $progress['total'] . ' lessons in ' . $application->course->title . '. Pick up where you left off whenever you are ready.', 'Continue the course', route('student.course', $application->course), $student, true);
        if ($send($student->email, $notice)) {
            $student->forceFill(['last_reminded_at' => now()])->saveQuietly();
            $nudges++;
        }
    }

    $this->info($payment . ' payment reminders and ' . $nudges . ' course reminders sent.');
})->purpose('Email payment and course reminders to students');

\Illuminate\Support\Facades\Schedule::command('afroiso:reminders')->dailyAt('08:00')->timezone('Africa/Harare');
