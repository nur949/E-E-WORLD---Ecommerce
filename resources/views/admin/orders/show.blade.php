@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('pretitle', 'Placed '.dhaka_time($order->created_at))
@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} All orders</a>
    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-outline-secondary">{!! icon('printer') !!} Invoice</a>
    @if (auth()->user()->role === 'admin')
        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Delete this order? Stock will be returned. This cannot be undone.">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger">{!! icon('trash') !!} Delete</button>
        </form>
    @endif
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Items</h3>
                <div class="card-actions"><span class="badge bg-{{ $order->status_color }}-lt fs-5">{{ $order->status_label }}</span></div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th colspan="2">Product</th><th>Price</th><th>Qty</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td class="w-1">
                                @if ($item->image)<img src="{{ media($item->image) }}" class="order-item-thumb" alt="">@endif
                            </td>
                            <td>
                                @if ($item->product)
                                    <a href="{{ route('admin.resource.edit', ['products', $item->product_id]) }}" class="fw-medium text-reset">{{ $item->name }}</a>
                                @else
                                    <span class="fw-medium">{{ $item->name }}</span>
                                @endif
                                <div class="small text-secondary">
                                    {{ collect([$item->sku ? 'SKU '.$item->sku : null, $item->color, $item->size])->filter()->implode(' / ') }}
                                </div>
                            </td>
                            <td class="text-nowrap">{{ money($item->price) }}</td>
                            <td>{{ $item->qty }}</td>
                            <td class="text-end text-nowrap">{{ money($item->total) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr><td colspan="4" class="text-end text-secondary">Subtotal</td><td class="text-end">{{ money($order->subtotal) }}</td></tr>
                    @if ($order->bulk_discount > 0)
                        <tr><td colspan="4" class="text-end text-secondary">Buy more discount</td><td class="text-end text-green">- {{ money($order->bulk_discount) }}</td></tr>
                    @endif
                    @if ($order->discount > 0)
                        <tr><td colspan="4" class="text-end text-secondary">Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</td><td class="text-end text-green">- {{ money($order->discount) }}</td></tr>
                    @endif
                    <tr><td colspan="4" class="text-end text-secondary">Delivery ({{ $order->area === 'outside' ? 'outside Dhaka' : 'inside Dhaka' }})</td><td class="text-end">{{ money($order->shipping) }}</td></tr>
                    <tr><td colspan="4" class="text-end fw-bold">Total</td><td class="text-end fw-bold fs-3">{{ money($order->total) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card">
            @csrf @method('PUT')
            <div class="card-header"><h3 class="card-title">Update order</h3></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Order status</label>
                        <select name="status" class="form-select">
                            @foreach (\App\Models\Order::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-hint">Cancelling or returning puts the stock back automatically.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment status</label>
                        <select name="payment_status" class="form-select">
                            @foreach (['unpaid' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded'] as $key => $label)
                                <option value="{{ $key }}" @selected($order->payment_status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Note for the timeline</label>
                        <input type="text" name="note" class="form-control" placeholder="For example: Handed to courier, tracking 12345">
                        <div class="form-hint">The customer sees this note on the Track Order page.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Customer name</label>
                        <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name', $order->customer_name) }}">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $order->phone) }}">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Delivery address</label>
                        <textarea name="address" class="form-control" rows="2">{{ old('address', $order->address) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Private admin note</label>
                        <textarea name="admin_note" class="form-control" rows="2">{{ old('admin_note', $order->admin_note) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary">{!! icon('check') !!} Save changes</button>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="form-section-title">Customer</div>
                <div class="fw-semibold fs-3">{{ $order->customer_name }}</div>
                @if ($order->customer_id)
                    <a href="{{ route('admin.resource.edit', ['customers', $order->customer_id]) }}" class="badge bg-azure-lt mt-1">Registered customer</a>
                @else
                    <span class="badge bg-secondary-lt mt-1">Guest checkout</span>
                @endif
                <div class="mt-2 d-flex flex-column gap-1">
                    <a href="tel:{{ $order->phone }}" class="d-flex gap-2 align-items-center">{!! icon('phone') !!} {{ $order->phone }}</a>
                    <a href="https://wa.me/88{{ $order->phone }}" target="_blank" rel="noopener" class="d-flex gap-2 align-items-center">{!! icon('whatsapp') !!} WhatsApp</a>
                    @if ($order->email)<a href="mailto:{{ $order->email }}" class="d-flex gap-2 align-items-center">{!! icon('mail') !!} {{ $order->email }}</a>@endif
                </div>
                <hr class="my-3">
                <div class="form-section-title">Delivery</div>
                <div>{{ $order->address }}</div>
                <div class="text-secondary small mt-1">{{ $order->city }} {{ $order->city ? '/' : '' }} {{ $order->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka' }}</div>
                @if ($order->note)
                    <div class="alert alert-info mt-3 mb-0 small"><strong>Customer note:</strong> {{ $order->note }}</div>
                @endif
                <hr class="my-3">
                <div class="form-section-title">Payment</div>
                <div class="d-flex justify-content-between"><span>{{ $order->payment_label }}</span>
                    <span class="badge {{ $order->payment_status === 'paid' ? 'bg-green-lt' : 'bg-orange-lt' }}">{{ ucfirst($order->payment_status) }}</span></div>
                @if ($order->transaction_id)
                    <div class="small mt-1">TrxID: <code>{{ $order->transaction_id }}</code></div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="form-section-title">Timeline</div>
                <ul class="timeline-simple">
                    @foreach ($order->histories as $h)
                        <li>
                            <div class="fw-medium">{{ \App\Models\Order::STATUSES[$h->status] ?? $h->status }}</div>
                            @if ($h->note)<div class="small">{{ $h->note }}</div>@endif
                            <div class="small text-secondary">{{ dhaka_time($h->created_at) }}{{ $h->user ? ' by '.$h->user->name : '' }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        @if ($previous->count())
            <div class="card">
                <div class="card-body">
                    <div class="form-section-title">Other orders from this phone</div>
                    @foreach ($previous as $p)
                        <a href="{{ route('admin.orders.show', $p) }}" class="d-flex justify-content-between py-1 text-reset">
                            <span>{{ $p->order_number }}</span>
                            <span class="badge bg-{{ $p->status_color }}-lt">{{ $p->status_label }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
