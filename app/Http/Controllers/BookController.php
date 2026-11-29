<?php
namespace App\Http\Controllers;
use App\Models\Book; use Illuminate\Http\Request;
class BookController extends Controller {
 public function index(Request $request) { $books=Book::with(['seller','category'])->where('status','approved')->when($request->search, fn($q,$s)=>$q->where(fn($b)=>$b->where('title','like',"%$s%")->orWhere('author','like',"%$s%")))->latest()->paginate(12); return view('books.index', compact('books')); }
 public function show(Book $book) { abort_unless($book->status==='approved' || auth()->id()===$book->seller_id || auth()->user()?->isAdmin(),404); return view('books.show', compact('book')); }
}
