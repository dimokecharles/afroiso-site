<?php

namespace Tests\Feature;

use App\Mail\BankDetailsChanged;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\SiteText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role = 'admin', array $extra = []): User
    {
        return User::factory()->create(['role' => $role, 'name' => ucfirst($role).' Person'] + $extra);
    }

    public function test_changes_by_signed_in_staff_are_recorded_with_old_and_new_values(): void
    {
        $admin = $this->staff();
        $this->actingAs($admin);

        $testimonial = Testimonial::create(['name' => 'Tendai', 'role' => 'Auditor', 'quote' => 'Clear and practical.']);
        $testimonial->update(['quote' => 'Very clear and practical.']);
        $testimonial->delete();

        $entries = ActivityLog::orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'deleted'], $entries->pluck('action')->all());
        $this->assertSame('Testimonials', $entries[1]->section);
        $this->assertSame('Clear and practical.', $entries[1]->old_values['quote']);
        $this->assertSame('Very clear and practical.', $entries[1]->new_values['quote']);
        $this->assertSame($admin->id, $entries[1]->user_id);
        $this->assertSame('Admin Person', $entries[1]->user_name);
        $this->assertSame('Tendai', $entries[1]->subject_label);
    }

    public function test_visitors_and_background_work_leave_no_staff_entries(): void
    {
        Testimonial::create(['name' => 'Someone', 'role' => 'Reader', 'quote' => 'Nice.']);

        $this->assertSame(0, ActivityLog::count());
    }

    public function test_marking_an_order_paid_by_hand_shows_who_did_it(): void
    {
        $order = Order::create(['type' => 'invoice', 'description' => 'Consulting', 'customer_name' => 'Acme', 'customer_email' => 'acme@example.com', 'amount' => 100]);
        $finance = $this->staff('finance');

        $this->actingAs($finance);
        $order->markPaid('manual');

        $entry = ActivityLog::where('section', 'Payments')->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame('Finance Person', $entry->user_name);
        $this->assertSame('pending', $entry->old_values['status']);
        $this->assertSame('paid', $entry->new_values['status']);
        $this->assertSame('manual', $entry->new_values['gateway']);
    }

    public function test_passwords_and_secrets_never_reach_the_log(): void
    {
        $admin = $this->staff();
        $this->actingAs($admin);

        $other = $this->staff('sales');
        $other->update(['password' => 'a-brand-new-password']);

        $entry = ActivityLog::where('subject_type', 'User')->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame('[hidden]', $entry->new_values['password']);
        $this->assertStringNotContainsString('a-brand-new-password', json_encode($entry->toArray()));
        $this->assertStringNotContainsString($other->fresh()->password, json_encode(ActivityLog::all()->toArray()));
    }

    public function test_log_lines_cannot_be_edited_or_deleted(): void
    {
        $this->actingAs($this->staff());
        Testimonial::create(['name' => 'Tendai', 'role' => 'Auditor', 'quote' => 'Good.']);
        $entry = ActivityLog::firstOrFail();

        try {
            $entry->update(['action' => 'something else']);
            $this->fail('The log line was changed.');
        } catch (LogicException) {
            $this->assertSame('created', $entry->fresh()->action);
        }

        $this->expectException(LogicException::class);
        $entry->delete();
    }

    public function test_only_administrators_open_the_activity_log_and_login_history(): void
    {
        foreach (['finance', 'sales', 'content', 'facilitator'] as $role) {
            $this->actingAs($this->staff($role))->get('/admin/activity')->assertForbidden();
            $this->actingAs($this->staff($role))->get('/admin/logins')->assertForbidden();
            $this->actingAs($this->staff($role))->get('/admin/activity/export')->assertForbidden();
        }

        $admin = $this->staff();
        $this->actingAs($admin)->get('/admin/activity')->assertOk()->assertSee('Activity log');
        $this->actingAs($admin)->get('/admin/logins')->assertOk()->assertSee('Login history');
    }

    public function test_activity_log_filters_by_staff_member_section_and_date_and_exports_csv(): void
    {
        $admin = $this->staff();
        $finance = $this->staff('finance');
        $this->actingAs($admin);
        Testimonial::create(['name' => 'From admin', 'role' => 'x', 'quote' => 'q']);
        $this->actingAs($finance);
        $order = Order::create(['type' => 'invoice', 'description' => 'Consulting', 'customer_name' => 'Acme', 'customer_email' => 'acme@example.com', 'amount' => 100]);

        $this->actingAs($admin)->get('/admin/activity?user='.$finance->id)->assertOk()->assertSee('Finance Person')->assertDontSee('From admin');
        $this->actingAs($admin)->get('/admin/activity?section=Testimonials')->assertOk()->assertSee('From admin')->assertDontSee($order->fresh()->reference);
        $this->actingAs($admin)->get('/admin/activity?from=2999-01-01')->assertOk()->assertSee('Nothing has been recorded');

        $csv = $this->actingAs($admin)->get('/admin/activity/export?section=Payments');
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $body = $csv->streamedContent();
        $this->assertStringContainsString('When,"Staff member"', str_replace("\xEF\xBB\xBF", '', $body));
        $this->assertStringContainsString('Finance Person', $body);
        $this->assertStringNotContainsString('From admin', $body);
    }

    public function test_website_text_changes_are_logged_and_bank_detail_changes_alert_the_directors(): void
    {
        Mail::fake();
        $admin = $this->staff('admin', ['email' => 'director@example.com']);
        $this->staff('admin', ['email' => 'second.director@example.com']);
        config(['afroiso.alert_emails' => ['chair@example.com']]);

        $this->actingAs($admin)->put('/admin/texts/payments.bank_details', ['value' => "Bank: Example\nAccount: 123"])->assertRedirect('/admin/texts');

        $entry = ActivityLog::where('section', 'Website text')->firstOrFail();
        $this->assertSame("Bank: Example\nAccount: 123", $entry->new_values['wording']);
        Mail::assertSent(BankDetailsChanged::class, 3);
        Mail::assertSent(BankDetailsChanged::class, fn ($mail) => $mail->hasTo('chair@example.com') && $mail->changedBy === 'Admin Person');
        Mail::assertSent(BankDetailsChanged::class, fn ($mail) => $mail->hasTo('second.director@example.com'));

        $this->actingAs($admin)->put('/admin/texts/home.hero_title', ['value' => 'A new heading'])->assertRedirect('/admin/texts');
        Mail::assertSent(BankDetailsChanged::class, 3);
    }

    public function test_only_administrators_can_open_the_bank_details(): void
    {
        $this->actingAs($this->staff('content'))->get('/admin/texts')->assertOk()->assertDontSee('Bank details shown to customers');
        $this->actingAs($this->staff('finance'))->get('/admin/texts/payments.bank_details')->assertForbidden();
        $this->actingAs($this->staff('admin'))->get('/admin/texts')->assertOk()->assertSee('Bank details shown to customers');
        $this->actingAs($this->staff('content'))->get('/admin/texts/payments.bank_details')->assertForbidden();
        $this->actingAs($this->staff('content'))->put('/admin/texts/payments.bank_details', ['value' => 'My own account'])->assertForbidden();
        $this->assertNull(SiteText::custom('payments.bank_details'));
    }
}
