@extends('layouts.admin')
@section('title', 'Dashboard')
@section('pretitle', 'Welcome back, '.auth()->user()->name)
@section('actions')
    <a href="{{ route('admin.resource.create', 'products') }}" class="btn btn-primary">{!! icon('plus') !!} Add product</a>
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{!! icon('arrow-up-right') !!} View store</a>
@endsection

@section('content')
<div class="row row-deck row-cards mb-3">
    @foreach ($kpis as $s)
        <div class="col-sm-6 col-lg-4 col-xl-2">
            <a href="{{ $s['url'] }}" class="card card-link stat-card text-reset">
                <div class="card-body">
                    <span class="stat-icon mb-3">{!! icon($s['icon'], 'icon icon-lg') !!}</span>
                    <div class="kpi-value">{{ $s['value'] }}</div>
                    <div class="text-secondary">{{ $s['label'] }}</div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Orders and revenue, last 14 days</h3></div>
            <div class="card-body"><div id="chart-sales" style="height:280px"></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Orders by status</h3></div>
            <div class="list-group list-group-flush">
                @foreach (\App\Models\Order::STATUSES as $key => $label)
                    <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="list-group-item list-group-item-action d-flex align-items-center">
                        <span class="badge bg-{{ \App\Models\Order::STATUS_COLORS[$key] }} me-2" style="width:10px;height:10px;padding:0;border-radius:50%"></span>
                        {{ $label }}
                        <span class="ms-auto fw-semibold">{{ $statusCounts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Latest orders</h3>
                <div class="card-actions"><a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">View all</a></div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $o) }}" class="fw-medium">{{ $o->order_number }}</a><div class="small text-secondary">{{ dhaka_time($o->created_at) }}</div></td>
                            <td>{{ $o->customer_name }}<div class="small text-secondary">{{ $o->phone }}</div></td>
                            <td class="text-nowrap fw-medium">{{ money($o->total) }}</td>
                            <td><span class="badge bg-{{ $o->status_color }}-lt">{{ $o->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="text-secondary text-center py-4">No orders yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Low stock</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($lowStock as $p)
                    <a href="{{ route('admin.resource.edit', ['products', $p->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        @if ($p->image)<img src="{{ media($p->image) }}" class="thumb" alt="">@endif
                        <div class="flex-fill text-truncate">{{ $p->name }}</div>
                        <span class="badge {{ $p->stock <= 0 ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ $p->stock <= 0 ? 'Out' : $p->stock.' left' }}</span>
                    </a>
                @empty
                    <div class="card-body text-secondary">All products are well stocked.</div>
                @endforelse
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Best sellers</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($topSellers as $p)
                    <a href="{{ route('admin.resource.edit', ['products', $p->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        @if ($p->image)<img src="{{ media($p->image) }}" class="thumb" alt="">@endif
                        <div class="flex-fill text-truncate">{{ $p->name }}</div>
                        <span class="text-secondary small">{{ $p->sold }} sold</span>
                    </a>
                @empty
                    <div class="card-body text-secondary">Sales will appear here.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.0/dist/apexcharts.min.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        const data = @json($chart);
        new ApexCharts(document.getElementById('chart-sales'), {
            chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [
                { name: 'Orders', type: 'column', data: data.map(d => d.orders) },
                { name: 'Revenue', type: 'line', data: data.map(d => d.revenue) }
            ],
            xaxis: { categories: data.map(d => d.label) },
            yaxis: [
                { title: { text: 'Orders' }, forceNiceScale: true, decimalsInFloat: 0 },
                { opposite: true, title: { text: 'Revenue' }, labels: { formatter: v => Math.round(v).toLocaleString() } }
            ],
            colors: ['#18202c', '#b8955a'],
            stroke: { width: [0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
            dataLabels: { enabled: false },
            grid: { borderColor: '#eef0f3', strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'right' }
        }).render();
    })();
</script>
@endpush
