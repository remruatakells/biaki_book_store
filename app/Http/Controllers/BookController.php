<?php
namespace App\Http\Controllers;
use App\Models\Book; use Illuminate\Http\Request;
class BookController extends Controller {
 public function index(Request $request)
 {
  $search = mb_substr(trim($request->string('search')->value()), 0, 100);
  $formatFilter = $request->string('format')->value();
  $formatFilter = in_array($formatFilter, ['pdf', 'physical'], true) ? $formatFilter : '';
  $books = Book::with(['seller', 'category'])->where('status', 'approved')
   ->when($search !== '', fn ($q) => $q->where(fn ($match) => $match->where('title', 'like', '%'.$search.'%')->orWhere('author', 'like', '%'.$search.'%')))
   ->when($formatFilter !== '', fn ($q) => $q->where('format', $formatFilter))
   ->latest()->orderByDesc('id')->paginate(12)->withQueryString();
  return view('books.index', compact('books', 'search', 'formatFilter'));
 }
 public function show(Book $book)
 {
  abort_unless($book->status === 'approved' || auth()->id() === $book->seller_id || auth()->user()?->isAdmin(), 404);
  $existingPurchase = null;
  if (auth()->user()?->role === 'buyer') {
   $query = auth()->user()->purchases()->where('book_id', $book->id);
   if (! $book->isPhysical()) {
    $query->orderByRaw("CASE status WHEN 'paid' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END");
   }
   $existingPurchase = $query->latest()->orderByDesc('id')->first();
  }
  $showCheckout = ! $existingPurchase || $book->isPhysical() || $existingPurchase->status === 'pending';
  return view('books.show', compact('book', 'existingPurchase', 'showCheckout'));
 }
}
