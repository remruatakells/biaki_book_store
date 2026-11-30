<?php
namespace App\Http\Controllers;
use App\Models\Book; use App\Models\Category; use App\Models\Purchase; use App\Models\User; use Illuminate\Http\Request;
class AdminController extends Controller {
 private function admin(){ abort_unless(auth()->user()->isAdmin(),403); }
 public function index(){ $this->admin(); $stats=['users'=>User::count(),'sellers'=>User::where('role','seller')->count(),'books'=>Book::count(),'pending'=>Book::where('status','pending')->count(),'sales'=>Purchase::where('status','paid')->sum('amount')]; $books=Book::with('seller')->where('status','pending')->latest()->take(6)->get(); $purchases=Purchase::with(['user','book'])->latest()->take(6)->get(); return view('admin.dashboard',compact('stats','books','purchases')); }
 public function books(Request $request){ $this->admin(); $books=Book::with(['seller','category'])->when($request->status,fn($q,$status)=>$q->where('status',$status))->when($request->q,fn($q,$term)=>$q->where('title','like',"%$term%"))->latest()->paginate(15)->withQueryString(); return view('admin.books',compact('books')); }
 public function users(Request $request){ $this->admin(); $users=User::withCount(['books','purchases'])->when($request->role,fn($q,$role)=>$q->where('role',$role))->when($request->status !== null && $request->status !== '',fn($q)=>$q->where('is_active',$request->status==='active'))->when($request->q,fn($q,$term)=>$q->where(fn($user)=>$user->where('name','like',"%$term%")->orWhere('email','like',"%$term%")))->latest()->paginate(15)->withQueryString(); $counts=['all'=>User::count(),'buyer'=>User::where('role','buyer')->count(),'seller'=>User::where('role','seller')->count(),'admin'=>User::where('role','admin')->count(),'suspended'=>User::where('is_active',false)->count()]; return view('admin.users',compact('users','counts')); }
 public function updateUserRole(Request $request,User $user){ $this->admin(); abort_if($user->id===auth()->id(),422,'I role i thlak thei lo.'); $user->update($request->validate(['role'=>'required|in:admin,seller,buyer'])); return back()->with('success','User role update fel a ni.'); }
 public function toggleUser(User $user){ $this->admin(); abort_if($user->id===auth()->id(),422,'I account i suspend thei lo.'); $user->update(['is_active'=>!$user->is_active]); return back()->with('success','User status update fel a ni.'); }
 public function refund(Purchase $purchase){
  $this->admin();
  \Illuminate\Support\Facades\DB::transaction(function () use ($purchase) {
   $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);
   abort_if($purchase->hasPendingCancellation(),422,'The seller must review the pending cancellation request first.');
   abort_unless($purchase->status === 'paid',422,'Only paid purchases can be marked refunded.');
   $purchase->update(['status'=>'refunded']);
  });
  return back()->with('success','Refund status update fel a ni.');
 }
 public function destroyBook(Book $book){ $this->admin(); $book->delete(); return back()->with('success','Book delete fel a ni.'); }
 public function categories(){ $this->admin(); return view('admin.categories',['categories'=>Category::withCount('books')->orderBy('name')->paginate(12)]); }
 public function storeCategory(Request $request){ $this->admin(); Category::create($request->validate(['name'=>'required|string|max:100|unique:categories'])); return back()->with('success','Category add fel a ni.'); }
 public function destroyCategory(Category $category){ $this->admin(); $category->delete(); return back()->with('success','Category delete fel a ni.'); }
 public function purchases(){ $this->admin(); $purchases=Purchase::with(['user','book'])->latest()->paginate(20); return view('admin.purchases',compact('purchases')); }
 public function approve(Book $book){ $this->admin(); $book->update(['status'=>'approved']); return back()->with('success','Book approved.'); }
 public function reject(Book $book){ $this->admin(); $book->update(['status'=>'rejected']); return back()->with('success','Book rejected.'); }
}
