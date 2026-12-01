<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Intake;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntakesTest extends TestCase
{
    use RefreshDatabase;

    private array $customer = ['customer_name' => 'Tendai Ncube', 'customer_email' => 'tendai@example.com', 'accept' => '1'];

    private function course(): Course
    {
        return Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
    }

    public function test_course_start_date_follows_its_next_open_intake(): void
    {
        $course = $this->course();
        $course->intakes()->create(['starts_on' => now()->subMonth(), 'is_open' => true]);
        $later = $course->intakes()->create(['starts_on' => now()->addMonths(3), 'is_open' => true]);
        $next = $course->intakes()->create(['starts_on' => now()->addMonth(), 'is_open' => true]);

        $this->assertTrue($course->fresh()->start_date->isSameDay($next->starts_on));

        $next->update(['is_open' => false]);
        $this->assertTrue($course->fresh()->start_date->isSameDay($later->starts_on));

        $later->delete();
        $this->assertNull($course->fresh()->start_date);
        $this->get('/courses/internal-auditor')->assertOk()->assertSee('To be announced');
    }

    public function test_enrolment_asks_for_an_intake_and_uses_its_fee(): void
    {
        $course = $this->course();
        $march = $course->intakes()->create(['starts_on' => '2099-03-02', 'is_open' => true]);
        $june = $course->intakes()->create(['starts_on' => '2099-06-01', 'fee' => 300, 'is_open' => true]);

        $this->get('/courses/internal-auditor')->assertOk()->assertSee('Upcoming intakes')->assertSee('2 March 2099')->assertSee('1 June 2099');
        $this->get('/courses/internal-auditor/enrol')->assertOk()->assertSee('Choose your intake')->assertSee('US$300');

        $this->post('/courses/internal-auditor/enrol', $this->customer)->assertSessionHasErrors('intake_id');
        $this->assertSame(0, Order::count());

        $this->post('/courses/internal-auditor/enrol', $this->customer + ['intake_id' => $june->id])->assertRedirect();
        $order = Order::first();
        $this->assertSame($june->id, $order->intake_id);
        $this->assertSame('300.00', $order->amount);
        $this->assertStringContainsString('1 June 2099', $order->description);

        $this->post('/courses/internal-auditor/enrol', ['customer_email' => 'second@example.com'] + $this->customer + ['intake_id' => $march->id])->assertRedirect();
        $this->assertSame('250.00', Order::latest('id')->first()->amount);
    }

    public function test_full_closed_past_and_other_courses_intakes_are_refused(): void
    {
        $course = $this->course();
        $open = $course->intakes()->create(['starts_on' => '2099-03-02', 'seats' => 1, 'is_open' => true]);
        $closed = $course->intakes()->create(['starts_on' => '2099-04-01', 'is_open' => false]);
        $past = $course->intakes()->create(['starts_on' => '2020-01-01', 'is_open' => true]);
        $other = Course::create(['title' => 'Other', 'slug' => 'other', 'fee' => 100, 'delivery' => 'E-learning', 'is_published' => true])
            ->intakes()->create(['starts_on' => '2099-03-02', 'is_open' => true]);

        foreach ([$closed, $past, $other] as $intake) {
            $this->post('/courses/internal-auditor/enrol', $this->customer + ['intake_id' => $intake->id])->assertSessionHasErrors('intake_id');
        }

        $this->post('/courses/internal-auditor/enrol', $this->customer + ['intake_id' => $open->id])->assertRedirect();
        Order::first()->markPaid('manual');
        $this->assertSame(0, $open->fresh()->seatsLeft());

        $this->get('/courses/internal-auditor/enrol')->assertOk()->assertSee('Full');
        $this->post('/courses/internal-auditor/enrol', $this->customer + ['intake_id' => $open->id])->assertSessionHasErrors('intake_id');
        $this->assertSame(1, Order::count());
    }

    public function test_course_without_intakes_still_enrols_as_before(): void
    {
        $this->course();

        $this->get('/courses/internal-auditor/enrol')->assertOk()->assertDontSee('Choose your intake');
        $this->post('/courses/internal-auditor/enrol', $this->customer)->assertRedirect();
        $this->assertNull(Order::first()->intake_id);
    }

    public function test_staff_manage_intakes_on_the_course_page(): void
    {
        $course = $this->course();
        $editor = User::factory()->create(['role' => 'content']);

        $this->actingAs($editor)->get('/admin/courses/' . $course->slug . '/edit')->assertOk()->assertSee('Add an intake');
        $this->actingAs($editor)->post('/admin/courses/' . $course->slug . '/intakes', ['starts_on' => '2099-03-02', 'ends_on' => '2099-03-06', 'seats' => 20, 'is_open' => 1])->assertRedirect();

        $intake = Intake::first();
        $this->assertSame(20, $intake->seats);
        $this->assertTrue($intake->is_open);
        $this->actingAs($editor)->get('/admin/courses/' . $course->slug . '/edit')->assertOk()->assertSee('2099-03-02');

        $this->actingAs($editor)->post('/admin/courses/' . $course->slug . '/intakes', ['starts_on' => '2099-03-02', 'ends_on' => '2099-03-01'])->assertSessionHasErrors('ends_on');

        $this->actingAs($editor)->put('/admin/intakes/' . $intake->id, ['starts_on' => '2099-04-06', 'fee' => 275])->assertRedirect();
        $intake->refresh();
        $this->assertSame('2099-04-06', $intake->starts_on->toDateString());
        $this->assertFalse($intake->is_open);

        $this->actingAs($editor)->delete('/admin/intakes/' . $intake->id)->assertRedirect();
        $this->assertSame(0, Intake::count());
        $this->actingAs(User::factory()->create(['role' => 'sales']))->post('/admin/courses/' . $course->slug . '/intakes', ['starts_on' => '2099-03-02'])->assertStatus(403);
    }

    public function test_intake_with_enrolments_is_closed_instead_of_deleted_and_enrolments_filter_by_intake(): void
    {
        $course = $this->course();
        $march = $course->intakes()->create(['starts_on' => '2099-03-02', 'is_open' => true]);
        $june = $course->intakes()->create(['starts_on' => '2099-06-01', 'is_open' => true]);
        $this->post('/courses/internal-auditor/enrol', $this->customer + ['intake_id' => $march->id]);
        $this->post('/courses/internal-auditor/enrol', ['customer_name' => 'Rudo Moyo', 'customer_email' => 'rudo@example.com'] + $this->customer + ['intake_id' => $june->id]);
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/enrolments?course=' . $course->id . '&intake=' . $march->id)
            ->assertOk()->assertSee('Tendai Ncube')->assertDontSee('Rudo Moyo')->assertSee('2 Mar 2099');
        $this->actingAs($admin)->get('/admin/enrolments')->assertOk()->assertSee('Rudo Moyo');
        $this->actingAs($admin)->get('/admin/orders/' . Order::first()->id)->assertOk()->assertSee('2 March 2099');

        $this->actingAs($admin)->delete('/admin/intakes/' . $march->id)->assertRedirect();
        $this->assertFalse($march->fresh()->is_open);
        $this->assertSame($march->id, Order::first()->intake_id);
    }

    public function test_new_course_goes_to_its_page_to_add_intakes(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/courses', ['title' => 'New Course', 'delivery' => 'E-learning', 'fee' => 100, 'is_published' => 1])
            ->assertRedirect('/admin/courses/new-course/edit#intakes');
    }
}
