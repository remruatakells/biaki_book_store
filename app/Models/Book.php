<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Book extends Model {
    protected $fillable = ['seller_id','category_id','title','author','description','price','gst_rate','gstin','format','stock','shipping_fee','cover_path','pdf_path','status'];
    protected function casts(): array { return ['price' => 'decimal:2', 'gst_rate' => 'decimal:2', 'shipping_fee' => 'decimal:2', 'stock' => 'integer']; }
    public function scopeWithSalesSummary(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->withCount([
            'purchases',
            'purchases as paid_count' => fn ($orders) => $orders->where('status', 'paid'),
            'purchases as pending_count' => fn ($orders) => $orders->where('status', 'pending'),
            'purchases as refunded_count' => fn ($orders) => $orders->where('status', 'refunded'),
        ])->withSum(['purchases as sold_count' => fn ($orders) => $orders->where(fn ($sale) => $sale->where('status', 'paid')->orWhere(fn ($cod) => $cod->where('status', 'pending')->where('payment_method', 'cod')))], 'quantity')
            ->withSum(['purchases as collected_amount' => fn ($orders) => $orders->where('status', 'paid')], 'amount')
            ->withSum(['purchases as pending_amount' => fn ($orders) => $orders->where('status', 'pending')], 'amount')
            ->withSum(['purchases as refunded_amount' => fn ($orders) => $orders->where('status', 'refunded')], 'amount');
    }
    public function pricing(string $paymentMethod = 'prepaid', int $quantity = 1): array
    {
        $quantity = $this->isPhysical() ? max(1, $quantity) : 1;
        $subtotal = (int) round((float) $this->price * 100) * $quantity;
        $rate = (int) round((float) $this->gst_rate * 100);
        $tax = intdiv($subtotal * $rate + 5000, 10000);
        $shipping = $this->isPhysical() && $paymentMethod === 'cod' ? (int) round((float) $this->shipping_fee * 100) : 0;
        $money = fn (int $cents) => number_format($cents / 100, 2, '.', '');
        return [
            'quantity' => $quantity, 'subtotal' => $money($subtotal), 'gst_rate' => $money($rate),
            'gst_amount' => $money($tax), 'shipping_fee' => $money($shipping),
            'amount' => $money($subtotal + $tax + $shipping), 'seller_gstin' => $this->gstin,
        ];
    }
    protected function soldCount(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(get: fn ($value) => (int) ($value ?? 0));
    }
    public function isPhysical(): bool { return $this->format === 'physical'; }
    public function seller() { return $this->belongsTo(User::class, 'seller_id'); }
    public function category() { return $this->belongsTo(Category::class); }
    public function purchases() { return $this->hasMany(Purchase::class); }
}
