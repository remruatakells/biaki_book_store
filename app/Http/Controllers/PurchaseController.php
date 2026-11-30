<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->string('type')->value();
        $filter = in_array($filter, ['pdf', 'physical'], true) ? $filter : 'all';
        $search = mb_substr(trim($request->string('q')->value()), 0, 100);
        $base = auth()->user()->purchases();
        $counts = [
            'all' => (clone $base)->count(),
            'pdf' => (clone $base)->whereHas('book', fn ($q) => $q->where('format', 'pdf'))->count(),
            'physical' => (clone $base)->whereHas('book', fn ($q) => $q->where('format', 'physical'))->count(),
        ];
        $purchases = $base->with('book')
            ->when($request->integer('order') > 0, fn ($q) => $q->whereKey($request->integer('order')))
            ->when($filter !== 'all', fn ($q) => $q->whereHas('book', fn ($books) => $books->where('format', $filter)))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($matches) use ($search) {
                    $matches->whereHas('book', fn ($books) => $books->where('title', 'like', '%'.$search.'%')->orWhere('author', 'like', '%'.$search.'%'))
                        ->orWhere('tracking_number', 'like', '%'.$search.'%');
                    if (ctype_digit($search)) {
                        $matches->orWhere('id', $search);
                    }
                });
            })
            ->latest()->orderByDesc('id')->paginate(12)->withQueryString();
        return response()->view('books.library', compact('purchases', 'filter', 'search', 'counts'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, Book $book)
    {
        abort_unless($book->status === 'approved', 404);

        $payment = $request->validate([
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', $book->isPhysical() ? 'max:999' : 'max:1'],
            'payment_method' => ['required', \Illuminate\Validation\Rule::in($book->isPhysical() ? ['prepaid', 'cod'] : ['prepaid'])],
            'quoted_total' => ['nullable', 'numeric', 'min:0'],
            'demo_payment_confirmed' => ['exclude_unless:payment_method,prepaid', 'required', 'accepted'],
        ]);

        if (! $book->isPhysical()) {
            $purchase = DB::transaction(function () use ($book, $payment, $request) {
                $lockedBook = Book::lockForUpdate()->findOrFail($book->id);
                $pricing = $this->confirmedPricing($request, $lockedBook);
                $purchase = Purchase::firstOrCreate(
                ['user_id' => auth()->id(), 'book_id' => $book->id],
                [...$pricing, 'payment_method' => $payment['payment_method'], 'status' => 'paid', 'delivery_status' => 'not_applicable']
                );
                abort_if($purchase->status === 'refunded', 422, 'This purchase was refunded. Please contact the seller.');
                if ($purchase->status === 'pending') {
                    $purchase->update([...$pricing, 'status' => 'paid']);
                }
                return $purchase;
            });

            if ($request->expectsJson()) {
                return $this->prepaidSuccess($purchase, 'Payment successful! Your PDF is ready in My Library.');
            }

            return redirect()->route('purchases.success', $purchase);
        }

        $data = $request->validate([
            'shipping_name' => ['required', 'string', 'max:255'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:2000'],
        ]);

        $purchase = DB::transaction(function () use ($book, $data, $payment, $request) {
            $lockedBook = Book::lockForUpdate()->findOrFail($book->id);
            $pricing = $this->confirmedPricing($request, $lockedBook);
            abort_if($lockedBook->stock === null || $lockedBook->stock < $pricing['quantity'], 422, 'Not enough stock for the selected quantity. Please choose fewer copies.');
            $lockedBook->decrement('stock', $pricing['quantity']);

            return Purchase::create([
                'user_id' => auth()->id(), 'book_id' => $lockedBook->id,
                ...$pricing,
                'status' => $payment['payment_method'] === 'prepaid' ? 'paid' : 'pending',
                'payment_method' => $payment['payment_method'], 'delivery_status' => 'pending', ...$data,
            ]);
        });

        if ($request->expectsJson()) {
            if ($purchase->payment_method === 'prepaid') return $this->prepaidSuccess($purchase, 'Payment successful! Order #'.$purchase->id.' has been placed.');
            return response()->json(['redirect' => $purchase->payment_method === 'prepaid' ? route('purchases.success', $purchase) : route('library'), 'message' => ($purchase->payment_method === 'cod' ? 'COD order confirmed! Order #' : 'Payment successful! Order #').$purchase->id.' has been placed.']);
        }

        if ($purchase->payment_method === 'prepaid') return redirect()->route('purchases.success', $purchase);

        return redirect()->route('library')->with('success', 'Physical book order fel a ni. Order #'.$purchase->id.' chu delivery status update i Library-ah i en thei ang.');
    }

    private function prepaidSuccess(Purchase $purchase, string $message)
    {
        $purchase->loadMissing('book');
        return response()->json([
            'redirect' => route('purchases.success', $purchase),
            'message' => $message,
            'success_html' => view('books.payment-success-content', compact('purchase'))->render(),
        ]);
    }

    public function success(Purchase $purchase)
    {
        abort_unless($purchase->user_id === auth()->id(), 404);
        abort_unless($purchase->payment_method === 'prepaid' && $purchase->status === 'paid', 404);
        $purchase->load('book');
        return response()->view('books.payment-success', compact('purchase'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function confirmedPricing(Request $request, Book $book): array
    {
        abort_unless($book->status === 'approved', 422, 'This book is no longer available.');
        $pricing = $book->pricing($request->input('payment_method', 'prepaid'), $request->integer('quantity', 1));
        abort_if((float) $pricing['amount'] > 99999999.99, 422, 'This order total is too large. Please choose fewer copies.');
        abort_if($request->filled('quoted_total') && (int) round((float) $request->input('quoted_total') * 100) !== (int) round((float) $pricing['amount'] * 100), 422, 'The price has changed. Refresh the page to review the updated total.');
        return $pricing;
    }

    public function open(Purchase $purchase)
    {
        $this->authorizePdf($purchase);

        return \Storage::disk('local')->response($purchase->book->pdf_path, str($purchase->book->title).'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function download(Purchase $purchase)
    {
        $this->authorizePdf($purchase);
        return \Storage::disk('local')->download($purchase->book->pdf_path, str($purchase->book->title).'.pdf');
    }

    private function authorizePdf(Purchase $purchase): void
    {
        abort_unless($purchase->user_id === auth()->id() && $purchase->status === 'paid' && ! $purchase->book->isPhysical(), 403);
        abort_unless($purchase->book->pdf_path && \Storage::disk('local')->exists($purchase->book->pdf_path), 404);
    }
}
