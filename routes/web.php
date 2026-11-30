<?php
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CancellationController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SellerBookController;
use Illuminate\Support\Facades\Route;
Route::get('/', [BookController::class, 'index'])->name('books.index');
Route::get('/books/{book}', [BookController::class, 'show'])->name('books.show');
Route::get('/login', [AuthController::class, 'create'])->name('login'); Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
Route::get('/register', [AuthController::class, 'registerForm'])->name('register'); Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
 Route::middleware('role:buyer')->group(function () {
  Route::post('/library/{purchase}/cancellation', [CancellationController::class, 'store'])->middleware('throttle:10,1')->name('purchases.cancellation');
  Route::post('/books/{book}/buy', [PurchaseController::class, 'store'])->middleware('throttle:10,1')->name('purchases.store'); Route::get('/library', [PurchaseController::class, 'index'])->name('library'); Route::get('/library/{purchase}/payment-success', [PurchaseController::class, 'success'])->name('purchases.success'); Route::get('/library/{purchase}/open', [PurchaseController::class, 'open'])->middleware('throttle:30,1')->name('purchases.open'); Route::get('/library/{purchase}/download', [PurchaseController::class, 'download'])->middleware('throttle:30,1')->name('purchases.download');
 });
 Route::middleware('role:seller')->group(function () { Route::patch('seller/orders/{purchase}/cancellation', [CancellationController::class, 'update'])->name('seller.orders.cancellation'); Route::get('seller/catalogue', [SellerBookController::class, 'catalogue'])->name('seller.catalogue'); Route::get('seller/orders/{purchase}', [SellerBookController::class, 'orderDetails'])->name('seller.orders.show'); Route::get('seller/orders', [SellerBookController::class, 'orders'])->name('seller.orders.index'); Route::patch('seller/payments/{purchase}', [SellerBookController::class, 'updatePayment'])->name('seller.payments.confirm'); Route::get('seller/payments', [SellerBookController::class, 'payments'])->name('seller.payments'); Route::patch('seller/orders/{purchase}/delivery', [SellerBookController::class, 'updateDelivery'])->name('seller.orders.delivery'); Route::resource('seller/books', SellerBookController::class)->names('seller.books'); });
 Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () { Route::get('/', [AdminController::class, 'index'])->name('dashboard'); Route::get('/books', [AdminController::class, 'books'])->name('books.index'); Route::patch('/books/{book}/approve', [AdminController::class, 'approve'])->name('books.approve'); Route::patch('/books/{book}/reject', [AdminController::class, 'reject'])->name('books.reject'); Route::delete('/books/{book}', [AdminController::class, 'destroyBook'])->name('books.destroy'); Route::get('/users', [AdminController::class, 'users'])->name('users.index'); Route::patch('/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role'); Route::patch('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle'); Route::get('/categories', [AdminController::class, 'categories'])->name('categories.index'); Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store'); Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy'); Route::get('/purchases', [AdminController::class, 'purchases'])->name('purchases.index'); Route::patch('/purchases/{purchase}/refund', [AdminController::class, 'refund'])->name('purchases.refund'); });
});
