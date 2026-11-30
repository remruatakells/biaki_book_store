<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentAndOrderTest extends TestCase
{
    use RefreshDatabase;

    private function book(string $format = 'physical'): Book
    {
        return Book::create([
            'seller_id' => User::factory()->create(['role' => 'seller'])->id,
            'title' => 'Test book', 'price' => 100, 'shipping_fee' => $format === 'physical' ? 20 : 0,
            'format' => $format, 'stock' => $format === 'physical' ? 2 : null,
            'pdf_path' => $format === 'pdf' ? 'ebooks/test.pdf' : null, 'status' => 'approved',
        ]);
    }

    private function shipping(string $method): array
    {
        return ['payment_method' => $method, 'shipping_name' => 'Buyer', 'shipping_phone' => '1234567890', 'shipping_address' => 'Aizawl'];
    }

    private function purchase(Book $book, string $method): Purchase
    {
        return Purchase::create([
            'book_id' => $book->id, 'user_id' => User::factory()->create(['role' => 'buyer'])->id,
            'amount' => 120, 'payment_method' => $method, 'status' => 'pending', 'delivery_status' => 'pending',
        ]);
    }

    public function test_cod_is_pending_until_delivery_and_collection(): void
    {
        $book = $this->book();
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->post(route('purchases.store', $book), $this->shipping('cod'))->assertRedirect(route('library'));
        $purchase = Purchase::sole();
        $this->assertSame('pending', $purchase->status);
        $this->assertSame('cod', $purchase->payment_method);
        $tracking = $purchase->tracking_number;
        $this->assertMatchesRegularExpression('/^MB-[0-9A-HJKMNP-TV-Z]{26}$/', $tracking);
        $this->assertSame('120.00', $purchase->amount);
        $this->assertSame(1, $book->fresh()->stock);
        $this->get(route('library'))->assertOk()->assertSee('Payment due on delivery')->assertSee($tracking)->assertDontSee('Refunded');

        $this->actingAs($book->seller)->get(route('seller.orders.show', $purchase))->assertOk()->assertSee('Save delivery update')->assertSee($tracking)->assertDontSee('name="tracking_number"', false);
        $this->get(route('seller.payments'))->assertOk()->assertDontSee('Save delivery update');
        $this->patch(route('seller.payments.confirm', $purchase))->assertStatus(422);
        $this->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'shipped', 'tracking_number' => 'TRACK-1'])->assertRedirect();
        $this->assertSame('pending', $purchase->fresh()->status);
        $this->assertSame($tracking, $purchase->fresh()->tracking_number);
        $this->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'delivered'])->assertRedirect();
        $this->patch(route('seller.payments.confirm', $purchase))->assertRedirect();
        $this->assertSame('paid', $purchase->fresh()->status);
        $this->patch(route('seller.payments.confirm', $purchase))->assertStatus(422);
        $this->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'shipped'])->assertStatus(422);
    }

    public function test_prepaid_shipping_requires_receipt_confirmation(): void
    {
        $book = $this->book();
        $purchase = $this->purchase($book, 'prepaid');
        $this->actingAs($book->seller)->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'shipped'])->assertStatus(422);
        $this->patch(route('seller.payments.confirm', $purchase))->assertRedirect();
        $this->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'shipped'])->assertRedirect();
        $this->assertSame('shipped', $purchase->fresh()->delivery_status);
    }

    public function test_pdf_rejects_cod_and_demo_payment_unlocks_download(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ebooks/test.pdf', 'test PDF');
        $book = $this->book('pdf');
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->post(route('purchases.store', $book), ['payment_method' => 'cod'])->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('purchases', 0);
        $this->post(route('purchases.store', $book), ['payment_method' => 'prepaid'])->assertSessionHasErrors('demo_payment_confirmed');
        $this->postJson(route('purchases.store', $book), ['payment_method' => 'prepaid', 'demo_payment_confirmed' => '1'])
            ->assertOk()->assertJsonPath('redirect', route('purchases.success', Purchase::sole()));
        $purchase = Purchase::sole();
        $this->assertSame('paid', $purchase->status);
        $this->assertNull($purchase->tracking_number);
        $this->get(route('purchases.download', $purchase))->assertDownload('Test book.pdf');
        $this->postJson(route('purchases.store', $book), ['payment_method' => 'prepaid', 'demo_payment_confirmed' => '1'])->assertOk();
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_demo_prepaid_payment_creates_paid_physical_order(): void
    {
        $book = $this->book();
        $this->actingAs(User::factory()->create(['role' => 'buyer']))
            ->postJson(route('purchases.store', $book), $this->shipping('prepaid'))
            ->assertUnprocessable()->assertJsonValidationErrors('demo_payment_confirmed');
        $this->assertSame(2, $book->fresh()->stock);
        $this->postJson(route('purchases.store', $book), [...$this->shipping('prepaid'), 'demo_payment_confirmed' => '1'])
            ->assertOk()->assertJsonPath('redirect', route('purchases.success', Purchase::sole()));
        $purchase = Purchase::sole();
        $this->assertSame('paid', $purchase->status);
        $this->assertSame('100.00', $purchase->amount);
        $this->assertSame('0.00', $purchase->shipping_fee);
        $this->assertSame(1, $book->fresh()->stock);
        $this->actingAs($book->seller)->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'shipped'])->assertRedirect();
    }

    public function test_existing_pending_pdf_can_complete_demo_payment(): void
    {
        $book = $this->book('pdf');
        $purchase = $this->purchase($book, 'prepaid');
        $this->actingAs($purchase->user)->get(route('purchases.download', $purchase))->assertForbidden();
        $this->postJson(route('purchases.store', $book), ['payment_method' => 'prepaid', 'demo_payment_confirmed' => '1'])->assertOk();
        $this->assertSame('paid', $purchase->fresh()->status);
        $this->assertDatabaseCount('purchases', 1);
        $purchase->update(['status' => 'refunded']);
        $this->postJson(route('purchases.store', $book), ['payment_method' => 'prepaid', 'demo_payment_confirmed' => '1'])->assertUnprocessable();
        $this->assertSame('refunded', $purchase->fresh()->status);
    }

    public function test_pdf_opens_inline_only_for_the_paid_owner(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ebooks/test.pdf', '%PDF-1.4 sample');
        $book = $this->book('pdf');
        $purchase = $this->purchase($book, 'prepaid');
        $url = route('purchases.open', $purchase);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($purchase->user)->get($url)->assertForbidden();
        $this->get(route('library'))->assertOk()->assertDontSee('data-library-open', false);
        $purchase->update(['status' => 'paid']);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="Test book.pdf"')
            ->assertStreamedContent('%PDF-1.4 sample');
        $this->get(route('library'))->assertOk()->assertSee('Open PDF')->assertSee('Download PDF')->assertSee('data-library-open', false);
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->get($url)->assertForbidden();
        $this->actingAs($purchase->user);
        $purchase->update(['status' => 'refunded']);
        $this->get($url)->assertForbidden();
        $this->get(route('library'))->assertOk()->assertDontSee('data-library-open', false);
        $purchase->update(['status' => 'paid']);
        Storage::disk('local')->delete('ebooks/test.pdf');
        $this->get($url)->assertNotFound();
        $physical = $this->purchase($this->book(), 'cod');
        $physical->update(['user_id' => $purchase->user_id, 'status' => 'paid']);
        $this->get(route('purchases.open', $physical))->assertForbidden();
    }

    public function test_invalid_checkout_does_not_reserve_stock(): void
    {
        $book = $this->book();
        $this->actingAs(User::factory()->create(['role' => 'buyer']))
            ->post(route('purchases.store', $book), $this->shipping('invalid'))->assertSessionHasErrors('payment_method');
        $this->assertSame(2, $book->fresh()->stock);
        $book->update(['stock' => 0]);
        $this->post(route('purchases.store', $book), $this->shipping('cod'))->assertStatus(422);
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_sellers_cannot_access_other_sellers_orders_or_payments(): void
    {
        $book = $this->book();
        $purchase = $this->purchase($book, 'cod');
        $other = User::factory()->create(['role' => 'seller']);
        $this->actingAs($other)->get(route('seller.orders.index'))->assertOk()->assertDontSee('Test book');
        $this->get(route('seller.payments'))->assertOk()->assertDontSee('Test book');
        $this->patch(route('seller.payments.confirm', $purchase))->assertNotFound();
        $this->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'shipped'])->assertNotFound();
        $this->actingAs($purchase->user)->patch(route('seller.payments.confirm', $purchase))->assertForbidden();
    }

    public function test_refunded_orders_cannot_ship_and_pending_orders_cannot_be_refunded(): void
    {
        $book = $this->book();
        $purchase = $this->purchase($book, 'cod');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('admin.purchases.refund', $purchase))->assertStatus(422);
        $purchase->update(['status' => 'refunded']);
        $this->actingAs($book->seller)->patch(route('seller.orders.delivery', $purchase), ['delivery_status' => 'shipped'])->assertStatus(422);
        $this->patch(route('seller.payments.confirm', $purchase))->assertStatus(422);
    }

    public function test_tracking_numbers_are_unique_and_existing_orders_are_backfilled(): void
    {
        $book = $this->book();
        $first = $this->purchase($book, 'cod');
        $second = $this->purchase($book, 'prepaid');
        $this->assertNotSame($first->tracking_number, $second->tracking_number);
        $second->tracking_number = null;
        $second->save();
        $pdf = $this->purchase($this->book('pdf'), 'prepaid');
        $migration = require database_path('migrations/2026_11_29_000005_generate_order_tracking_numbers.php');
        $migration->up();
        $this->assertSame($first->tracking_number, $first->fresh()->tracking_number);
        $this->assertStringStartsWith('MB-', $second->fresh()->tracking_number);
        $this->assertNotSame($first->tracking_number, $second->fresh()->tracking_number);
        $this->assertNull($pdf->fresh()->tracking_number);
        $tracking = $second->fresh()->tracking_number;
        $migration->up();
        $this->assertSame($tracking, $second->fresh()->tracking_number);
    }

    public function test_library_filters_search_and_counts_are_scoped_to_the_buyer(): void
    {
        $physical = $this->purchase($this->book(), 'cod');
        $pdfBook = $this->book('pdf');
        $pdfBook->update(['title' => 'Digital stories', 'author' => 'Library Author']);
        $pdf = $this->purchase($pdfBook, 'prepaid');
        $pdf->update(['user_id' => $physical->user_id, 'status' => 'paid']);
        $foreign = $this->purchase($this->book(), 'cod');
        $this->actingAs($physical->user)->get(route('library'))
            ->assertOk()->assertSee('Download PDF')->assertSee('Delivery &amp; order details', false)
            ->assertSee('data-library-details="library-order-'.$physical->id.'"', false)
            ->assertSee('id="library-order-'.$pdf->id.'"', false)
            ->assertViewHas('counts', ['all' => 2, 'pdf' => 1, 'physical' => 1]);
        $this->get(route('library', ['type' => 'pdf']))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $pdf->id);
        $this->get(route('library', ['type' => 'physical']))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $physical->id);
        foreach (['Digital stories', 'Library Author'] as $search) {
            $this->get(route('library', ['q' => $search]))->assertOk()
                ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $pdf->id);
        }
        $this->get(route('library', ['q' => (string) $pdf->id]))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->contains('id', $pdf->id));
        $this->get(route('library', ['q' => $physical->tracking_number]))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $physical->id);
        $this->get(route('library', ['q' => $foreign->tracking_number]))->assertOk()
            ->assertSee('No matching books')->assertViewHas('purchases', fn ($rows) => $rows->total() === 0);
        $this->get(route('library', ['type' => 'pdf', 'q' => $physical->tracking_number]))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 0);
        $physical->update(['status' => 'refunded']);
        $this->get(route('library', ['type' => 'physical']))->assertOk()->assertSee('Refunded')->assertDontSee('aria-label="Delivery progress"', false);
    }

    public function test_storefront_shows_owned_pdf_actions_instead_of_payment(): void
    {
        $book = $this->book('pdf');
        $purchase = $this->purchase($book, 'prepaid');
        $purchase->update(['status' => 'paid']);
        $this->actingAs($purchase->user)->get(route('books.show', $book))->assertOk()
            ->assertSee('Already in your library')->assertSee('Open PDF')->assertSee('Download PDF')
            ->assertDontSee('data-demo-checkout', false)->assertDontSee('data-payment-dialog', false);
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->get(route('books.show', $book))->assertOk()
            ->assertSee('data-demo-checkout', false)->assertDontSee('Already in your library');
        $this->get(route('library', ['order' => $purchase->id]))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 0);
        $this->actingAs($purchase->user)->get(route('library', ['order' => $purchase->id]))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $purchase->id);
    }

    public function test_storefront_distinguishes_pending_and_refunded_pdfs(): void
    {
        $book = $this->book('pdf');
        $purchase = $this->purchase($book, 'prepaid');
        $this->actingAs($purchase->user)->get(route('books.show', $book))->assertOk()
            ->assertSee('Complete your existing order')->assertSee('Complete demo payment')
            ->assertSee('data-demo-checkout', false)->assertDontSee('Download PDF');
        $purchase->update(['status' => 'refunded']);
        $this->get(route('books.show', $book))->assertOk()->assertSee('Refunded')
            ->assertDontSee('data-demo-checkout', false)->assertDontSee('Open PDF');
    }

    public function test_storefront_physical_orders_offer_tracking_and_explicit_reorder(): void
    {
        $book = $this->book();
        $purchase = $this->purchase($book, 'cod');
        $this->actingAs($purchase->user)->get(route('books.show', $book))->assertOk()
            ->assertSee('Your latest order')->assertSee('Order placed')
            ->assertDontSee($purchase->tracking_number)->assertDontSee('Payment due on delivery')->assertSee('View order')->assertSee('Order another copy')
            ->assertSee('order='.$purchase->id, false);
        $purchase->update(['status' => 'paid', 'delivery_status' => 'delivered']);
        $this->get(route('books.show', $book))->assertOk()->assertSee('Delivered')->assertSee('View order')->assertDontSee('Payment received');
        $purchase->update(['delivery_status' => 'shipped']);
        $purchase->cancellation_status = 'pending';
        $purchase->cancellation_reason = 'A long cancellation reason that belongs in order details only.';
        $purchase->save();
        $this->get(route('books.show', $book))->assertOk()->assertSee('Cancellation requested')
            ->assertDontSee($purchase->cancellation_reason)->assertDontSee($purchase->tracking_number);
    }

    public function test_gst_is_calculated_on_the_server_and_saved_with_the_order(): void
    {
        $book = $this->book();
        $book->update(['gst_rate' => 18, 'gstin' => '15ABCDE1234F1Z5']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->get(route('books.show', $book))->assertOk()
            ->assertSee('GST (18.00%)')->assertSee('₹138.00')->assertSee('15ABCDE1234F1Z5')
            ->assertSee('Confirm your order')->assertSee('data-confirm-address', false);
        $this->postJson(route('purchases.store', $book), [
            ...$this->shipping('cod'), 'quoted_total' => '138.00', 'amount' => 1, 'gst_amount' => 0,
        ])->assertOk()->assertJsonPath('message', 'COD order confirmed! Order #1 has been placed.');
        $purchase = Purchase::sole();
        $this->assertSame('100.00', $purchase->subtotal);
        $this->assertSame('18.00', $purchase->gst_rate);
        $this->assertSame('18.00', $purchase->gst_amount);
        $this->assertSame('20.00', $purchase->shipping_fee);
        $this->assertSame('138.00', $purchase->amount);
        $this->assertSame('15ABCDE1234F1Z5', $purchase->seller_gstin);
        $this->assertSame('pending', $purchase->status);
        $book->update(['price' => 200, 'gst_rate' => 5, 'gstin' => null]);
        $this->get(route('library'))->assertOk()->assertSee('GST (18.00%)')->assertSee('₹138.00')->assertSee('15ABCDE1234F1Z5');
        $this->actingAs($book->seller)->get(route('seller.orders.show', $purchase))->assertOk()->assertSee('GST (18.00%)');
        $this->get(route('seller.payments'))->assertOk()->assertSee('GST (18.00%)');
    }

    public function test_pdf_gst_rounds_to_paise_and_has_no_shipping(): void
    {
        $book = $this->book('pdf');
        $book->update(['price' => '99.99', 'gst_rate' => 18, 'shipping_fee' => 50]);
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->postJson(route('purchases.store', $book), [
            'payment_method' => 'prepaid', 'demo_payment_confirmed' => '1', 'quoted_total' => '117.99',
        ])->assertOk();
        $purchase = Purchase::sole();
        $this->assertSame('18.00', $purchase->gst_amount);
        $this->assertSame('0.00', $purchase->shipping_fee);
        $this->assertSame('117.99', $purchase->amount);
        $this->assertSame('paid', $purchase->status);
        $book->update(['price' => '0.05', 'gst_rate' => 10]);
        $this->assertSame('0.01', $book->pricing()['gst_amount']);
    }

    public function test_prepaid_has_free_delivery_and_cod_keeps_the_charge_with_gst(): void
    {
        $book = $this->book();
        $book->update(['gst_rate' => 18]);
        $this->assertSame('118.00', $book->pricing('prepaid')['amount']);
        $this->assertSame('138.00', $book->pricing('cod')['amount']);
        $this->actingAs(User::factory()->create(['role' => 'buyer']));
        $this->postJson(route('purchases.store', $book), [
            ...$this->shipping('prepaid'), 'demo_payment_confirmed' => '1', 'quoted_total' => '138.00',
        ])->assertUnprocessable();
        $this->assertDatabaseCount('purchases', 0);
        $this->postJson(route('purchases.store', $book), [
            ...$this->shipping('prepaid'), 'demo_payment_confirmed' => '1', 'quoted_total' => '118.00', 'shipping_fee' => 99,
        ])->assertOk();
        $prepaid = Purchase::sole();
        $this->assertSame('0.00', $prepaid->shipping_fee);
        $this->assertSame('118.00', $prepaid->amount);
        $this->assertSame('18.00', $prepaid->gst_amount);
        $this->get(route('library'))->assertOk()->assertDontSee('<dt>Delivery charge</dt>', false);
        $this->postJson(route('purchases.store', $book), [
            ...$this->shipping('cod'), 'quoted_total' => '138.00', 'shipping_fee' => 0,
        ])->assertOk();
        $cod = Purchase::where('payment_method', 'cod')->sole();
        $this->assertSame('20.00', $cod->shipping_fee);
        $this->assertSame('138.00', $cod->amount);
        $this->get(route('library'))->assertOk()->assertSee('<dt>Delivery charge</dt>', false);
    }

    public function test_changed_checkout_total_is_rejected_before_reserving_stock(): void
    {
        $book = $this->book();
        $book->update(['gst_rate' => 18]);
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->postJson(route('purchases.store', $book), [
            ...$this->shipping('cod'), 'quoted_total' => '120.00',
        ])->assertUnprocessable()->assertJsonPath('message', 'The price has changed. Refresh the page to review the updated total.');
        $this->assertDatabaseCount('purchases', 0);
        $this->assertSame(2, $book->fresh()->stock);
    }

    public function test_sellers_can_save_gst_and_invalid_tax_fields_are_rejected(): void
    {
        $book = $this->book();
        $payload = ['title' => $book->title, 'price' => 100, 'format' => 'physical', 'stock' => 2, 'shipping_fee' => 20];
        $this->actingAs($book->seller)->get(route('seller.books.edit', $book))->assertOk()->assertSee('Seller GSTIN (optional)')->assertSee('GST rate (%)');
        $this->put(route('seller.books.update', $book), [...$payload, 'gst_rate' => 18, 'gstin' => '15abcde1234f1z5'])->assertRedirect();
        $this->assertSame('18.00', $book->fresh()->gst_rate);
        $this->assertSame('15ABCDE1234F1Z5', $book->fresh()->gstin);
        $this->put(route('seller.books.update', $book), [...$payload, 'gst_rate' => -1, 'gstin' => 'invalid'])->assertSessionHasErrors(['gst_rate', 'gstin']);
        $this->put(route('seller.books.update', $book), [...$payload, 'gst_rate' => 101])->assertSessionHasErrors('gst_rate');
    }

    public function test_seller_catalogue_and_book_details_show_sales_and_collections(): void
    {
        $book = $this->book();
        $paid = $this->purchase($book, 'prepaid');
        $paid->update(['amount' => 100, 'status' => 'paid']);
        $cod = $this->purchase($book, 'cod');
        $pending = $this->purchase($book, 'prepaid');
        $pending->update(['amount' => 50]);
        $refunded = $this->purchase($book, 'prepaid');
        $refunded->update(['amount' => 70, 'status' => 'refunded']);
        $other = $this->book();
        $other->update(['seller_id' => $book->seller_id, 'title' => 'Another title']);
        $unrelated = $this->purchase($other, 'prepaid');
        $unrelated->update(['amount' => 999, 'status' => 'paid']);
        $this->actingAs($book->seller)->get(route('seller.catalogue'))->assertOk()->assertSee('View details')
            ->assertViewHas('books', function ($books) use ($book) {
                $row = $books->firstWhere('id', $book->id);
                return $row->sold_count === 2 && $row->purchases_count === 4 && $row->paid_count === 1
                    && (float) $row->collected_amount === 100.0;
            });
        $url = route('seller.books.show', $book);
        $this->get($url)->assertOk()->assertSee($cod->tracking_number)->assertSee($paid->user->email)
            ->assertSee('₹100.00')->assertSee('₹170.00')->assertSee('₹70.00')
            ->assertDontSee($unrelated->user->email)->assertDontSee('₹999.00')
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 4)
            ->assertViewHas('book', fn ($row) => $row->sold_count === 2 && $row->pending_count === 2 && $row->refunded_count === 1);
        $cod->update(['delivery_status' => 'delivered']);
        $this->from($url)->patch(route('seller.payments.confirm', $cod))->assertRedirect($url);
        $this->get($url)->assertOk()->assertViewHas('book', fn ($row) => $row->sold_count === 2 && $row->paid_count === 2 && (float) $row->collected_amount === 220.0);
        $paid->update(['status' => 'refunded']);
        $this->get($url)->assertOk()->assertViewHas('book', fn ($row) => $row->sold_count === 1 && (float) $row->collected_amount === 120.0);
    }

    public function test_seller_book_details_are_private_and_empty_books_render(): void
    {
        $book = $this->book('pdf');
        $url = route('seller.books.show', $book);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'seller']))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->get($url)->assertForbidden();
        $this->actingAs($book->seller)->get($url)->assertOk()->assertSee('No orders for this book yet')
            ->assertSee('₹0.00')->assertDontSee('Update delivery')
            ->assertViewHas('book', fn ($row) => $row->sold_count === 0 && $row->purchases_count === 0);
        $purchase = $this->purchase($book, 'prepaid');
        $purchase->update(['status' => 'paid']);
        $this->get($url)->assertOk()->assertSee($purchase->user->email)->assertDontSee('Delivery address')->assertDontSee('Update delivery');
    }

    public function test_seller_details_dialog_loads_fragments_and_updates_without_redirecting(): void
    {
        $book = $this->book();
        $purchase = $this->purchase($book, 'cod');
        $url = route('seller.books.show', $book);
        $this->actingAs($book->seller)->get(route('seller.catalogue'))->assertOk()
            ->assertSee('data-seller-book-dialog', false)->assertSee('data-seller-book-url', false);
        $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertViewIs('seller.books.details')->assertSee($purchase->user->email)
            ->assertSee('data-seller-book-summary', false)->assertDontSee('<!doctype html>', false);
        $this->patchJson(route('seller.orders.delivery', $purchase), ['delivery_status' => 'delivered'])->assertOk()
            ->assertJsonPath('message', 'Delivery status update fel a ni.');
        $this->patchJson(route('seller.payments.confirm', $purchase))->assertOk()
            ->assertJsonPath('message', 'Payment received tih confirm fel a ni.');
        $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('data-collected="₹120.00"', false)->assertSee('data-paid="1 paid"', false);
        $this->patchJson(route('seller.payments.confirm', $purchase))->assertUnprocessable();
        $this->actingAs(User::factory()->create(['role' => 'seller']))
            ->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
    }

    public function test_catalogue_search_and_filters_combine_without_exposing_other_sellers(): void
    {
        $book = $this->book();
        $book->update(['title' => 'Mountain stories', 'author' => 'Local Author']);
        $out = $book->replicate();
        $out->fill(['title' => 'Valley stories', 'stock' => 0, 'status' => 'pending'])->save();
        $pdf = $book->replicate();
        $pdf->fill(['title' => 'Digital stories', 'format' => 'pdf', 'stock' => null, 'pdf_path' => 'ebooks/test.pdf'])->save();
        $missing = $book->replicate();
        $missing->fill(['title' => 'Unavailable book', 'author' => 'Another Author', 'stock' => null, 'status' => 'rejected'])->save();
        $foreign = $this->book();
        $foreign->update(['title' => 'Mountain stories', 'author' => 'Local Author']);
        $this->actingAs($book->seller);
        $cases = [
            [['q' => 'Mountain'], [$book->id]],
            [['q' => 'Local Author'], [$book->id, $out->id, $pdf->id]],
            [['status' => 'pending'], [$out->id]],
            [['format' => 'pdf'], [$pdf->id]],
            [['stock' => 'in_stock'], [$book->id]],
            [['stock' => 'out_of_stock'], [$out->id, $missing->id]],
            [['q' => 'stories', 'status' => 'approved', 'format' => 'physical', 'stock' => 'in_stock'], [$book->id]],
            [['format' => 'pdf', 'stock' => 'out_of_stock'], []],
        ];
        foreach ($cases as [$filters, $expected]) {
            $response = $this->get(route('seller.catalogue', $filters))->assertOk();
            $response->assertViewHas('books', function ($rows) use ($expected) {
                $actual = $rows->pluck('id')->sort()->values()->all();
                sort($expected);
                return $actual === $expected;
            });
        }
        $this->get(route('seller.catalogue', ['q' => 'nonexistent']))->assertOk()->assertSee('No matching books')->assertSee('Clear filters');
        $this->get(route('seller.catalogue', ['status' => 'unknown', 'stock' => 'unknown']))->assertOk()
            ->assertViewHas('hasFilters', false)->assertViewHas('books', fn ($rows) => $rows->total() === 4);
    }

    public function test_catalogue_pagination_preserves_search_and_filters(): void
    {
        $book = $this->book();
        $book->update(['title' => 'Stories volume 0']);
        for ($number = 1; $number <= 12; $number++) {
            $copy = $book->replicate();
            $copy->fill(['title' => 'Stories volume '.$number])->save();
        }
        $this->actingAs($book->seller)->get(route('seller.catalogue', [
            'q' => 'Stories', 'status' => 'approved', 'format' => 'physical', 'stock' => 'in_stock', 'page' => 2,
        ]))->assertOk()->assertViewHas('books', fn ($rows) => $rows->total() === 13 && $rows->count() === 1
            && str_contains($rows->url(1), 'q=Stories') && str_contains($rows->url(1), 'stock=in_stock')
            && str_contains($rows->url(1), 'status=approved') && str_contains($rows->url(1), 'format=physical'));
    }

    public function test_add_book_is_a_catalogue_dialog_and_new_books_return_to_catalogue(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $this->actingAs($seller)->get(route('seller.catalogue'))->assertOk()
            ->assertSee('data-add-book-dialog', false)->assertSee('data-add-book-open', false)
            ->assertDontSee('href="'.route('seller.books.create').'"', false);
        $this->get(route('seller.books.index'))->assertOk()
            ->assertDontSee('href="'.route('seller.books.create').'"', false);
        $this->get(route('seller.books.create'))->assertRedirect(route('seller.catalogue', ['add' => 1]));
        $this->get(route('seller.catalogue', ['add' => 1]))->assertOk()->assertSee('data-auto-open', false);
        $this->from(route('seller.catalogue'))->post(route('seller.books.store'), [
            'title' => 'New physical book', 'price' => 100, 'format' => 'physical', 'stock' => 5, 'shipping_fee' => 20,
        ])->assertRedirect(route('seller.catalogue'));
        $this->assertDatabaseHas('books', ['title' => 'New physical book', 'seller_id' => $seller->id, 'status' => 'pending', 'stock' => 5]);
        $this->get(route('seller.catalogue'))->assertOk()->assertSee('New physical book')->assertDontSee('data-auto-open', false);
    }

    public function test_add_book_validation_reopens_dialog_and_pdf_upload_still_works(): void
    {
        Storage::fake('local');
        $seller = User::factory()->create(['role' => 'seller']);
        $payload = ['title' => 'New PDF title', 'price' => 100, 'format' => 'pdf'];
        $this->actingAs($seller)->from(route('seller.catalogue'))->post(route('seller.books.store'), $payload)
            ->assertRedirect(route('seller.catalogue'))->assertSessionHasErrors('pdf');
        $this->get(route('seller.catalogue'))->assertOk()->assertSee('data-auto-open', false)
            ->assertSee('value="New PDF title"', false)->assertSee('Please check your book details.');
        $this->post(route('seller.books.store'), [
            ...$payload, 'pdf' => \Illuminate\Http\UploadedFile::fake()->create('book.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('seller.catalogue'));
        $book = Book::sole();
        $this->assertSame('pending', $book->status);
        $this->assertSame($seller->id, $book->seller_id);
        Storage::disk('local')->assertExists($book->pdf_path);
    }

    public function test_order_status_counts_cover_all_orders_and_remain_visible_when_filtered(): void
    {
        $book = $this->book();
        $pending = $this->purchase($book, 'cod');
        foreach (['processing', 'packed', 'shipped', 'delivered'] as $status) {
            $order = $this->purchase($book, 'cod');
            $order->update(['delivery_status' => $status]);
        }
        $another = $this->purchase($book, 'prepaid');
        $another->update(['status' => 'refunded']);
        $pdf = $this->book('pdf');
        $pdf->update(['seller_id' => $book->seller_id]);
        $this->purchase($pdf, 'prepaid');
        $this->purchase($this->book(), 'cod');
        $counts = ['all' => 6, 'pending' => 2, 'processing' => 1, 'packed' => 1, 'shipped' => 1, 'delivered' => 1, 'cancelled' => 0];
        $this->actingAs($book->seller)->get(route('seller.orders.index'))->assertOk()
            ->assertViewHas('counts', $counts)->assertViewHas('purchases', fn ($rows) => $rows->total() === 6)
            ->assertSee('Filter orders by delivery status');
        $this->get(route('seller.orders.index', ['delivery' => 'shipped']))->assertOk()
            ->assertViewHas('counts', $counts)->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->delivery_status === 'shipped');
        $this->get(route('seller.orders.index', ['delivery' => 'invalid']))->assertOk()
            ->assertViewHas('delivery', '')->assertViewHas('counts', $counts);
        $this->actingAs(User::factory()->create(['role' => 'seller']))->get(route('seller.orders.index'))->assertOk()
            ->assertViewHas('counts', ['all' => 0, 'pending' => 0, 'processing' => 0, 'packed' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0]);
    }

    public function test_seller_dashboard_highlights_real_work_and_collections(): void
    {
        $book = $this->book();
        $book->update(['stock' => 0]);
        $paid = $this->purchase($book, 'prepaid');
        $paid->update(['status' => 'paid', 'amount' => 100, 'delivery_status' => 'processing']);
        $cod = $this->purchase($book, 'cod');
        $cod->update(['delivery_status' => 'delivered']);
        $refunded = $this->purchase($book, 'prepaid');
        $refunded->update(['status' => 'refunded', 'amount' => 70]);
        $pending = $this->purchase($book, 'prepaid');
        $pending->update(['amount' => 50]);
        $foreign = $this->purchase($this->book(), 'prepaid');
        $foreign->update(['status' => 'paid', 'amount' => 999]);
        $this->actingAs($book->seller)->get(route('seller.books.index'))->assertOk()
            ->assertSee('Needs your attention')->assertSee('data-seller-book-dialog', false)
            ->assertDontSee($foreign->user->name)
            ->assertViewHas('stats', fn ($stats) => (float) $stats['earnings'] === 100.0 && (float) $stats['awaiting'] === 170.0
                && $stats['orders'] === 4 && $stats['prepare'] === 2 && $stats['collect'] === 1 && $stats['out_of_stock'] === 1);
        $book->update(['stock' => 5]);
        $this->get(route('seller.books.index'))->assertOk()->assertSee('Orders to prepare')->assertSee('COD ready to collect')->assertDontSee('Books out of stock');
        $this->actingAs(User::factory()->create(['role' => 'seller']))->get(route('seller.books.index'))->assertOk()
            ->assertSee('You’re all caught up')->assertDontSee('Orders to prepare')->assertDontSee('COD ready to collect')->assertDontSee('Books out of stock')
            ->assertViewHas('stats', fn ($stats) => $stats['orders'] === 0 && $stats['collect'] === 0);
    }

    public function test_seller_order_search_and_ready_collections_remain_private(): void
    {
        $book = $this->book();
        $ready = $this->purchase($book, 'cod');
        $ready->update(['delivery_status' => 'delivered']);
        $unshipped = $this->purchase($book, 'cod');
        $paid = $this->purchase($book, 'cod');
        $paid->update(['delivery_status' => 'delivered', 'status' => 'paid']);
        $foreign = $this->purchase($this->book(), 'cod');
        $foreign->update(['delivery_status' => 'delivered']);
        $this->actingAs($book->seller)->get(route('seller.payments', ['collection' => 'ready']))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $ready->id)
            ->assertViewHas('stats', fn ($stats) => (float) $stats['pending'] === 120.0 && (float) $stats['paid'] === 0.0);
        foreach ([$ready->user->email, $ready->tracking_number] as $search) {
            $this->get(route('seller.orders.index', ['q' => $search]))->assertOk()
                ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $ready->id)
                ->assertViewHas('counts', fn ($counts) => $counts['all'] === 1 && $counts['delivered'] === 1);
            $this->get(route('seller.payments', ['q' => $search]))->assertOk()
                ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $ready->id);
        }
        foreach (['seller.orders.index', 'seller.payments'] as $route) {
            $this->get(route($route, ['q' => $foreign->user->email]))->assertOk()
                ->assertViewHas('purchases', fn ($rows) => $rows->total() === 0);
        }
    }

    public function test_storefront_keeps_public_layout_with_profile_menu_and_format_filters(): void
    {
        $physical = $this->book();
        $physical->update(['title' => 'Mountain stories']);
        $pdf = $this->book('pdf');
        $pdf->update(['title' => 'Digital stories']);
        $unpublished = $this->book();
        $unpublished->update(['status' => 'pending']);
        $this->get(route('books.index'))->assertOk()->assertDontSee('data-sidebar-panel', false)
            ->assertViewHas('books', fn ($rows) => $rows->total() === 2);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($buyer)->get(route('books.index', ['format' => 'physical', 'search' => 'Mountain']))->assertOk()
            ->assertDontSee('data-sidebar-panel', false)->assertSee('data-profile-menu', false)->assertSee('My Library')->assertDontSee('Seller Studio')
            ->assertViewHas('books', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $physical->id);
        $this->get(route('books.index', ['format' => 'pdf']))->assertOk()
            ->assertViewHas('books', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $pdf->id);
        $this->get(route('books.show', $physical))->assertOk()->assertDontSee('data-sidebar-panel', false)->assertSee('data-profile-menu', false);
        $this->get(route('library'))->assertOk()->assertSee('data-sidebar-panel', false)->assertDontSee('data-profile-menu', false);
        foreach (['seller' => 'seller.books.index', 'admin' => 'admin.dashboard'] as $role => $portal) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('books.index'))->assertOk()
                ->assertDontSee('data-sidebar-panel', false)->assertSee('data-profile-menu', false)->assertSee('href="'.route($portal).'"', false);
            $this->get(route($portal))->assertOk()->assertSee('data-sidebar-panel', false)->assertDontSee('data-profile-menu', false);
        }
    }

    public function test_payment_queues_keep_requests_separate_from_collectable_cod(): void
    {
        $book = $this->book();
        $ready = $this->purchase($book, 'cod');
        $ready->update(['delivery_status' => 'delivered']);
        $request = $this->purchase($book, 'prepaid');
        $request->forceFill(['status' => 'paid', 'cancellation_status' => 'pending', 'cancellation_reason' => 'Please cancel this order.'])->save();
        $this->purchase($book, 'cod');
        $foreign = $this->purchase($this->book(), 'prepaid');
        $foreign->forceFill(['cancellation_status' => 'pending'])->save();

        $this->actingAs($book->seller)->get(route('seller.payments', ['request' => 'pending', 'status' => 'refunded', 'collection' => 'ready']))
            ->assertOk()->assertSee('Requests awaiting review')
            ->assertViewHas('collection', '')->assertViewHas('status', '')
            ->assertViewHas('queues', ['all' => 3, 'ready' => 1, 'requests' => 1])
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $request->id);
        $this->patchJson(route('seller.orders.cancellation', $request), ['decision' => 'approved'])->assertOk();
        $this->get(route('seller.payments', ['request' => 'pending', 'page' => 9]))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->currentPage() === 1)
            ->assertViewHas('queues', ['all' => 3, 'ready' => 1, 'requests' => 0])
            ->assertViewHas('purchases', fn ($rows) => $rows->isEmpty());
        $this->get(route('seller.payments', ['collection' => 'ready', 'status' => 'paid']))->assertOk()
            ->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $ready->id);
    }

    public function test_cancelled_delivery_cannot_be_marked_paid(): void
    {
        $book = $this->book();
        $purchase = $this->purchase($book, 'prepaid');
        $purchase->update(['delivery_status' => 'cancelled']);
        $this->actingAs($book->seller)->patchJson(route('seller.payments.confirm', $purchase))->assertUnprocessable();
        $this->assertSame('pending', $purchase->fresh()->status);
        $this->get(route('seller.payments'))->assertOk()->assertDontSee('Confirm payment received');
    }

    public function test_payment_filters_and_checkout_views(): void
    {
        $book = $this->book();
        $cod = $this->purchase($book, 'cod');
        $paid = $this->purchase($book, 'prepaid');
        $paid->update(['status' => 'paid']);
        $this->actingAs($book->seller)->get(route('seller.payments', ['method' => 'cod', 'status' => 'pending']))
            ->assertOk()->assertViewHas('purchases', fn ($rows) => $rows->total() === 1 && $rows->first()->id === $cod->id)
            ->assertViewHas('stats', fn ($stats) => (float) $stats['paid'] === 0.0 && (float) $stats['pending'] === 120.0);
        $this->actingAs($cod->user)->get(route('books.show', $book))->assertOk()->assertSee('Cash on delivery (COD)')->assertSee('Order total');
        $pdf = $this->book('pdf');
        $this->get(route('books.show', $pdf))->assertOk()->assertDontSee('Cash on delivery (COD)');
    }
}
