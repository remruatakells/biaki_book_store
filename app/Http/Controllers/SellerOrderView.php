<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\User;
use Illuminate\Http\Request;

class SellerOrderView
{
    public function data(User $seller, array $input): array
    {
        $string = fn ($key) => is_string($input[$key] ?? null) ? $input[$key] : '';
        $search = mb_substr(trim($string('q')), 0, 100);
        $delivery = $string('delivery');
        $statuses = ['pending', 'processing', 'packed', 'shipped', 'delivered', 'cancelled'];
        $delivery = in_array($delivery, $statuses, true) ? $delivery : '';
        $requestFilter = $string('request') === 'pending' ? 'pending' : '';
        $base = Purchase::with(['book', 'user'])->whereHas('book', fn ($q) => $q->where('seller_id', $seller->id)->where('format', 'physical'));
        if ($search !== '') {
            $base->where(function ($match) use ($search) {
                $match->whereHas('book', fn ($q) => $q->where('title', 'like', '%'.$search.'%'))
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                    ->orWhere('tracking_number', 'like', '%'.$search.'%');
                if (ctype_digit($search)) $match->orWhere('id', $search);
            });
        }
        $requestCount = (clone $base)->where('cancellation_status', 'pending')->count();
        if ($requestFilter !== '') $base->where('cancellation_status', 'pending');
        $grouped = (clone $base)->select('delivery_status')->selectRaw('COUNT(*) as total')->groupBy('delivery_status')->pluck('total', 'delivery_status');
        $counts = ['all' => (int) $grouped->sum()];
        foreach ($statuses as $status) $counts[$status] = (int) ($grouped[$status] ?? 0);
        if ($delivery !== '') $base->where('delivery_status', $delivery);
        $page = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $purchases = (clone $base)->latest()->orderByDesc('id')->paginate(15, ['*'], 'page', $page);
        if ($page > $purchases->lastPage()) $purchases = (clone $base)->latest()->orderByDesc('id')->paginate(15, ['*'], 'page', $purchases->lastPage());
        $purchases->withPath(route('seller.orders.index'))->appends(array_filter(['q' => $search, 'delivery' => $delivery, 'request' => $requestFilter], fn ($value) => $value !== ''));
        return compact('purchases', 'delivery', 'counts', 'search', 'requestFilter', 'requestCount');
    }

    public function updated(Request $request, Purchase $purchase, string $message)
    {
        $payload = ['message' => $message];
        if ($request->input('orders_context') === '1') {
            $purchase->refresh()->load(['book', 'user']);
            abort_unless($purchase->book->seller_id === auth()->id() && $purchase->book->isPhysical(), 404);
            $payload['order_html'] = view('seller.orders.details', compact('purchase'))->render();
            $payload['orders_html'] = view('seller.orders.list', $this->data(auth()->user(), [
                'q' => $request->input('orders_search'), 'delivery' => $request->input('orders_delivery'),
                'request' => $request->input('orders_request'), 'page' => $request->input('orders_page', 1),
            ]))->render();
        }
        return response()->json($payload)->header('Cache-Control', 'private, no-store');
    }
}
