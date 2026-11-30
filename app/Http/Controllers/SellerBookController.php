<?php
namespace App\Http\Controllers;
use App\Models\Book; use App\Models\Category; use Illuminate\Http\Request;
class SellerBookController extends Controller {
 private function seller() { abort_unless(auth()->user()->isSeller(), 403); }
 public function index()
 {
  $this->seller();
  $base = auth()->user()->books();
  $sales = $this->purchases();
  $stats = [
   'total' => (clone $base)->count(), 'live' => (clone $base)->where('status', 'approved')->count(),
   'pending' => (clone $base)->where('status', 'pending')->count(),
   'earnings' => (clone $sales)->where('status', 'paid')->sum('amount'),
   'sales' => (clone $sales)->where('status', 'paid')->count(),
   'orders' => (clone $sales)->count(),
   'awaiting' => (clone $sales)->where('status', 'pending')->sum('amount'),
   'awaiting_count' => (clone $sales)->where('status', 'pending')->count(),
   'requests' => (clone $sales)->where('cancellation_status', 'pending')->count(),
   'prepare' => (clone $sales)->whereIn('status', ['paid', 'pending'])->where(fn ($q) => $q->whereNull('cancellation_status')->orWhere('cancellation_status', '!=', 'pending'))->whereIn('delivery_status', ['pending', 'processing', 'packed'])->whereHas('book', fn ($q) => $q->where('format', 'physical'))->count(),
   'collect' => (clone $sales)->where('status', 'pending')->where('payment_method', 'cod')->where('delivery_status', 'delivered')->count(),
   'out_of_stock' => (clone $base)->where('format', 'physical')->where(fn ($q) => $q->where('stock', '<=', 0)->orWhereNull('stock'))->count(),
  ];
  $books = $base->with('category')->withSalesSummary()->latest('updated_at')->orderByDesc('id')->take(5)->get();
  $recentSales = $sales->latest()->orderByDesc('id')->take(6)->get();
  return view('seller.books.index', compact('books', 'stats', 'recentSales'));
 }
 public function catalogue(Request $request)
 {
  $this->seller();
  $filters = ['q' => mb_substr(trim($request->string('q')->value()), 0, 100)];
  foreach (['status' => ['approved', 'pending', 'rejected'], 'format' => ['pdf', 'physical'], 'stock' => ['in_stock', 'out_of_stock']] as $name => $allowed) {
   $value = $request->string($name)->value();
   $filters[$name] = in_array($value, $allowed, true) ? $value : '';
  }
  $books = auth()->user()->books()->with('category')->withSalesSummary()
   ->when($filters['q'] !== '', fn ($q) => $q->where(fn ($match) => $match->where('title', 'like', '%'.$filters['q'].'%')->orWhere('author', 'like', '%'.$filters['q'].'%')))
   ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
   ->when($filters['format'] !== '', fn ($q) => $q->where('format', $filters['format']))
   ->when($filters['stock'] !== '', function ($q) use ($filters) {
    $q->where('format', 'physical');
    if ($filters['stock'] === 'in_stock') $q->where('stock', '>', 0);
    else $q->where(fn ($stock) => $stock->where('stock', '<=', 0)->orWhereNull('stock'));
   })
   ->latest()->orderByDesc('id')->paginate(12)->withQueryString();
  $hasFilters = count(array_filter($filters, fn ($value) => $value !== '')) > 0;
  $categories = Category::orderBy('name')->get();
  return view('seller.books.catalogue', compact('books', 'filters', 'hasFilters', 'categories'));
 }
 public function show(Request $request, Book $book)
 {
  $this->owned($book);
  $book = auth()->user()->books()->with('category')->withSalesSummary()->findOrFail($book->id);
  $purchases = $book->purchases()->with('user')->latest()->orderByDesc('id')->paginate(15);
  return response()->view($request->ajax() ? 'seller.books.details' : 'seller.books.show', compact('book', 'purchases'))->header('Cache-Control', 'private, no-store');
 }
 public function orders(Request $request)
 {
  $this->seller();
  return response()->view('seller.orders', app(SellerOrderView::class)->data(auth()->user(), $request->query()))
   ->header('Cache-Control', 'private, no-store');
 }
 public function orderDetails(\App\Models\Purchase $purchase)
 {
  $this->seller();
  $purchase->load(['book', 'user']);
  abort_unless($purchase->book->seller_id === auth()->id(), 404);
  abort_unless($purchase->book->isPhysical(), 404);
  return response()->view('seller.orders.details', compact('purchase'))->header('Cache-Control', 'private, no-store');
 }
 private function searchOrders($query, string $search): void
 {
  if ($search === '') return;
  $query->where(function ($match) use ($search) {
   $match->whereHas('book', fn ($q) => $q->where('title', 'like', '%'.$search.'%'))
    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
    ->orWhere('tracking_number', 'like', '%'.$search.'%');
   if (ctype_digit($search)) $match->orWhere('id', $search);
  });
 }
 private function purchases()
 {
  return \App\Models\Purchase::with(['book', 'user'])->whereHas('book', fn ($q) => $q->where('seller_id', auth()->id()));
 }
 public function payments(Request $request)
 {
  $this->seller();
  $period = $request->string('period')->value() ?: 'all';
  $status = $request->string('status')->value();
  $method = $request->string('method')->value();
  $base = $this->purchases();
  $search = mb_substr(trim($request->string('q')->value()), 0, 100);
  $collection = $request->input('collection') === 'ready' ? 'ready' : '';
  $this->searchOrders($base, $search);
  if ($period === 'today') $base->whereDate('created_at', today());
  elseif ($period === 'week') $base->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
  elseif ($period === 'month') $base->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
  else $period = 'all';
  if (in_array($method, ['prepaid', 'cod'], true)) $base->where('payment_method', $method);
  else $method = '';
  $requestFilter = $request->input('request') === 'pending' ? 'pending' : '';
  $queues = [
   'all' => (clone $base)->count(),
   'ready' => (clone $base)->where('status', 'pending')->where('payment_method', 'cod')->where('delivery_status', 'delivered')->where(fn ($q) => $q->whereNull('cancellation_status')->orWhere('cancellation_status', '!=', 'pending'))->count(),
   'requests' => (clone $base)->where('cancellation_status', 'pending')->count(),
  ];
  if ($requestFilter !== '') {
   $collection = '';
   $status = '';
   $base->where('cancellation_status', 'pending');
  } elseif ($collection === 'ready') {
   $status = '';
   $base->where('status', 'pending')->where('payment_method', 'cod')->where('delivery_status', 'delivered')
    ->where(fn ($q) => $q->whereNull('cancellation_status')->orWhere('cancellation_status', '!=', 'pending'));
  }
  $stats = [
   'paid' => (clone $base)->where('status', 'paid')->sum('amount'),
   'pending' => (clone $base)->where('status', 'pending')->sum('amount'),
   'refunded' => (clone $base)->where('status', 'refunded')->sum('amount'),
  ];
  if (in_array($status, ['pending', 'paid', 'refunded', 'cancelled'], true)) $base->where('status', $status);
  else $status = '';
  $purchases = (clone $base)->latest()->orderByDesc('id')->paginate(15);
  if ($purchases->currentPage() > $purchases->lastPage()) {
   $purchases = (clone $base)->latest()->orderByDesc('id')->paginate(15, ['*'], 'page', $purchases->lastPage());
  }
  $purchases->appends(array_filter(['q'=>$search, 'period'=>$period, 'status'=>$status, 'method'=>$method, 'collection'=>$collection, 'request'=>$requestFilter], fn ($value) => $value !== ''));
  return view('seller.payments', compact('purchases', 'stats', 'period', 'status', 'method', 'search', 'collection', 'requestFilter', 'queues'));
 }
 public function updatePayment(Request $request, \App\Models\Purchase $purchase)
 {
  $this->seller();
  \Illuminate\Support\Facades\DB::transaction(function () use ($purchase) {
   $purchase = \App\Models\Purchase::lockForUpdate()->findOrFail($purchase->id);
   abort_unless($purchase->book()->where('seller_id', auth()->id())->exists(), 404);
   abort_if($purchase->hasPendingCancellation(), 422, 'Review the cancellation request before collecting payment.');
   abort_unless($purchase->status === 'pending', 422, 'Only pending payments can be confirmed.');
   abort_if($purchase->payment_method === 'cod' && $purchase->delivery_status !== 'delivered', 422, 'Confirm COD collection after delivery.');
   abort_unless($purchase->canConfirmPayment(), 422, 'This order is closed and cannot accept payment.');
   $purchase->update(['status' => 'paid']);
  });
  if ($request->expectsJson()) return app(SellerOrderView::class)->updated($request, $purchase, 'Payment received tih confirm fel a ni.');
  return back()->with('success', 'Payment received tih confirm fel a ni.');
 }
 public function updateDelivery(Request $request, \App\Models\Purchase $purchase)
 {
  $this->seller();
  $data = $request->validate(['delivery_status' => 'required|in:processing,packed,shipped,delivered']);
  \Illuminate\Support\Facades\DB::transaction(function () use ($purchase, $data) {
   $purchase = \App\Models\Purchase::lockForUpdate()->findOrFail($purchase->id);
   abort_unless($purchase->book()->where('seller_id', auth()->id())->exists(), 404);
   abort_unless($purchase->book->isPhysical(), 422);
   abort_if($purchase->hasPendingCancellation(), 422, 'Review the cancellation request before updating delivery.');
   abort_unless($purchase->canFulfill(), 422, 'Confirm prepaid payment before processing delivery.');
   abort_if($purchase->delivery_status === 'delivered' && $data['delivery_status'] !== 'delivered', 422, 'Delivered orders cannot return to an earlier delivery status.');
   $purchase->update($data);
  });
  if ($request->expectsJson()) return app(SellerOrderView::class)->updated($request, $purchase, 'Delivery status update fel a ni.');
  return back()->with('success', 'Delivery status update fel a ni.');
 }
 public function create() { $this->seller(); return redirect()->route('seller.catalogue', ['add' => 1]); }
 public function store(Request $r) { $this->seller(); $data=$this->validateBook($r); $data['seller_id']=auth()->id(); $data['status']='pending'; Book::create($data); return redirect()->route('seller.catalogue')->with('success','Book submit fel a ni. Admin approval nghah rawh.'); }
 public function edit(Book $book) { $this->owned($book); return view('seller.books.form',['book'=>$book,'categories'=>Category::all()]); }
 public function update(Request $r, Book $book) { $this->owned($book); $data=$this->validateBook($r,$book); $data['status']='pending'; $book->update($data); return redirect()->route('seller.books.index')->with('success','Book update fel a ni.'); }
 public function destroy(Book $book) { $this->owned($book); $book->delete(); return back()->with('success','Book delete fel a ni.'); }
 private function owned(Book $book) { $this->seller(); abort_unless($book->seller_id===auth()->id(),403); }
 private function validateBook(Request $r, ?Book $book=null): array { $format=$r->input('format','pdf'); $d=$r->validate(['title'=>'required|max:255','author'=>'nullable|max:255','category_id'=>'nullable|exists:categories,id','description'=>'nullable|max:5000','price'=>'required|numeric|min:0|max:9999999.99','gst_rate'=>'nullable|numeric|min:0|max:100|decimal:0,2','gstin'=>'nullable|string|size:15|regex:/^[0-9A-Za-z]{15}$/','format'=>'required|in:pdf,physical','stock'=>'nullable|required_if:format,physical|integer|min:0','shipping_fee'=>'nullable|required_if:format,physical|numeric|min:0','cover'=>'nullable|image|max:2048','pdf'=>[$format==='pdf' && !$book?'required':'nullable','file','mimes:pdf','max:20480']], [], ['shipping_fee' => 'delivery charge']); $d['gst_rate']=$d['gst_rate'] ?? 0; $d['gstin']=isset($d['gstin']) ? strtoupper($d['gstin']) : null; if($r->hasFile('cover'))$d['cover_path']=$r->file('cover')->store('covers','public'); if($format==='physical'){ $d['pdf_path']=null; } else { $d['stock']=null; $d['shipping_fee']=0; if($r->hasFile('pdf'))$d['pdf_path']=$r->file('pdf')->store('ebooks','local'); } unset($d['cover'],$d['pdf']); return $d; }
}
