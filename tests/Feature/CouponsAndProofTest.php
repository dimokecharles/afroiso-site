<?php

namespace Tests\Feature;

use App\Mail\OrderMessage;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Support\SiteText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CouponsAndProofTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
    }

    private function order(array $extra = []): Order
    {
        return Order::create($extra + ['type' => 'enrolment', 'course_id' => $this->course->id, 'description' => 'Internal Auditor', 'customer_name' => 'Rudo Moyo', 'customer_email' => 'rudo@example.com', 'amount' => 250]);
    }

    private function coupon(array $extra = []): Coupon
    {
        return Coupon::create($extra + ['code' => 'EARLY20', 'type' => 'percent', 'value' => 20, 'is_active' => true]);
    }

    public function test_finance_manage_coupons(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance, 'web')->get('/admin/coupons/create')->assertOk()->assertSee('Kind of discount');
        $this->actingAs($finance, 'web')->post('/admin/coupons', ['code' => ' early 20 ', 'type' => 'percent', 'value' => 20, 'max_uses' => 5, 'is_active' => 1])->assertRedirect('/admin/coupons');
        $coupon = Coupon::first();
        $this->assertSame(['EARLY20', '20% off', 5, true], [$coupon->code, $coupon->label(), $coupon->max_uses, $coupon->is_active]);

        $this->actingAs($finance, 'web')->post('/admin/coupons', ['code' => 'EARLY20', 'type' => 'fixed', 'value' => 10])->assertSessionHasErrors('code');
        $this->actingAs($finance, 'web')->post('/admin/coupons', ['code' => 'TOOMUCH', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors('value');
        $this->actingAs($finance, 'web')->post('/admin/coupons', ['code' => 'BAD CODE!', 'type' => 'fixed', 'value' => 10])->assertSessionHasErrors('code');
        $this->actingAs($finance, 'web')->get('/admin/coupons')->assertOk()->assertSee('EARLY20')->assertSee('Active');
        $this->actingAs($finance, 'web')->put('/admin/coupons/' . $coupon->id, ['code' => 'EARLY20', 'type' => 'fixed', 'value' => 50])->assertRedirect();
        $this->assertSame(['US$50.00 off', false], [$coupon->fresh()->label(), $coupon->fresh()->is_active]);

        $this->actingAs($finance, 'web')->delete('/admin/coupons/' . $coupon->id)->assertRedirect();
        $this->assertSame(0, Coupon::count());
        $this->actingAs(User::factory()->create(['role' => 'sales']), 'web')->get('/admin/coupons')->assertStatus(403);
    }

    public function test_customer_applies_and_removes_a_coupon_on_the_pay_page(): void
    {
        config(['afroiso.uat' => true, 'afroiso.uat_password' => null, 'afroiso.payment_gateway' => 'test']);
        $order = $this->order();
        $this->coupon();
        $url = '/pay/' . $order->token;

        $this->get($url)->assertOk()->assertSee('Coupon code');
        $this->post($url . '/coupon', ['code' => 'nope'])->assertSessionHasErrors('code');
        $this->post($url . '/coupon', ['code' => ' early20 '])->assertRedirect($url);

        $order->refresh();
        $this->assertSame(['200.00', '50.00', 'EARLY20', 250.0], [$order->amount, $order->discount, $order->coupon_code, $order->listAmount()]);
        $this->get($url)->assertOk()->assertSee('US$250.00')->assertSee('US$50.00')->assertSee('US$200.00')->assertSee('is applied');

        $this->post($url . '/coupon', ['remove' => 1])->assertRedirect($url);
        $this->assertSame(['250.00', '0.00', null], [$order->fresh()->amount, $order->fresh()->discount, $order->fresh()->coupon_code]);

        // Applying it twice does not discount twice.
        $this->post($url . '/coupon', ['code' => 'EARLY20']);
        $this->post($url . '/coupon', ['code' => 'EARLY20']);
        $this->assertSame('200.00', $order->fresh()->amount);

        $this->post($url, ['outcome' => 'success'])->assertRedirect($url);
        $this->assertSame(['paid', '200.00'], [$order->fresh()->status, $order->fresh()->amount]);
        $this->post($url . '/coupon', ['remove' => 1])->assertStatus(403);
        $this->actingAs(User::factory()->create(), 'web')->get('/admin/coupons')->assertOk()->assertSeeInOrder(['EARLY20', '20% off', '1', 'US$50.00']);
        $this->actingAs(User::factory()->create(), 'web')->get('/admin/orders/' . $order->id)->assertOk()->assertSee('EARLY20: US$50.00 off a price of US$250.00');
    }

    public function test_coupon_rules_are_enforced(): void
    {
        $order = $this->order();
        $url = '/pay/' . $order->token . '/coupon';
        $other = Course::create(['title' => 'Other', 'slug' => 'other', 'fee' => 100, 'delivery' => 'E-learning', 'is_published' => true]);

        $this->coupon(['code' => 'OFF', 'is_active' => false]);
        $this->coupon(['code' => 'OLD', 'expires_on' => now()->subDay()]);
        $this->coupon(['code' => 'ELSEWHERE', 'course_id' => $other->id]);
        $this->coupon(['code' => 'ONCE', 'max_uses' => 1]);
        $this->order(['coupon_code' => 'ONCE', 'customer_email' => 'first@example.com']);

        foreach (['OFF', 'OLD', 'ELSEWHERE', 'ONCE'] as $code) {
            $this->post($url, ['code' => $code])->assertSessionHasErrors('code');
        }
        $this->assertNull($order->fresh()->coupon_code);

        $invoice = $this->order(['type' => 'invoice', 'course_id' => null]);
        $this->coupon(['code' => 'GOOD']);
        $this->post('/pay/' . $invoice->token . '/coupon', ['code' => 'GOOD'])->assertSessionHasErrors('code');
        $this->get('/pay/' . $invoice->token)->assertOk()->assertDontSee('Coupon code');

        // A fixed coupon larger than the price takes the price to zero, not below.
        $this->coupon(['code' => 'BIG', 'type' => 'fixed', 'value' => 900]);
        $this->post($url, ['code' => 'BIG'])->assertRedirect();
        $this->assertSame(['0.00', '250.00'], [$order->fresh()->amount, $order->fresh()->discount]);
    }

    public function test_a_full_coupon_completes_the_order_without_payment(): void
    {
        $order = $this->order();
        $this->coupon(['code' => 'FREE100', 'value' => 100]);
        $url = '/pay/' . $order->token;

        $this->post($url . '/free')->assertStatus(403);
        $this->post($url . '/coupon', ['code' => 'FREE100']);
        $this->get($url)->assertOk()->assertSee('Nothing to pay')->assertDontSee('Paying by bank transfer');
        $this->post($url . '/free')->assertRedirect($url);

        $order->refresh();
        $this->assertSame(['paid', 'coupon', 'FREE100'], [$order->status, $order->gateway, $order->gateway_reference]);
        Mail::assertSent(OrderMessage::class, fn ($mail) => $mail->kind === 'receipt');
    }

    public function test_customer_uploads_proof_and_finance_accepts_it(): void
    {
        SiteText::set('payments.bank_details', "AfroISO Institute\nAccount 123456");
        $order = $this->order();
        $url = '/pay/' . $order->token;

        $this->get($url)->assertOk()->assertSee('Paying by bank transfer?')->assertSee('Account 123456');
        $this->post($url . '/proof', [])->assertSessionHasErrors('proof');
        $this->post($url . '/proof', ['proof' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('proof');
        $this->post($url . '/proof', ['proof' => UploadedFile::fake()->create('transfer.pdf', 200, 'application/pdf')])->assertRedirect($url);

        $order->refresh();
        $this->assertTrue($order->hasProofToCheck());
        Storage::disk('local')->assertExists($order->proof_path);
        $this->get($url)->assertOk()->assertSee('We received your proof of payment (transfer.pdf)');

        // Uploading again replaces the first file.
        $first = $order->proof_path;
        $this->post($url . '/proof', ['proof' => UploadedFile::fake()->create('transfer-2.pdf', 200, 'application/pdf')]);
        Storage::disk('local')->assertMissing($first);

        $finance = User::factory()->create(['role' => 'finance']);
        $this->get('/admin/orders/' . $order->id . '/proof')->assertRedirect('/admin/login');
        $this->actingAs($finance, 'web')->get('/admin/orders?proof=1')->assertOk()->assertSee($order->reference)->assertSee('Proof to check');
        $this->actingAs($finance, 'web')->get('/admin/orders/' . $order->id)->assertOk()->assertSee('transfer-2.pdf')->assertSee('Accept proof and mark as paid');
        $this->actingAs($finance, 'web')->get('/admin/orders/' . $order->id . '/proof')->assertOk();
        $this->actingAs($finance, 'web')->put('/admin/orders/' . $order->id, ['action' => 'accept-proof'])->assertRedirect();

        $order->refresh();
        $this->assertSame(['paid', 'bank transfer'], [$order->status, $order->gateway]);
        Mail::assertSent(OrderMessage::class, fn ($mail) => $mail->kind === 'receipt');
        $this->actingAs($finance, 'web')->get('/admin/orders?proof=1')->assertOk()->assertDontSee($order->reference);
        auth()->logout();
        $this->post($url . '/proof', ['proof' => UploadedFile::fake()->create('late.pdf', 10, 'application/pdf')])->assertStatus(403);
    }

    public function test_declined_proof_is_removed_and_the_customer_can_send_another(): void
    {
        $order = $this->order();
        $this->post('/pay/' . $order->token . '/proof', ['proof' => UploadedFile::fake()->create('wrong.jpg', 100, 'image/jpeg')]);
        $path = $order->fresh()->proof_path;

        $this->actingAs(User::factory()->create(), 'web')->put('/admin/orders/' . $order->id, ['action' => 'decline-proof'])->assertRedirect();

        $order->refresh();
        $this->assertSame(['pending', null], [$order->status, $order->proof_path]);
        Storage::disk('local')->assertMissing($path);
        Mail::assertSent(OrderMessage::class, fn ($mail) => $mail->kind === 'paylink');
    }
}
