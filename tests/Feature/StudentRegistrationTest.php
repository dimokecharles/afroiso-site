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
            'email' => 'Tendai@Example.com', 'phone' => '+263 77 000 0000', 'address' => "12 Samora Machel Avenue\nHarare", 'country' => 'Zimbabwe',
            'password' => 'correct-horse-9', 'password_confirmation' => 'correct-horse-9',
            'doc_id' => UploadedFile::fake()->create('id.pdf', 200, 'application/pdf'),
            'doc_qualification' => UploadedFile::fake()->create('degree.jpg', 300, 'image/jpeg'),
            'accept' => '1',
        ];
    }

    private function apply(array $extra = []): Application
    {
        $this->post('/register', $this->form($extra))->assertRedirect();

        return Application::latest('id')->first();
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
