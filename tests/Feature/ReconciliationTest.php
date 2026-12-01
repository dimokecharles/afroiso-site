<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $extra = []): Order
    {
        return Order::create($extra + ['type' => 'invoice', 'description' => 'Gap analysis', 'customer_name' => 'Rudo Moyo', 'customer_email' => 'rudo@example.com', 'amount' => 400]);
    }

    public function test_report_totals_what_was_received_and_refunded_in_the_period(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);
        $this->order(['amount' => 400])->markPaid('manual');
        $this->order(['amount' => 250, 'type' => 'enrolment', 'description' => 'Internal Auditor'])->markPaid('test', 'TEST-1');
        $refunded = $this->order(['amount' => 100]);
        $refunded->markPaid('manual');
        $refunded->markRefunded();
        $this->order(['amount' => 75]);
        $old = $this->order(['amount' => 999, 'customer_name' => 'Old Customer']);
        $old->forceFill(['created_at' => '2020-01-05 10:00:00', 'paid_at' => '2020-01-06 10:00:00', 'status' => 'paid'])->save();

        $this->actingAs($finance)->get('/admin/orders/reconciliation')
            ->assertOk()
            ->assertSee('US$750.00')
            ->assertSee('US$100.00')
            ->assertSee('US$650.00')
            ->assertSee('US$75.00')
            ->assertSee('Internal Auditor')
            ->assertDontSee('Old Customer');

        $this->actingAs($finance)->get('/admin/orders/reconciliation?from=2020-01-01&to=2020-01-31')
            ->assertOk()->assertSee('Old Customer')->assertSee('US$999.00')->assertDontSee('Internal Auditor');
        // Dates the wrong way round are swapped.
        $this->actingAs($finance)->get('/admin/orders/reconciliation?from=2020-01-31&to=2020-01-01')->assertOk()->assertSee('Old Customer');
        $this->actingAs($finance)->get('/admin/orders')->assertOk()->assertSee('Reconciliation report');
    }

    public function test_spreadsheet_download_lists_the_period_and_neutralises_formulas(): void
    {
        $this->order(['customer_name' => '=HYPERLINK("http://bad")', 'amount' => 400])->markPaid('manual');

        $response = $this->actingAs(User::factory()->create())->get('/admin/orders/reconciliation/export');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('afroiso-payments-', $response->headers->get('Content-Disposition'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Reference,Type,For,Customer', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('400.00', $csv);
    }

    public function test_report_is_for_the_payments_area_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'sales']))->get('/admin/orders/reconciliation')->assertStatus(403);
        $this->actingAs(User::factory()->create(['role' => 'sales']))->get('/admin/orders/reconciliation/export')->assertStatus(403);
        $this->get('/admin/orders/reconciliation')->assertRedirect('/admin/login');
    }

    public function test_paid_publication_orders_are_tracked_until_sent(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $book = Publication::first();
        $order = $this->order(['type' => 'publication', 'publication_id' => $book->id, 'description' => $book->title, 'amount' => 40]);

        $this->assertFalse($order->needsSending());
        $this->actingAs($admin)->put('/admin/orders/' . $order->id, ['action' => 'mark-sent']);
        $this->assertNull($order->fresh()->fulfilled_at);

        $order->markPaid('manual');
        $invoice = $this->order(['customer_name' => 'Invoice Client']);
        $invoice->markPaid('manual');

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Publications to send');
        $this->actingAs($admin)->get('/admin/orders?to_send=1')->assertOk()->assertSee($order->reference)->assertDontSee($invoice->reference)->assertSee('To send');
        $this->actingAs($admin)->get('/admin/orders/' . $order->id)->assertOk()->assertSee('Not sent yet')->assertSee('Mark as sent to the customer');

        $this->actingAs($admin)->put('/admin/orders/' . $order->id, ['action' => 'mark-sent'])->assertRedirect();
        $this->assertNotNull($order->fresh()->fulfilled_at);
        $this->assertSame(0, Order::toSend()->count());
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('Publications to send');

        $this->actingAs($admin)->put('/admin/orders/' . $order->id, ['action' => 'mark-unsent'])->assertRedirect();
        $this->assertTrue($order->fresh()->needsSending());
    }
}
