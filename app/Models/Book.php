<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Book extends Model {
    protected $fillable = ['seller_id','category_id','title','author','description','price','format','stock','shipping_fee','cover_path','pdf_path','status'];
    protected function casts(): array { return ['price' => 'decimal:2', 'shipping_fee' => 'decimal:2', 'stock' => 'integer']; }
    public function isPhysical(): bool { return $this->format === 'physical'; }
    public function seller() { return $this->belongsTo(User::class, 'seller_id'); }
    public function category() { return $this->belongsTo(Category::class); }
    public function purchases() { return $this->hasMany(Purchase::class); }
}
