<?php

namespace Tests\Feature;

use App\Mail\ApplicationMessage;
use App\Mail\StudentNotice;
use App\Models\Application;
use App\Models\Course;
use App\Models\Order;
use App\Models\Student;
use App\Models\TeamPackage;
use App\Models\TeamPurchase;
use App\Models\TeamSeat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamPackagesTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private TeamPackage $package;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $this->package = TeamPackage::create(['course_id' => $this->course->id, 'title' => 'Team of 2', 'seats' => 2, 'price' => 400, 'is_active' => true]);
    }

    private function buyer(): array
    {
        return ['organisation' => 'Mukwa Packaging', 'customer_name' => 'Chiedza Ndlovu', 'customer_email' => 'chiedza@example.com', 'accept' => '1'];
    }

    private function purchase(): TeamPurchase
    {
        $this->post('/team-packages/' . $this->package->id, $this->buyer())->assertRedirect();
        Order::latest('id')->first()->markPaid('manual');

        return TeamPurchase::latest('id')->first();
    }

    private function registration(TeamSeat $seat, array $extra = []): array
    {
        return $extra + [
            'seat' => $seat->token, 'choice' => $this->course->id . ':',
            'name' => 'Tendai Ncube', 'date_of_birth' => '1990-05-04', 'nationality' => 'Zimbabwean', 'id_type' => 'national_id', 'id_number' => '63-123456A42', 'qualification_level' => 'bachelor',
            'email' => 'tendai@example.com', 'phone' => '+263 77 000 0000', 'address' => 'Harare', 'country' => 'Zimbabwe',
            'password' => 'correct-horse-9', 'password_confirmation' => 'correct-horse-9',
            'doc_id' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'), 'doc_qualification' => UploadedFile::fake()->create('degree.pdf', 100, 'application/pdf'), 'accept' => '1',
        ];
    }

    public function test_finance_set_up_packages_and_they_show_on_the_course_page(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance, 'web')->post('/admin/team-packages', ['course_id' => $this->course->id, 'title' => 'Team of 10', 'seats' => 10, 'price' => 1800, 'is_active' => 1])->assertRedirect('/admin/team-packages');
        $this->actingAs($finance, 'web')->post('/admin/team-packages', ['course_id' => $this->course->id, 'title' => 'One seat', 'seats' => 1, 'price' => 10])->assertSessionHasErrors('seats');
        $this->actingAs($finance, 'web')->get('/admin/team-packages')->assertOk()->assertSee('Team of 10')->assertSee('US$180.00');
        $hidden = TeamPackage::create(['course_id' => $this->course->id, 'title' => 'Hidden bundle', 'seats' => 3, 'price' => 500, 'is_active' => false]);
        auth()->logout();

        $this->get('/courses/internal-auditor')->assertOk()->assertSee('Training a team?')->assertSee('Team of 2: 2 seats for US$400.00')->assertSee('Team of 10')->assertDontSee('Hidden bundle');
        $this->get('/team-packages/' . $this->package->id)->assertOk()->assertSee('US$200.00 a seat');
        $this->get('/team-packages/' . $hidden->id)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'sales']), 'web')->get('/admin/team-packages')->assertStatus(403);
    }

    public function test_company_buys_a_package_and_gets_a_team_page(): void
    {
        $this->post('/team-packages/' . $this->package->id, ['customer_name' => 'Chiedza', 'customer_email' => 'chiedza@example.com', 'accept' => '1'])->assertSessionHasErrors('organisation');
        $this->post('/team-packages/' . $this->package->id, $this->buyer())->assertRedirect();

        $order = Order::first();
        $this->assertSame(['team', '400.00', $this->course->id, 'Team of 2: 2 seats on Internal Auditor'], [$order->type, $order->amount, $order->course_id, $order->description]);
        $this->assertSame(0, TeamPurchase::count());
        $this->get('/pay/' . $order->token)->assertOk()->assertDontSee('Coupon code');

        $order->markPaid('manual');
        $order->markPaid('manual');
        $purchase = TeamPurchase::first();
        $this->assertSame([1, 2, $this->course->id], [TeamPurchase::count(), $purchase->seats, $purchase->course_id]);
        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo('chiedza@example.com') && $mail->linkUrl === $purchase->manageUrl());

        $this->get('/pay/' . $order->token)->assertOk()->assertSee('Open my team page');
        $this->get('/team/' . $purchase->token)->assertOk()->assertSee('Mukwa Packaging')->assertSee('2 still to give out');
        $this->get('/team/wrong-token')->assertNotFound();
        $this->actingAs(User::factory()->create(), 'web')->get('/admin/team-packages')->assertOk()->assertSee('Mukwa Packaging');
    }

    public function test_buyer_gives_out_seats_up_to_the_number_bought(): void
    {
        $purchase = $this->purchase();
        $url = '/team/' . $purchase->token;

        $this->post($url . '/members', ['name' => 'Tendai Ncube', 'email' => 'Tendai@Example.com'])->assertRedirect();
        $seat = TeamSeat::first();
        $this->assertSame('tendai@example.com', $seat->email);
        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo('tendai@example.com') && $mail->linkUrl === $seat->registerUrl());

        $this->post($url . '/members', ['name' => 'Tendai Again', 'email' => 'tendai@example.com'])->assertSessionHasErrors('email');
        $this->post($url . '/members', ['name' => 'Rudo Moyo', 'email' => 'rudo@example.com'])->assertRedirect();
        $this->post($url . '/members', ['name' => 'Third Person', 'email' => 'third@example.com'])->assertSessionHasErrors('email');
        $this->assertSame(2, TeamSeat::count());
        $this->get($url)->assertOk()->assertSee('Every seat has been given out')->assertSee('Invited, not registered yet');

        // A seat nobody registered with can be taken back and given to someone else.
        $this->post($url . '/members/' . $seat->id . '/resend')->assertRedirect();
        $this->delete($url . '/members/' . $seat->id)->assertRedirect();
        $this->assertSame(1, $purchase->fresh()->seatsLeft());

        // Seats of another purchase cannot be touched through this page.
        $other = $this->purchase();
        $this->post('/team/' . $other->token . '/members', ['name' => 'Other', 'email' => 'other@example.com']);
        $foreign = TeamSeat::latest('id')->first();
        $this->delete($url . '/members/' . $foreign->id)->assertNotFound();
    }

    public function test_invited_person_registers_and_is_enrolled_on_approval_without_an_invoice(): void
    {
        $purchase = $this->purchase();
        $this->post('/team/' . $purchase->token . '/members', ['name' => 'Tendai Ncube', 'email' => 'tendai@example.com']);
        $seat = TeamSeat::first();

        $this->get('/register?seat=' . $seat->token)->assertOk()->assertSee('Mukwa Packaging has paid for your place')->assertDontSee('Proof of payment')->assertDontSee('A company is paying for my course');
        $this->get('/register?seat=not-a-seat')->assertRedirect('/register');
        $this->post('/register', $this->registration($seat))->assertRedirect();

        $application = Application::first();
        $code = Mail::sent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'code')->last()->code;
        $this->post('/register/' . $application->token . '/verify', ['code' => $code])->assertRedirect();
        $application->refresh();
        $this->assertSame([$seat->id, true, 'submitted', []], [$application->team_seat_id, $application->is_sponsored, $application->status, $application->missingDocuments()]);
        $this->assertSame('Mukwa Packaging', Student::first()->employer);

        // The seat is used: the link no longer registers anyone, and the buyer cannot take it back.
        $this->get('/register?seat=' . $seat->token)->assertRedirect('/register');
        $this->delete('/team/' . $purchase->token . '/members/' . $seat->id)->assertSessionHasErrors('email');
        $this->get('/team/' . $purchase->token)->assertOk()->assertSee('Registered, being reviewed');

        $admin = User::factory()->create();
        $this->actingAs($admin, 'web')->get('/admin/applications/' . $application->id)->assertOk()->assertSee('Already paid with a team package')->assertSee('Approve and enrol');
        $this->actingAs($admin, 'web')->put('/admin/applications/' . $application->id, ['action' => 'approve'])->assertRedirect();

        $application->refresh();
        $this->assertSame(['enrolled', $purchase->order_id], [$application->status, $application->order_id]);
        $this->assertSame(1, Order::count());
        $this->assertTrue(Student::first()->is_active);
        Mail::assertSent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'welcome');
        auth()->logout();
        $this->get('/team/' . $purchase->token)->assertOk()->assertSee('Enrolled');
    }

    public function test_a_declined_registration_frees_the_seat(): void
    {
        $purchase = $this->purchase();
        $this->post('/team/' . $purchase->token . '/members', ['name' => 'Tendai Ncube', 'email' => 'tendai@example.com']);
        $seat = TeamSeat::first();
        $this->post('/register', $this->registration($seat));
        $application = Application::first();
        $this->post('/register/' . $application->token . '/verify', ['code' => Mail::sent(ApplicationMessage::class, fn ($mail) => $mail->kind === 'code')->last()->code]);

        $this->actingAs(User::factory()->create(), 'web')->put('/admin/applications/' . $application->id, ['action' => 'reject', 'review_note' => 'Wrong document.'])->assertRedirect();
        auth()->logout();

        $this->assertFalse($seat->fresh()->isUsed());
        $this->get('/register?seat=' . $seat->token)->assertOk();
    }
}
