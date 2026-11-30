<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class Purchase extends Model {
    protected $attributes = ['quantity' => 1];
    protected $fillable = ['user_id','book_id','quantity','amount','subtotal','gst_rate','gst_amount','shipping_fee','seller_gstin','payment_method','status','delivery_status','shipping_name','shipping_phone','shipping_address'];
    protected static function booted(): void
    {
        static::creating(function (Purchase $purchase) {
            if ($purchase->book?->isPhysical()) {
                $purchase->tracking_number = 'MB-'.Str::ulid();
            }
        });
    }
    protected function casts(): array { return ['quantity' => 'integer', 'cancellation_requested_at' => 'datetime', 'cancellation_reviewed_at' => 'datetime', 'amount' => 'decimal:2', 'subtotal' => 'decimal:2', 'gst_rate' => 'decimal:2', 'gst_amount' => 'decimal:2', 'shipping_fee' => 'decimal:2']; }
    public function canRequestCancellation(): bool
    {
        return $this->book->isPhysical() && in_array($this->status, ['paid', 'pending'], true)
            && in_array($this->delivery_status, ['pending', 'processing', 'packed', 'shipped'], true)
            && $this->cancellation_status === null;
    }
    public function hasPendingCancellation(): bool { return $this->cancellation_status === 'pending'; }
    public function canConfirmPayment(): bool
    {
        return $this->status === 'pending' && ! $this->hasPendingCancellation()
            && $this->delivery_status !== 'cancelled'
            && ($this->payment_method !== 'cod' || $this->delivery_status === 'delivered');
    }
    public function canFulfill(): bool
    {
        return ! $this->hasPendingCancellation() && $this->delivery_status !== 'cancelled'
            && ($this->status === 'paid' || ($this->status === 'pending' && $this->payment_method === 'cod'));
    }
    public function user() { return $this->belongsTo(User::class); }
    public function book() { return $this->belongsTo(Book::class); }
}
