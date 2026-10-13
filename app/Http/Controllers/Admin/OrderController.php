<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Sanitizer;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::query()->withCount('items');

        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('order_number', 'like', "%{$q}%")
                ->orWhere('customer_name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', '%'.(bd_phone($q) ?? $q).'%')
                ->orWhere('transaction_id', 'like', "%{$q}%"));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->get('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->get('to'));
        }

        if ($request->boolean('export')) {
            return $this->export($query->latest()->get());
        }

        return view('admin.orders.index', [
            'orders' => $query->latest()->paginate(25)->withQueryString(),
            'counts' => Order::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'histories.user']);
        $previous = Order::where('phone', $order->phone)->where('id', '!=', $order->id)->latest()->take(5)->get();
        return view('admin.orders.show', compact('order', 'previous'));
    }

    public function invoice(Order $order)
    {
        $order->load('items');
        return view('admin.orders.invoice', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(Order::STATUSES)),
            'payment_status' => 'required|in:unpaid,paid,refunded',
            'note' => 'nullable|string|max:1000',
            'admin_note' => 'nullable|string|max:3000',
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
        ]);

        $order->fill([
            'customer_name' => clean_dashes($data['customer_name']),
            'phone' => bd_phone($data['phone']) ?? $data['phone'],
            'address' => clean_dashes($data['address']),
            'admin_note' => ! empty($data['admin_note']) ? clean_dashes($data['admin_note']) : null,
            'payment_status' => $data['payment_status'],
        ])->save();

        $order->changeStatus($data['status'], ! empty($data['note']) ? clean_dashes($data['note']) : null, $request->user()->id);

        return back()->with('success', 'Order '.$order->order_number.' updated.');
    }

    public function destroy(Order $order)
    {
        // Put stock back before removing an order that still holds it.
        if (! in_array($order->status, Order::RELEASED, true)) {
            $order->changeStatus('cancelled', 'Order deleted.', auth()->id());
        }
        $number = $order->order_number;
        $order->delete();
        return redirect()->route('admin.orders.index')->with('success', 'Order '.$number.' deleted.');
    }

    protected function export($orders)
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Order', 'Date', 'Customer', 'Phone', 'Address', 'Area', 'Items', 'Subtotal', 'Shipping', 'Discount', 'Total', 'Payment', 'Payment status', 'Status']);
        foreach ($orders as $o) {
            fputcsv($out, array_map(fn ($v) => Sanitizer::csvCell((string) $v), [
                $o->order_number, dhaka_time($o->created_at), $o->customer_name, $o->phone, $o->address, $o->area,
                $o->items_count, $o->subtotal, $o->shipping, $o->discount, $o->total, $o->payment_label, $o->payment_status, $o->status_label,
            ]));
        }
        rewind($out);
        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="orders-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
