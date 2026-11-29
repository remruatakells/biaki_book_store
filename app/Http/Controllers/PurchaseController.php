<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index()
    {
        $purchases = auth()->user()->purchases()->with('book')->latest()->paginate(12);
        return view('books.library', compact('purchases'));
    }

    public function store(Request $request, Book $book)
    {
        abort_unless($book->status === 'approved', 404);

        if (! $book->isPhysical()) {
            $purchase = Purchase::firstOrCreate(
                ['user_id' => auth()->id(), 'book_id' => $book->id],
                ['amount' => $book->price, 'status' => 'paid', 'delivery_status' => 'not_applicable']
            );

            return redirect()->route('library')->with('success', $purchase->wasRecentlyCreated
                ? 'Demo purchase fel a ni. PDF download theih tawh.'
                : 'He book hi i Library-ah a awm tawh.');
        }

        $data = $request->validate([
            'shipping_name' => ['required', 'string', 'max:255'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:2000'],
        ]);

        $purchase = DB::transaction(function () use ($book, $data) {
            $lockedBook = Book::lockForUpdate()->findOrFail($book->id);
            abort_if($lockedBook->stock === null || $lockedBook->stock < 1, 422, 'He book stock a tawp tawh.');
            $lockedBook->decrement('stock');

            return Purchase::create([
                'user_id' => auth()->id(), 'book_id' => $lockedBook->id,
                'amount' => $lockedBook->price + $lockedBook->shipping_fee,
                'status' => 'paid', 'delivery_status' => 'pending', ...$data,
            ]);
        });

        return redirect()->route('library')->with('success', 'Physical book order fel a ni. Order #'.$purchase->id.' chu shipping status update i Library-ah i en thei ang.');
    }

    public function download(Purchase $purchase)
    {
        abort_unless($purchase->user_id === auth()->id() && $purchase->status === 'paid' && ! $purchase->book->isPhysical(), 403);
        abort_unless(\Storage::disk('local')->exists($purchase->book->pdf_path), 404);
        return \Storage::disk('local')->download($purchase->book->pdf_path, str($purchase->book->title).'.pdf');
    }
}
