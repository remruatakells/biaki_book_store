<div data-checkout-pricing="prepaid" @if($selectedMethod !== 'prepaid') hidden @endif>
    @include('books.price-breakdown', ['priceDetails' => $prepaidPricing, 'showDeliveryCharge' => false, 'livePricing' => true])
</div>
@if($book->isPhysical())
<div data-checkout-pricing="cod" @if($selectedMethod !== 'cod') hidden @endif>
    @include('books.price-breakdown', ['priceDetails' => $codPricing, 'showDeliveryCharge' => true, 'livePricing' => true])
</div>
@endif
