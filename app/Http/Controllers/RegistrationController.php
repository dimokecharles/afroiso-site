<?php

namespace App\Http\Controllers;

use App\Mail\ApplicationMessage;
use App\Models\Application;
use App\Models\Contact;
use App\Models\Course;
use App\Models\Intake;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

/**
 * Student registration: the form with its documents, and the private status page where a student
 * follows the application and adds anything the office asks for.
 */
class RegistrationController extends Controller
{
    /** Uploads: PDF or a photo, up to 4 MB each. */
    private const FILE_RULES = ['file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'];

    public function create(Request $request)
    {
        $seat = $this->seat((string) $request->query('seat', ''));
        if ($request->filled('seat') && ! $seat) {
            return redirect()->route('register.create')->withErrors(['choice' => 'That team invitation link is not valid any more, or the seat has already been used. Ask the person who invited you for a new one.']);
        }
        $choices = $this->choices($seat?->purchase->course_id);

        return view('register.form', [
            'choices' => $choices,
            'selected' => $seat ? array_key_first($choices) : $this->defaultChoice((string) $request->query('course', '')),
            'seat' => $seat,
        ]);
    }

    public function store(Request $request)
    {
        // Spam bots fill in the hidden "website" field; real visitors never see it.
        if ($request->filled('website')) {
            return redirect()->route('home');
        }

        $data = $request->validate([
            'choice' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:160'],
            'date_of_birth' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'nationality' => ['required', 'string', 'max:80'],
            'id_type' => ['required', 'in:' . implode(',', array_keys(Student::ID_TYPES))],
            'id_number' => ['required', 'string', 'min:4', 'max:60'],
            'qualification_level' => ['required', 'in:' . implode(',', array_keys(Student::QUALIFICATIONS))],
            'qualification_institution' => ['nullable', 'string', 'max:160'],
            'qualification_year' => ['nullable', 'integer', 'min:1950', 'max:' . (date('Y') + 1)],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['required', 'string', 'max:60'],
            'whatsapp' => ['nullable', 'string', 'max:60'],
            'address' => ['required', 'string', 'max:500'],
            'country' => ['required', 'string', 'max:80'],
            'is_sponsored' => ['nullable', 'boolean'],
            'employer' => ['nullable', $request->filled('seat') ? 'nullable' : 'required_if:is_sponsored,1', 'string', 'max:160'],
            'job_title' => ['nullable', 'string', 'max:160'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'doc_id' => ['required', ...self::FILE_RULES],
            'doc_qualification' => ['required', ...self::FILE_RULES],
            'doc_company_letter' => ['nullable', $request->filled('seat') ? 'nullable' : 'required_if:is_sponsored,1', ...self::FILE_RULES],
            'doc_prerequisite' => ['nullable', ...self::FILE_RULES],
            'doc_proof_of_payment' => ['nullable', ...self::FILE_RULES],
            'accept' => ['accepted'],
        ], [
            'accept.accepted' => 'Please confirm that you accept the terms, the refund policy and the privacy policy.',
            'employer.required_if' => 'Please give the name of the company that is paying for you.',
            'doc_company_letter.required_if' => 'Please upload the company letter or purchase order.',
            'doc_id.required' => 'Please upload a copy of your national ID or passport.',
            'doc_qualification.required' => 'Please upload your highest qualification or academic certificate.',
        ], [
            'doc_id' => 'ID or passport copy', 'doc_qualification' => 'qualification', 'doc_company_letter' => 'company letter',
            'doc_prerequisite' => 'prerequisite certificate', 'doc_proof_of_payment' => 'proof of payment', 'choice' => 'course',
            'id_type' => 'type of identity document', 'id_number' => 'identity document number', 'qualification_level' => 'highest qualification',
        ]);

        // A team invitation: the place is already paid for, and it is for one course.
        $seat = $request->filled('seat') ? $this->seat((string) $request->input('seat')) : null;
        if ($request->filled('seat') && ! $seat) {
            return back()->withInput()->withErrors(['choice' => 'That team invitation link is not valid any more, or the seat has already been used.']);
        }

        [$course, $intake] = $this->resolveChoice($data['choice'], $seat?->purchase->course_id);
        if (! $course) {
            return back()->withInput()->withErrors(['choice' => 'Please choose a course and intake from the list.']);
        }

        $email = strtolower(trim($data['email']));
        $existing = Student::where('email', $email)->first();
        if ($existing && $existing->is_active) {
            return back()->withInput()->withErrors(['email' => 'This email address already has a student account. Log in to the student portal, or contact the office to enrol on another course.']);
        }
        if ($existing && $existing->applications()->whereIn('status', ['submitted', 'needs-info', 'approved'])->exists()) {
            return back()->withInput()->withErrors(['email' => 'An application with this email address is already being processed. Use the link in the email we sent you, or contact the office.']);
        }

        $details = [
            'name' => $data['name'], 'email' => $email, 'password' => $data['password'], 'date_of_birth' => $data['date_of_birth'],
            'nationality' => $data['nationality'], 'id_type' => $data['id_type'], 'id_number' => strtoupper(trim($data['id_number'])),
            'qualification_level' => $data['qualification_level'], 'qualification_institution' => $data['qualification_institution'] ?? null, 'qualification_year' => $data['qualification_year'] ?? null,
            'phone' => $data['phone'], 'whatsapp' => $data['whatsapp'] ?? null,
            'address' => $data['address'], 'country' => $data['country'], 'employer' => $data['employer'] ?? null, 'job_title' => $data['job_title'] ?? null,
        ];

        // A registration that was started but never confirmed is replaced by this one.
        if ($existing) {
            foreach ($existing->applications()->where('status', 'unverified')->with('documents')->get() as $stale) {
                Storage::disk('local')->delete($stale->documents->pluck('path')->all());
                $stale->delete();
            }
        }

        $application = DB::transaction(function () use ($existing, $details, $course, $intake, $data) {
            $student = $existing ?: new Student();
            $student->fill($details)->save();

            return $student->applications()->create([
                'status' => 'unverified',
                'course_id' => $course->id,
                'intake_id' => $intake?->id,
                'is_sponsored' => (bool) ($data['is_sponsored'] ?? false),
                'accepted_terms_at' => now(),
            ]);
        });

        if ($seat) {
            // A seat is held by one registration. An earlier unconfirmed one is replaced by this.
            Application::where('team_seat_id', $seat->id)->where('status', 'unverified')->where('id', '!=', $application->id)->delete();
            $application->forceFill(['team_seat_id' => $seat->id, 'is_sponsored' => true])->save();
            $application->student->forceFill(['employer' => $application->student->employer ?: $seat->purchase->order?->organisation])->save();
        }

        foreach (array_keys(Application::DOCUMENTS) as $kind) {
            if ($request->hasFile('doc_' . $kind)) {
                $this->keep($application, $kind, $request->file('doc_' . $kind));
            }
        }

        // The application reaches the office only after the student confirms the email address with the code.
        $this->sendCode($application);

        return redirect()->route('register.status', ['application' => $application->token]);
    }

    /** Check the six-digit code. A correct code confirms the email address and sends the application to the office. */
    public function verify(Request $request, Application $application)
    {
        abort_unless($application->status === 'unverified', 403);
        $code = preg_replace('/\D/', '', (string) $request->validate(['code' => ['required', 'string', 'max:20']])['code']);

        if (! $application->codeIsUsable()) {
            return back()->withErrors(['code' => 'This code has expired or was tried too many times. Ask for a new code below.']);
        }

        if (! Hash::check($code, $application->verify_code)) {
            $application->increment('verify_attempts');
            $left = Application::CODE_TRIES - $application->verify_attempts;

            return back()->withErrors(['code' => $left > 0
                ? 'That code is not correct. You have ' . $left . ' more ' . ($left === 1 ? 'try' : 'tries') . '.'
                : 'That code is not correct. Ask for a new code below.']);
        }

        $student = $application->student;
        $student->forceFill([
            'email_verified_at' => now(),
            'contact_id' => $student->contact_id ?: Contact::sync($student->name, $student->email, $student->phone, $student->employer, 'registration')?->id,
        ])->save();
        $application->forceFill(['status' => 'submitted', 'verify_code' => null, 'verify_expires_at' => null])->save();

        $this->send($student->email, new ApplicationMessage($application, 'received'));
        $this->send(config('afroiso.office_email'), new ApplicationMessage($application, 'office'));

        return redirect()->route('register.status', ['application' => $application->token])->with('submitted', true);
    }

    /** Email a fresh code, at most once a minute. */
    public function resend(Application $application)
    {
        abort_unless($application->status === 'unverified', 403);

        if ($application->verify_sent_at && $application->verify_sent_at->gt(now()->subMinute())) {
            return back()->withErrors(['code' => 'A code was sent less than a minute ago. Please wait a moment before asking for another.']);
        }

        $this->sendCode($application);

        return back()->with('status', 'A new code was sent to ' . $application->student->email . '.');
    }

    /** The student's private page for one application. */
    public function show(Application $application)
    {
        return view('register.status', ['application' => $application->load(['student', 'course', 'intake', 'order', 'documents'])]);
    }

    /** Add documents after the office asked for more. */
    public function addDocuments(Request $request, Application $application)
    {
        abort_unless($application->isOpen(), 403);

        $rules = [];
        foreach (array_keys(Application::DOCUMENTS) as $kind) {
            $rules['doc_' . $kind] = ['nullable', ...self::FILE_RULES];
        }
        $request->validate($rules);

        $added = 0;
        foreach (array_keys(Application::DOCUMENTS) as $kind) {
            if ($request->hasFile('doc_' . $kind)) {
                $this->keep($application, $kind, $request->file('doc_' . $kind));
                $added++;
            }
        }

        if ($added === 0) {
            return back()->withErrors(['documents' => 'Choose at least one file to upload.']);
        }

        // Back in the office's queue.
        $application->update(['status' => 'submitted']);
        $this->send(config('afroiso.office_email'), new ApplicationMessage($application->load('student', 'course', 'intake'), 'office'));

        return back()->with('status', 'Thank you. Your documents were added and the office has been told.');
    }

    private function sendCode(Application $application): void
    {
        $code = $application->newCode();
        $this->send($application->student->email, new ApplicationMessage($application, 'code', $code));

        // The UAT site saves emails instead of sending them, so testers are shown the code on the page. This never happens on the live site.
        if (config('afroiso.uat') && config('mail.default') === 'log') {
            session()->flash('uat_code', $code);
        }
    }

    /** A team seat that can still be used to register: it exists and nobody has registered with it. */
    private function seat(string $token): ?\App\Models\TeamSeat
    {
        $seat = $token !== '' ? \App\Models\TeamSeat::with('purchase.order')->where('token', $token)->first() : null;

        return $seat && ! $seat->isUsed() ? $seat : null;
    }

    /** What can be applied for: every open intake, and every published course that has no intakes. */
    private function choices(?int $onlyCourseId = null): array
    {
        $choices = [];
        foreach (Course::published()->when($onlyCourseId, fn ($query) => $query->where('id', $onlyCourseId))->with('upcomingIntakes')->get() as $course) {
            // A course with no fee cannot be invoiced, unless the place is already paid for with a team seat.
            if (! $onlyCourseId && $course->fee === null && $course->upcomingIntakes->whereNotNull('fee')->isEmpty()) {
                continue;
            }
            if ($course->upcomingIntakes->isEmpty()) {
                $choices[$course->id . ':'] = ['course' => $course->title, 'label' => $course->title . ' (' . $course->startLabel() . ')', 'slug' => $course->slug];
            }
            foreach ($course->upcomingIntakes as $intake) {
                if (! $intake->isFull()) {
                    $choices[$course->id . ':' . $intake->id] = ['course' => $course->title, 'label' => $course->title . ', starting ' . $intake->starts_on->format('j F Y'), 'slug' => $course->slug];
                }
            }
        }

        return $choices;
    }

    private function defaultChoice(string $slug): ?string
    {
        foreach ($this->choices() as $key => $choice) {
            if ($slug !== '' && $choice['slug'] === $slug) {
                return $key;
            }
        }

        return null;
    }

    /** Turn "course:intake" from the form back into the course and intake, refusing anything not on offer. */
    private function resolveChoice(string $choice, ?int $onlyCourseId = null): array
    {
        if (! array_key_exists($choice, $this->choices($onlyCourseId))) {
            return [null, null];
        }

        [$courseId, $intakeId] = array_pad(explode(':', $choice, 2), 2, '');

        return [Course::find((int) $courseId), $intakeId !== '' ? Intake::find((int) $intakeId) : null];
    }

    /** Files go to private storage, outside the public web folder, under a random name. */
    private function keep(Application $application, string $kind, UploadedFile $file): void
    {
        $application->documents()->create([
            'kind' => $kind,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'path' => $file->store('applications/' . $application->id, 'local'),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    private function send(?string $to, ApplicationMessage $message): void
    {
        try {
            Mail::to($to)->send($message);
        } catch (\Throwable $e) {
            Log::warning('Registration email could not be sent: ' . $e->getMessage());
        }
    }
}
