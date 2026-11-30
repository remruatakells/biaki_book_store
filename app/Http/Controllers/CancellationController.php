<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CancellationController extends Controller
{
    public function store(Request $request, Purchase $purchase)
    {
        abort_unless($purchase->user_id === auth()->id(), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $created = DB::transaction(function () use ($purchase, $data, $request) {
            $order = Purchase::lockForUpdate()->findOrFail($purchase->id);
            abort_unless($order->user_id === auth()->id(), 404);
            if (! $order->canRequestCancellation()) {
                if ($request->expectsJson()) return false;
                abort(422, 'Only physical orders before delivery can request cancellation. A request can be submitted once per order.');
            }
            $order->cancellation_status = 'pending';
            $order->cancellation_reason = $data['reason'];
            $order->cancellation_requested_at = now();
            $order->save();
            return true;
        });
        if ($request->expectsJson()) {
            $purchase->refresh()->load('book');
            return response()->json([
                'message' => $created ? 'Your request has been sent to the seller. Delivery is paused while it is reviewed.' : 'This order can no longer accept a new request. Its latest status is shown below.',
                'item_html' => view('books.library-item', compact('purchase'))->render(),
            ], $created ? 200 : 422)->header('Cache-Control', 'private, no-store');
        }
        return redirect(route('library', ['type' => 'physical', 'order' => $purchase->id]).'#library-order-'.$purchase->id)
            ->with('success', 'Your request has been sent to the seller. Delivery is paused while it is reviewed.');
    }

    public function update(Request $request, Purchase $purchase)
    {
        abort_unless($purchase->book()->where('seller_id', auth()->id())->exists(), 404);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'response' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
            'shipment_resolved' => ['nullable', 'boolean'],
        ]);
        DB::transaction(function () use ($purchase, $data, $request) {
            $order = Purchase::lockForUpdate()->findOrFail($purchase->id);
            $book = Book::lockForUpdate()->findOrFail($order->book_id);
            abort_unless($book->seller_id === auth()->id(), 404);
            abort_unless($book->isPhysical() && $order->hasPendingCancellation()
                && in_array($order->status, ['paid', 'pending'], true)
                && in_array($order->delivery_status, ['pending', 'processing', 'packed', 'shipped'], true),
                422, 'This cancellation request can no longer be reviewed.');

            if ($data['decision'] === 'approved') {
                $shipped = $order->delivery_status === 'shipped';
                abort_if($shipped && ! $request->boolean('shipment_resolved'), 422, 'Arrange shipment interception or return before approving a shipped order.');
                // Unshipped reservations return to stock once. Shipped copies require physical return first.
                if (! $shipped && $book->stock !== null) $book->increment('stock', $order->quantity);
                $order->status = $order->status === 'paid' ? 'refunded' : 'cancelled';
                $order->delivery_status = 'cancelled';
            }
            $order->cancellation_status = $data['decision'];
            $order->cancellation_response = $data['response'] ?? null;
            $order->cancellation_reviewed_at = now();
            $order->cancellation_reviewed_by = auth()->id();
            $order->save();
        });
        $message = $data['decision'] === 'approved' ? 'Cancellation approved. Paid orders are marked refunded; unpaid orders are cancelled.' : 'Request rejected. Delivery can resume.';
        if ($request->expectsJson()) return app(SellerOrderView::class)->updated($request, $purchase, $message);
        return back()->with('success', $message);
    }
}
