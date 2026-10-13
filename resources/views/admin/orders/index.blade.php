@extends('layouts.admin')
@section('title', 'Orders')
@section('pretitle', 'Sales')
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-outline-secondary">{!! icon('download') !!} Export CSV</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center mb-3" method="GET">
            @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="input-icon" style="min-width:260px">
                <span class="input-icon-addon">{!! icon('search') !!}</span>
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Order number, name, phone, TrxID">
            </div>
            <input type="date" class="form-control" style="max-width:170px" name="from" value="{{ request('from') }}" aria-label="From date">
            <input type="date" class="form-control" style="max-width:170px" name="to" value="{{ request('to') }}" aria-label="To date">
            <button class="btn btn-outline-secondary">{!! icon('filter') !!} Filter</button>
            @if (request()->hasAny(['q', 'from', 'to', 'status']))
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
        <div class="filter-chips">
            <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="btn {{ request('status') ? '' : 'active' }}">All <span class="opacity-75 ms-1">{{ $counts->sum() }}</span></a>
            @foreach (\App\Models\Order::STATUSES as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key, 'page' => null]) }}" class="btn {{ request('status') === $key ? 'active' : '' }}">{{ $label }} <span class="opacity-75 ms-1">{{ $counts[$key] ?? 0 }}</span></a>
            @endforeach
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th class="w-1"></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td>
                        <a href="{{ route('admin.orders.show', $o) }}" class="fw-semibold text-reset">{{ $o->order_number }}</a>
                        <div class="small text-secondary">{{ dhaka_time($o->created_at) }}</div>
                    </td>
                    <td>
                        {{ $o->customer_name }}
                        <div class="small text-secondary">{{ $o->phone }} &middot; {{ $o->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka' }}</div>
                    </td>
                    <td>{{ $o->items_count }}</td>
                    <td class="text-nowrap fw-medium">{{ money($o->total) }}</td>
                    <td>
                        <div class="small">{{ $o->payment_label }}</div>
                        <span class="badge {{ $o->payment_status === 'paid' ? 'bg-green-lt' : ($o->payment_status === 'refunded' ? 'bg-secondary-lt' : 'bg-orange-lt') }}">{{ ucfirst($o->payment_status) }}</span>
                    </td>
                    <td><span class="badge bg-{{ $o->status_color }}-lt">{{ $o->status_label }}</span></td>
                    <td class="text-end text-nowrap">
                        <div class="btn-list flex-nowrap justify-content-end">
                            <a href="{{ route('admin.orders.invoice', $o) }}" target="_blank" class="btn btn-sm btn-outline-secondary btn-icon" title="Print invoice">{!! icon('printer') !!}</a>
                            <a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-primary">Open</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-5">No orders found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($orders->hasPages())
        <div class="card-footer d-flex align-items-center">
            <p class="m-0 text-secondary">Showing {{ $orders->firstItem() }} to {{ $orders->lastItem() }} of {{ $orders->total() }}</p>
            <div class="ms-auto">{{ $orders->links() }}</div>
        </div>
    @endif
</div>
@endsection
