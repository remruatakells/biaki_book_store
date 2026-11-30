<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuantityCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Book $book;
    private User $buyer;
    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyer = User::factory()->create(['role' => 'buyer']);
        $this->seller = User::factory()->create(['role' => 'seller']);
        $this->book = Book::create(['seller_id' => $this->seller->id, 'title' => 'Quantity test book', 'price' => 100, 'gst_rate' => 18, 'format' => 'physical', 'stock' => 5, 'shipping_fee' => 20, 'status' => 'approved']);
        $this->actingAs($this->buyer);
    }

    private function payload(string $method, mixed $quantity): array
    {
        return ['payment_method' => $method, 'quantity' => $quantity, 'demo_payment_confirmed' => '1', 'shipping_name' => 'Buyer', 'shipping_phone' => '1234567890', 'shipping_address' => 'Aizawl'];
    }

    public function test_multiple_prepaid_copies_update_totals_stock_and_sales(): void
    {
        $this->get(route('books.show', $this->book))->assertOk()->assertSee('name="quantity"', false)->assertSee('max="5"', false)
            ->assertSee('data-checkout-open', false)->assertSee('data-checkout-dialog', false);
        $this->postJson(route('purchases.store', $this->book), [...$this->payload('prepaid', 3), 'quoted_total' => '354.00'])->assertOk();
        $order = Purchase::sole();
        $this->assertSame(3, $order->quantity);
        $this->assertSame('300.00', $order->subtotal);
        $this->assertSame('54.00', $order->gst_amount);
        $this->assertSame('0.00', $order->shipping_fee);
        $this->assertSame('354.00', $order->amount);
        $this->assertSame(2, $this->book->fresh()->stock);
        $this->get(route('library'))->assertOk()->assertSee('Qty 3');
        $this->actingAs($this->seller)->get(route('seller.catalogue'))->assertOk()
            ->assertViewHas('books', fn ($rows) => $rows->first()->sold_count === 3 && $rows->first()->purchases_count === 1);
        $this->get(route('seller.orders.index'))->assertOk()->assertSee('Qty 3');
        $this->get(route('seller.payments'))->assertOk()->assertSee('Qty 3');
    }

    public function test_cod_charges_delivery_once_and_rounds_gst_on_the_subtotal(): void
    {
        $this->book->update(['price' => '99.99']);
        $this->postJson(route('purchases.store', $this->book), [...$this->payload('cod', 3), 'quoted_total' => '373.96'])->assertOk();
        $order = Purchase::sole();
        $this->assertSame('299.97', $order->subtotal);
        $this->assertSame('53.99', $order->gst_amount);
        $this->assertSame('20.00', $order->shipping_fee);
        $this->assertSame('373.96', $order->amount);
        $this->assertSame('pending', $order->status);
    }

    public function test_prepaid_success_has_a_separate_private_screen_and_refresh_does_not_reorder(): void
    {
        $response = $this->postJson(route('purchases.store', $this->book), $this->payload('prepaid', 3))->assertOk();
        $order = Purchase::sole();
        $url = route('purchases.success', $order);
        $response->assertJsonPath('redirect', $url)
            ->assertJsonPath('success_html', fn ($html) => str_contains($html, 'Payment successful!') && str_contains($html, 'Quantity: 3') && ! str_contains($html, 'Confirm your order'));
        $this->get(route('books.show', $this->book))->assertOk()->assertSee('data-payment-success-dialog', false);
        $this->get($url)->assertOk()->assertSee('Payment successful!')->assertSee('Quantity: 3')
            ->assertSee('₹354.00')->assertSee($order->tracking_number)->assertSee('View order &amp; tracking', false)
            ->assertDontSee('data-payment-dialog', false)->assertDontSee('Confirm your order');
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('purchases', 1);
        $this->assertSame(2, $this->book->fresh()->stock);
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->get($url)->assertNotFound();
        $this->actingAs($this->seller)->get($url)->assertForbidden();
    }

    public function test_pdf_success_screen_has_reading_actions_and_rejects_unpaid_or_refunded_orders(): void
    {
        $this->book->update(['format' => 'pdf', 'pdf_path' => 'test.pdf', 'stock' => null]);
        $this->post(route('purchases.store', $this->book), $this->payload('prepaid', 1))
            ->assertRedirect(route('purchases.success', Purchase::sole()));
        $order = Purchase::sole();
        $url = route('purchases.success', $order);
        $this->get($url)->assertOk()->assertSee('Open PDF')->assertSee('Download PDF')->assertDontSee('Deliver to');
        $order->update(['status' => 'pending']);
        $this->get($url)->assertNotFound();
        $order->update(['status' => 'refunded']);
        $this->get($url)->assertNotFound();
    }

    public function test_cod_orders_do_not_use_the_prepaid_success_screen(): void
    {
        $this->postJson(route('purchases.store', $this->book), $this->payload('cod', 1))
            ->assertOk()->assertJsonPath('redirect', route('library'));
        $order = Purchase::sole();
        $this->get(route('purchases.success', $order))->assertNotFound();
        $order->update(['status' => 'paid']);
        $this->get(route('purchases.success', $order))->assertNotFound();
    }

    public function test_invalid_or_unavailable_quantities_never_reserve_stock(): void
    {
        foreach ([0, -1, 1.5, 1000, 'invalid'] as $quantity) {
            $this->postJson(route('purchases.store', $this->book), $this->payload('cod', $quantity))
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }
        $this->postJson(route('purchases.store', $this->book), $this->payload('cod', 6))->assertUnprocessable();
        $this->assertSame(5, $this->book->fresh()->stock);
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_second_buyer_cannot_buy_more_than_the_remaining_stock(): void
    {
        $this->postJson(route('purchases.store', $this->book), $this->payload('prepaid', 3))->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'buyer']))
            ->postJson(route('purchases.store', $this->book), $this->payload('cod', 3))->assertUnprocessable();
        $this->assertSame(2, $this->book->fresh()->stock);
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_cancelling_restores_the_entire_quantity_once(): void
    {
        $this->postJson(route('purchases.store', $this->book), $this->payload('prepaid', 3))->assertOk();
        $order = Purchase::sole();
        $this->post(route('purchases.cancellation', $order), ['reason' => 'Please cancel all three copies.'])->assertRedirect();
        $this->actingAs($this->seller)->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertOk();
        $this->assertSame(5, $this->book->fresh()->stock);
        $this->assertSame('refunded', $order->fresh()->status);
        $summary = Book::withSalesSummary()->findOrFail($this->book->id);
        $this->assertSame(0, $summary->sold_count);
        $this->assertSame(354.0, (float) $summary->refunded_amount);
        $this->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertUnprocessable();
        $this->assertSame(5, $this->book->fresh()->stock);
    }

    public function test_pdf_does_not_allow_multiple_copies_and_stale_quotes_are_rejected(): void
    {
        $this->postJson(route('purchases.store', $this->book), [...$this->payload('prepaid', 3), 'quoted_total' => '118.00'])->assertUnprocessable();
        $this->assertSame(5, $this->book->fresh()->stock);
        $this->book->update(['format' => 'pdf', 'pdf_path' => 'test.pdf', 'stock' => null]);
        $this->get(route('books.show', $this->book))->assertOk()->assertDontSee('name="quantity"', false);
        $this->postJson(route('purchases.store', $this->book), $this->payload('prepaid', 2))->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseCount('purchases', 0);
    }
}
