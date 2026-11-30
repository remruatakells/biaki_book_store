<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancellationTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $seller;
    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyer = User::factory()->create(['role' => 'buyer']);
        $this->seller = User::factory()->create(['role' => 'seller']);
        // One available copy remains after reserving the order's copy.
        $this->book = Book::create(['seller_id' => $this->seller->id, 'title' => 'Physical book', 'price' => 100, 'format' => 'physical', 'stock' => 1, 'shipping_fee' => 20, 'status' => 'approved']);
    }

    private function order(string $method = 'prepaid', string $delivery = 'pending'): Purchase
    {
        return Purchase::create([
            'book_id' => $this->book->id, 'user_id' => $this->buyer->id, 'amount' => $method === 'cod' ? 120 : 100,
            'status' => $method === 'cod' ? 'pending' : 'paid', 'payment_method' => $method, 'delivery_status' => $delivery,
            'shipping_name' => 'Buyer', 'shipping_phone' => '1234567890', 'shipping_address' => 'Aizawl',
        ]);
    }

    private function requestCancellation(Purchase $order): void
    {
        $this->actingAs($this->buyer)->post(route('purchases.cancellation', $order), ['reason' => 'I no longer need this book.'])
            ->assertRedirect(route('library', ['type' => 'physical', 'order' => $order->id]).'#library-order-'.$order->id);
    }

    public function test_paid_cancellation_requires_review_and_restores_stock_once(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer)->get(route('library'))->assertOk()->assertSee('Request cancellation &amp; refund', false);
        $this->requestCancellation($order);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('pending', $order->fresh()->cancellation_status);
        $this->assertSame(1, $this->book->fresh()->stock);
        $this->actingAs($this->seller)->get(route('seller.orders.index', ['request' => 'pending']))->assertOk()
            ->assertSee('Cancellation requested')->assertDontSee('Save request decision')->assertDontSee('Save delivery update')
            ->assertViewHas('requestCount', 1);
        $this->get(route('seller.orders.show', $order))->assertOk()->assertSee('Save request decision');
        $this->get(route('seller.books.index'))->assertOk()->assertSee('Cancellation requests');
        $this->patchJson(route('seller.orders.delivery', $order), ['delivery_status' => 'delivered'])->assertUnprocessable();
        $this->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertOk();
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->delivery_status);
        $this->assertSame('approved', $order->fresh()->cancellation_status);
        $this->assertSame($this->seller->id, $order->fresh()->cancellation_reviewed_by);
        $this->assertNotNull($order->fresh()->cancellation_reviewed_at);
        $this->assertSame(2, $this->book->fresh()->stock);
        $this->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertUnprocessable();
        $this->assertSame(2, $this->book->fresh()->stock);
        $summary = Book::withSalesSummary()->findOrFail($this->book->id);
        $this->assertSame(0, $summary->sold_count);
        $this->assertSame(0.0, (float) $summary->collected_amount);
        $this->assertSame(100.0, (float) $summary->refunded_amount);
    }

    public function test_unpaid_cod_is_cancelled_without_recording_a_refund(): void
    {
        $order = $this->order('cod');
        $this->requestCancellation($order);
        $this->actingAs($this->seller)->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertOk();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(2, $this->book->fresh()->stock);
        $this->assertSame(0.0, (float) Book::withSalesSummary()->findOrFail($this->book->id)->refunded_amount);
        $this->actingAs($this->buyer)->get(route('library'))->assertOk()->assertSee('Order cancelled. No payment collected.')
            ->assertDontSee('Payment due on delivery')->assertDontSee('aria-label="Delivery progress"', false);
        $this->get(route('books.show', $this->book))->assertOk()->assertSee('Cancelled')->assertSee('View order');
        $this->actingAs($this->seller)->get(route('seller.orders.index', ['delivery' => 'cancelled']))->assertOk()
            ->assertViewHas('counts', fn ($counts) => $counts['cancelled'] === 1);
    }

    public function test_rejection_requires_a_reason_and_resumes_delivery(): void
    {
        $order = $this->order();
        $this->requestCancellation($order);
        $this->actingAs($this->seller)->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'rejected'])
            ->assertUnprocessable()->assertJsonValidationErrors('response');
        $this->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'rejected', 'response' => 'Please contact us to resolve this request.'])->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, $this->book->fresh()->stock);
        $this->patchJson(route('seller.orders.delivery', $order), ['delivery_status' => 'shipped'])->assertOk();
        $this->actingAs($this->buyer)->get(route('library'))->assertOk()->assertSee('Rejected')->assertSee('Please contact us to resolve this request.');
        $this->post(route('purchases.cancellation', $order), ['reason' => 'I want to request again.'])->assertUnprocessable();
    }

    public function test_delivered_pdf_and_closed_orders_cannot_request_cancellation(): void
    {
        $order = $this->order('prepaid', 'delivered');
        $this->actingAs($this->buyer)->post(route('purchases.cancellation', $order), ['reason' => 'Please cancel my order.'])->assertUnprocessable();
        $this->get(route('library'))->assertOk()->assertDontSee('Send request');
        $order->update(['delivery_status' => 'pending', 'status' => 'refunded']);
        $this->post(route('purchases.cancellation', $order), ['reason' => 'Please cancel my order.'])->assertUnprocessable();
        $this->book->update(['format' => 'pdf', 'stock' => null, 'pdf_path' => 'test.pdf']);
        $order->update(['status' => 'paid', 'delivery_status' => 'not_applicable']);
        $this->post(route('purchases.cancellation', $order), ['reason' => 'Please cancel my order.'])->assertUnprocessable();
        $this->get(route('library'))->assertOk()->assertDontSee('Send request');
    }

    public function test_shipped_approval_requires_interception_and_does_not_restock_in_transit(): void
    {
        $order = $this->order('prepaid', 'shipped');
        $this->requestCancellation($order);
        $this->actingAs($this->seller)->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertUnprocessable();
        $this->assertSame('pending', $order->fresh()->cancellation_status);
        $this->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved', 'shipment_resolved' => true])->assertOk();
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame(1, $this->book->fresh()->stock);
    }

    public function test_cancellation_endpoints_enforce_buyer_and_seller_ownership(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->post(route('purchases.cancellation', $order), ['reason' => 'Please cancel this order.'])->assertNotFound();
        $this->requestCancellation($order);
        $this->actingAs(User::factory()->create(['role' => 'seller']))->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertNotFound();
        $this->actingAs($this->buyer)->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($this->seller)->post(route('purchases.cancellation', $order), ['reason' => 'Please cancel this order.'])->assertForbidden();
        $this->assertSame('pending', $order->fresh()->cancellation_status);
    }

    public function test_duplicate_requests_and_payment_changes_are_blocked_during_review(): void
    {
        $order = $this->order();
        $this->requestCancellation($order);
        $this->post(route('purchases.cancellation', $order), ['reason' => 'Second request should fail.'])->assertUnprocessable();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.purchases.refund', $order))->assertUnprocessable();
        $this->actingAs($this->seller)->patchJson(route('seller.payments.confirm', $order))->assertUnprocessable();
        $this->get(route('seller.books.show', $this->book), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('Save request decision')->assertDontSee('Save delivery update');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, $this->book->fresh()->stock);
    }

    public function test_order_list_is_compact_and_live_detail_changes_after_approval(): void
    {
        $order = $this->order();
        $this->requestCancellation($order);
        $this->actingAs($this->seller)->get(route('seller.orders.index'))->assertOk()
            ->assertSee('data-seller-live-region', false)->assertSee('data-seller-book-url', false)
            ->assertDontSee($order->tracking_number)->assertDontSee($order->shipping_address)
            ->assertDontSee('Save request decision')->assertDontSee('Save delivery update');
        $detailUrl = route('seller.orders.show', $order);
        $before = $this->get($detailUrl)->assertOk()->assertSee($order->shipping_address)
            ->assertSee($order->tracking_number)->assertSee('Save request decision')->assertDontSee('Save delivery update');
        $this->assertStringContainsString('no-store', $before->headers->get('Cache-Control'));
        $this->patchJson(route('seller.orders.cancellation', $order), ['decision' => 'approved'])->assertOk();
        $this->get($detailUrl)->assertOk()->assertSee('Approved')->assertSee('Refunded')
            ->assertDontSee('Save request decision')->assertDontSee('Save delivery update');
        $after = $this->get(route('seller.orders.index', ['request' => 'pending']))->assertOk()
            ->assertViewHas('requestCount', 0)->assertViewHas('purchases', fn ($rows) => $rows->total() === 0);
        $this->assertStringContainsString('no-store', $after->headers->get('Cache-Control'));
        $this->get(route('seller.orders.index'))->assertOk()
            ->assertViewHas('counts', fn ($counts) => $counts['cancelled'] === 1 && $counts['pending'] === 0);
    }

    public function test_rejection_updates_order_detail_and_access_is_scoped(): void
    {
        $order = $this->order();
        $this->requestCancellation($order);
        $detailUrl = route('seller.orders.show', $order);
        $this->actingAs(User::factory()->create(['role' => 'seller']))->get($detailUrl)->assertNotFound();
        $this->actingAs($this->buyer)->get($detailUrl)->assertForbidden();
        $this->actingAs($this->seller)->patchJson(route('seller.orders.cancellation', $order), [
            'decision' => 'rejected', 'response' => 'Contact us to arrange another solution.',
        ])->assertOk();
        $this->get($detailUrl)->assertOk()->assertSee('Rejected')->assertSee('Contact us to arrange another solution.')
            ->assertSee('Save delivery update')->assertDontSee('Save request decision');
        $this->get(route('seller.orders.index', ['request' => 'pending']))->assertOk()->assertViewHas('requestCount', 0);
        $this->book->update(['format' => 'pdf']);
        $this->get($detailUrl)->assertNotFound();
    }

    public function test_pending_request_pagination_stays_valid_after_the_last_page_changes(): void
    {
        $last = null;
        for ($number = 0; $number < 16; $number++) {
            $last = $this->order();
            $last->cancellation_status = 'pending';
            $last->cancellation_reason = 'Please cancel this order.';
            $last->save();
        }
        $this->actingAs($this->seller)->get(route('seller.orders.index', ['request' => 'pending', 'page' => 2]))
            ->assertOk()->assertViewHas('purchases', fn ($rows) => $rows->currentPage() === 2 && $rows->count() === 1);
        $this->patchJson(route('seller.orders.cancellation', $last), ['decision' => 'rejected', 'response' => 'Please contact us.'])->assertOk();
        $this->get(route('seller.orders.index', ['request' => 'pending', 'page' => 2]))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->currentPage() === 1 && $rows->count() === 15)
            ->assertViewHas('requestCount', 15);
    }

    public function test_buyer_ajax_request_returns_updated_row_and_dialog_without_a_redirect(): void
    {
        $order = $this->order();
        $response = $this->actingAs($this->buyer)->postJson(route('purchases.cancellation', $order), [
            'reason' => 'Please cancel this physical order.',
        ])->assertOk()->assertJsonPath('item_html', fn ($html) => str_contains($html, 'Cancellation requested')
            && str_contains($html, 'Awaiting seller review') && str_contains($html, 'Please cancel this physical order.')
            && str_contains($html, 'data-library-order-row="'.$order->id.'"')
            && str_contains($html, 'id="library-order-'.$order->id.'"')
            && ! str_contains($html, 'data-buyer-cancellation'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, $this->book->fresh()->stock);
        $this->postJson(route('purchases.cancellation', $order), ['reason' => 'Duplicate request from another tab.'])
            ->assertUnprocessable()->assertJsonPath('item_html', fn ($html) => str_contains($html, 'Cancellation requested') && !str_contains($html, 'data-buyer-cancellation'));
    }

    public function test_stale_delivered_order_updates_buyer_display_instead_of_leaving_the_old_form(): void
    {
        $order = $this->order('prepaid', 'delivered');
        $this->actingAs($this->buyer)->postJson(route('purchases.cancellation', $order), ['reason' => 'Please cancel this order.'])
            ->assertUnprocessable()->assertJsonPath('item_html', fn ($html) => str_contains($html, 'Delivered') && !str_contains($html, 'data-buyer-cancellation'));
        $this->assertNull($order->fresh()->cancellation_status);
    }

    public function test_ajax_validation_preserves_the_form_and_never_returns_another_buyers_order(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer)->postJson(route('purchases.cancellation', $order), ['reason' => 'no'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason')->assertJsonMissingPath('item_html');
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->postJson(route('purchases.cancellation', $order), ['reason' => 'Not my physical order.'])
            ->assertNotFound()->assertJsonMissingPath('item_html');
        $this->assertNull($order->fresh()->cancellation_status);
    }

    public function test_seller_action_response_contains_the_fresh_detail_and_filtered_list(): void
    {
        $order = $this->order();
        $this->requestCancellation($order);
        $response = $this->actingAs($this->seller)->patchJson(route('seller.orders.cancellation', $order), [
            'decision' => 'approved', 'orders_context' => '1', 'orders_request' => 'pending', 'orders_page' => '1',
        ])->assertOk()->assertJsonPath('order_html', fn ($html) => str_contains($html, 'Approved') && str_contains($html, 'Refunded') && !str_contains($html, 'Save request decision'))
            ->assertJsonPath('orders_html', fn ($html) => str_contains($html, 'No matching orders')
                && !str_contains($html, 'data-seller-order-row="'.$order->id.'"') && str_contains($html, 'data-cancellation-count'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_rejection_delivery_and_collection_each_return_a_fresh_snapshot(): void
    {
        $order = $this->order('cod');
        $this->requestCancellation($order);
        $this->actingAs($this->seller)->patchJson(route('seller.orders.cancellation', $order), [
            'decision' => 'rejected', 'response' => 'Please contact us.', 'orders_context' => '1',
        ])->assertOk()->assertJsonPath('order_html', fn ($html) => str_contains($html, 'Rejected') && str_contains($html, 'Save delivery update') && !str_contains($html, 'Save request decision'));
        $this->patchJson(route('seller.orders.delivery', $order), ['delivery_status' => 'delivered', 'orders_context' => '1'])
            ->assertOk()->assertJsonPath('order_html', fn ($html) => str_contains($html, 'Confirm cash collected'))
            ->assertJsonPath('orders_html', fn ($html) => str_contains($html, 'Delivered'));
        $this->patchJson(route('seller.payments.confirm', $order), ['orders_context' => '1'])
            ->assertOk()->assertJsonPath('order_html', fn ($html) => str_contains($html, 'Paid') && !str_contains($html, 'Confirm cash collected'));
    }

    public function test_reason_validation_preserves_the_buyer_dialog_context(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer)->from(route('library'))->post(route('purchases.cancellation', $order), [
            'reason' => 'no', 'cancellation_purchase_id' => $order->id,
        ])->assertSessionHasErrors('reason');
        $this->get(route('library'))->assertOk()->assertSee('data-reopen', false);
        $this->assertNull($order->fresh()->cancellation_status);
    }
}
