<?php

namespace Tests\Feature;

use App\Mail\ApplicationMessage;
use App\Models\Application;
use App\Models\Course;
use App\Models\Intake;
use App\Models\Order;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Intake $intake;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $this->intake = $this->course->intakes()->create(['starts_on' => '2099-03-02', 'is_open' => true]);
    }

    private function form(array $extra = []): array
    {
        return $extra + [
            'choice' => $this->course->id . ':' . $this->intake->id,
            'name' => 'Tendai Ncube', 'date_of_birth' => '1990-05-04', 'nationality' => 'Zimbabwean',
            'id_type' => 'national_id', 'id_number' => '63-123456 a 42', 'qualification_level' => 'bachelor', 'qualification_institution' => 'University of Zimbabwe', 'qualification_year' => 2012,
            'email' => 'Tendai@Example.com', 'phone' => '+263 77 000 0000', 'address' => "12 Samora Machel Avenue\nHarare", 'country' => 'Zimbabwe',
            'password' => 'correct-horse-9', 'password_confirmation' => 'correct-horse-9',
            'doc_id' => UploadedFile::fake()->create('id.pdf', 200, 'application/pdf'),
            'doc_qualification' => UploadedFile::fake()->create('degree.jpg', 300, 'image/jpeg'),
            'accept' => '1',
        ];
    }

    /** Send the form without confirming the email address. */
    private function start(array $extra = []): Application
    {
        $this->post('/register', $this->form($extra))->assertRedirect();

        return Application::latest('id')->first();
    }

    /** The latest code emailed for this application. */
    private function codeFor(Application $application): string
    {
        return Mail::sent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'code' && $mail->application->is($application))->last()->code;
    }

    /** Register and confirm the email address, so the application is with the office. */
    private function apply(array $extra = []): Application
    {
        $application = $this->start($extra);
        $this->post('/register/' . $application->token . '/verify', ['code' => $this->codeFor($application)])->assertRedirect();

        return $application->fresh();
    }

    public function test_email_address_is_confirmed_with_a_code_before_the_office_sees_the_application(): void
    {
        $application = $this->start();
        $this->assertSame('unverified', $application->status);
        $this->assertNull(Student::first()->email_verified_at);
        Mail::assertNotSent(ApplicationMessage::class, fn ($mail) => in_array($mail->kind, ['received', 'office']));
        $code = $this->codeFor($application);
        $this->assertMatchesRegularExpression('/^\\d{6}$/', $code);
        $this->assertNotSame($code, $application->verify_code);

        $this->get('/register/' . $application->token)->assertOk()->assertSee('Enter the code we emailed you')->assertDontSee($code);
        $this->actingAs(User::factory()->create())->put('/admin/applications/' . $application->id, ['action' => 'approve'])->assertStatus(422);
        auth()->logout();

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->post('/register/' . $application->token . '/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertSame('unverified', $application->fresh()->status);

        $this->post('/register/' . $application->token . '/verify', ['code' => substr($code, 0, 3) . ' ' . substr($code, 3)])->assertRedirect();
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertNotNull(Student::first()->email_verified_at);
        Mail::assertSent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'office');
        $this->post('/register/' . $application->token . '/verify', ['code' => $code])->assertStatus(403);
    }

    public function test_code_stops_working_after_three_wrong_tries_or_ten_minutes_and_can_be_resent(): void
    {
        $application = $this->start();
        $code = $this->codeFor($application);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < Application::CODE_TRIES; $i++) {
            $this->post('/register/' . $application->token . '/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/register/' . $application->token . '/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertSame('unverified', $application->fresh()->status);

        // A new code cannot be asked for straight away.
        $this->post('/register/' . $application->token . '/resend')->assertSessionHasErrors('code');
        $this->travel(2)->minutes();
        $this->post('/register/' . $application->token . '/resend')->assertSessionHas('status');
        $second = $this->codeFor($application);

        $this->travel(11)->minutes();
        $this->post('/register/' . $application->token . '/verify', ['code' => $second])->assertSessionHasErrors('code');
        $this->post('/register/' . $application->token . '/resend')->assertSessionHas('status');
        $this->post('/register/' . $application->token . '/verify', ['code' => $this->codeFor($application)])->assertRedirect();
        $this->assertSame('submitted', $application->fresh()->status);
    }

    public function test_unconfirmed_registration_is_replaced_when_the_form_is_sent_again(): void
    {
        $first = $this->start();
        $path = $first->documents()->first()->path;
        $second = $this->start(['name' => 'Tendai T. Ncube']);

        $this->assertSame(1, Student::count());
        $this->assertSame(1, Application::count());
        $this->assertSame('Tendai T. Ncube', Student::first()->name);
        $this->assertNotSame($first->id, $second->id);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_uat_site_shows_the_code_because_it_does_not_send_email(): void
    {
        config(['afroiso.uat' => true, 'afroiso.uat_password' => null, 'mail.default' => 'log']);
        $this->post('/register', $this->form())->assertSessionHas('uat_code');

        config(['afroiso.uat' => false]);
        $this->post('/register', $this->form(['email' => 'other@example.com']))->assertSessionMissing('uat_code');
    }

    public function test_registration_form_lists_open_intakes(): void
    {
        $this->get('/register?course=internal-auditor')
            ->assertOk()
            ->assertSee('Internal Auditor, starting 2 March 2099')
            ->assertSee('Copy of national ID or passport');
        $this->get('/courses/internal-auditor')->assertOk()->assertSee('/register?course=internal-auditor', false);
    }

    public function test_student_registers_with_documents_and_cannot_log_in_yet(): void
    {
        $application = $this->apply();
        $student = Student::first();

        $this->assertSame('tendai@example.com', $student->email);
        $this->assertFalse($student->is_active);
        $this->assertNotSame('correct-horse-9', $student->password);
        $this->assertSame('submitted', $application->status);
        $this->assertSame($this->intake->id, $application->intake_id);
        $this->assertNotNull($application->accepted_terms_at);
        $this->assertSame(2, $application->documents()->count());
        Storage::disk('local')->assertExists($application->documents()->first()->path);
        $this->assertNotNull($student->contact_id);

        Mail::assertSent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'received' && $mail->hasTo('tendai@example.com'));
        Mail::assertSent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'office');

        $this->get('/register/' . $application->token)->assertOk()->assertSee('Waiting for review')->assertSee($application->reference());
        $this->post('/student/login', ['email' => 'tendai@example.com', 'password' => 'correct-horse-9'])->assertSessionHasErrors('email');
        $this->assertGuest('student');
        $this->get('/student')->assertRedirect('/student/login');
    }

    public function test_registration_checks_required_fields_documents_and_choice(): void
    {
        $this->post('/register', $this->form(['doc_id' => null]))->assertSessionHasErrors('doc_id');
        $this->post('/register', $this->form(['doc_qualification' => UploadedFile::fake()->create('virus.exe', 10)]))->assertSessionHasErrors('doc_qualification');
        $this->post('/register', $this->form(['doc_id' => UploadedFile::fake()->create('big.pdf', 5000, 'application/pdf')]))->assertSessionHasErrors('doc_id');
        $this->post('/register', $this->form(['is_sponsored' => '1']))->assertSessionHasErrors(['employer', 'doc_company_letter']);
        $this->post('/register', $this->form(['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/register', $this->form(['accept' => null]))->assertSessionHasErrors('accept');
        $this->post('/register', $this->form(['choice' => '999:999']))->assertSessionHasErrors('choice');
        $this->intake->update(['is_open' => false]);
        $this->post('/register', $this->form())->assertSessionHasErrors('choice');

        $this->assertSame(0, Student::count());
        $this->assertSame(0, Application::count());
    }

    public function test_same_email_cannot_apply_twice_while_one_is_in_progress(): void
    {
        $this->apply();
        $this->post('/register', $this->form())->assertSessionHasErrors('email');
        $this->assertSame(1, Application::count());
    }

    public function test_office_asks_for_more_and_student_adds_documents(): void
    {
        $application = $this->apply();
        $sales = User::factory()->create(['role' => 'sales']);

        $this->actingAs($sales)->get('/admin/applications')->assertOk()->assertSee('Tendai Ncube');
        $this->actingAs($sales)->get('/admin/applications/' . $application->id)->assertOk()->assertSee('Zimbabwean')->assertSee('id.pdf')->assertSee('Approve and send invoice');
        $this->actingAs($sales)->put('/admin/applications/' . $application->id, ['action' => 'needs-info'])->assertSessionHasErrors('review_note');
        $this->actingAs($sales)->put('/admin/applications/' . $application->id, ['action' => 'needs-info', 'review_note' => 'Please send a clearer copy of your ID.'])->assertRedirect();

        $this->assertSame('needs-info', $application->fresh()->status);
        Mail::assertSent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'needs-info');
        $this->get('/register/' . $application->token)->assertOk()->assertSee('Please send a clearer copy of your ID.')->assertSee('Add what is missing');

        $this->post('/register/' . $application->token . '/documents', [])->assertSessionHasErrors('documents');
        $this->post('/register/' . $application->token . '/documents', ['doc_id' => UploadedFile::fake()->create('id-clear.png', 150, 'image/png')])->assertRedirect();
        $this->assertSame('submitted', $application->fresh()->status);
        $this->assertSame(3, $application->documents()->count());
    }

    public function test_documents_open_for_staff_only(): void
    {
        $application = $this->apply();
        $document = $application->documents()->first();
        $url = '/admin/applications/' . $application->id . '/documents/' . $document->id;

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['role' => 'content']))->get($url)->assertStatus(403);
        $this->actingAs(User::factory()->create(['role' => 'sales']))->get($url)->assertOk();

        $other = $this->apply(['email' => 'other@example.com']);
        $this->actingAs(User::factory()->create())->get('/admin/applications/' . $other->id . '/documents/' . $document->id)->assertNotFound();
    }

    public function test_approval_raises_an_invoice_and_payment_opens_the_portal(): void
    {
        $application = $this->apply();
        $admin = User::factory()->create();

        $this->actingAs($admin)->put('/admin/applications/' . $application->id, ['action' => 'approve'])->assertRedirect();
        $application->refresh();
        $order = Order::first();
        $this->assertSame('approved', $application->status);
        $this->assertSame($order->id, $application->order_id);
        $this->assertSame('enrolment', $order->type);
        $this->assertSame('250.00', $order->amount);
        $this->assertSame($this->intake->id, $order->intake_id);
        $this->assertSame('tendai@example.com', $order->customer_email);
        Mail::assertSent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'approved');
        $this->get('/register/' . $application->token)->assertOk()->assertSee('View and pay invoice');
        $this->assertFalse(Student::first()->is_active);
        // A decision cannot be made twice.
        $this->actingAs($admin)->put('/admin/applications/' . $application->id, ['action' => 'reject'])->assertStatus(422);
        auth()->logout();

        $order->markPaid('manual');
        $this->assertSame('enrolled', $application->fresh()->status);
        $this->assertTrue(Student::first()->is_active);
        Mail::assertSent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'welcome');

        $this->post('/student/login', ['email' => 'TENDAI@example.com', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->post('/student/login', ['email' => 'TENDAI@example.com', 'password' => 'correct-horse-9'])->assertRedirect('/student');
        $this->assertAuthenticated('student');
        $this->assertGuest('web');
        $this->get('/student')->assertOk()->assertSee('Welcome, Tendai Ncube')->assertSee('Internal Auditor')->assertSee('Enrolled')->assertSee($order->reference);
        // A student login does not open the admin panel.
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_declined_application_can_be_followed_by_a_new_one(): void
    {
        $application = $this->apply();
        $this->actingAs(User::factory()->create())->put('/admin/applications/' . $application->id, ['action' => 'reject', 'review_note' => 'The intake is cancelled.'])->assertRedirect();
        auth()->logout();

        $this->assertSame('rejected', $application->fresh()->status);
        $this->get('/register/' . $application->token)->assertOk()->assertSee('The intake is cancelled.');
        $this->post('/register/' . $application->token . '/documents', ['doc_id' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf')])->assertStatus(403);

        $this->apply();
        $this->assertSame(1, Student::count());
        $this->assertSame(2, Application::count());
    }

    public function test_student_updates_details_and_password_in_the_portal(): void
    {
        $application = $this->apply();
        $student = Student::first();
        $student->activate();

        $this->actingAs($student, 'student')->get('/student/profile')->assertOk()->assertSee('Tendai Ncube');
        $this->actingAs($student, 'student')->put('/student/profile', ['phone' => '+27 82 000 0000', 'address' => 'New address', 'country' => 'South Africa', 'name' => 'Changed Name'])->assertRedirect();
        $student->refresh();
        $this->assertSame('South Africa', $student->country);
        $this->assertSame('Tendai Ncube', $student->name);

        $this->actingAs($student, 'student')->put('/student/password', ['current_password' => 'wrong', 'password' => 'another-pass-10', 'password_confirmation' => 'another-pass-10'])->assertSessionHasErrors('current_password');
        $this->actingAs($student, 'student')->put('/student/password', ['current_password' => 'correct-horse-9', 'password' => 'another-pass-10', 'password_confirmation' => 'another-pass-10'])->assertRedirect();
        $this->post('/student/logout')->assertRedirect('/student/login');
        $this->assertGuest('student');
        $this->post('/student/login', ['email' => 'tendai@example.com', 'password' => 'another-pass-10'])->assertRedirect('/student');
    }

    public function test_applications_area_is_for_admin_and_sales(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'finance']))->get('/admin/applications')->assertStatus(403);
        $this->actingAs(User::factory()->create(['role' => 'content']))->get('/admin/applications')->assertStatus(403);
        $this->actingAs(User::factory()->create(['role' => 'sales']))->get('/admin/applications')->assertOk();
    }
}
