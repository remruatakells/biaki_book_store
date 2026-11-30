<dl class="space-y-2 text-sm text-slate-600">
    <div class="flex justify-between gap-4"><dt>Book price × <span @if($livePricing ?? false) data-price-field="quantity" @endif>{{ $priceDetails['quantity'] ?? 1 }}</span></dt><dd @if($livePricing ?? false) data-price-field="subtotal" @endif>₹{{ number_format($priceDetails['subtotal'], 2) }}</dd></div>
    <div class="flex justify-between gap-4"><dt>GST ({{ number_format($priceDetails['gst_rate'], 2) }}%)</dt><dd @if($livePricing ?? false) data-price-field="gst_amount" @endif>₹{{ number_format($priceDetails['gst_amount'], 2) }}</dd></div>
    @if($showDeliveryCharge ?? ((float) $priceDetails['shipping_fee'] > 0))
    <div class="flex justify-between gap-4"><dt>Delivery charge</dt><dd>{{ (float) $priceDetails['shipping_fee'] > 0 ? '₹'.number_format($priceDetails['shipping_fee'], 2) : 'Free' }}</dd></div>
    @endif
    <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base font-bold text-slate-900"><dt>Order total</dt><dd @if($livePricing ?? false) data-price-field="amount" @endif>₹{{ number_format($priceDetails['amount'], 2) }}</dd></div>
</dl>
@if($priceDetails['seller_gstin'])<p class="mt-3 break-all text-xs text-slate-500">Seller GSTIN: {{ $priceDetails['seller_gstin'] }}</p>@endif
