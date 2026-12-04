<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ImageCompressionService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly ImageCompressionService $imageCompression
    ) {}

    public function index(Request $request): View
    {
        $query = Order::query()
            ->with('items')
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($status = trim((string) $request->string('status'))) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load('items.product');

        return view('orders.show', compact('order'));
    }

    public function uploadProof(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('uploadProof', $order);

        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'payment_proof.required' => 'Pilih file gambar bukti pembayaran.',
            'payment_proof.image' => 'File harus berupa gambar valid.',
            'payment_proof.max' => 'Ukuran gambar maksimal 5MB.',
        ]);

        $metrics = $this->imageCompression->compressWithMetrics(
            $request->file('payment_proof'),
            'payment-proofs',
            1000,
            1400,
            82
        );

        $this->imageCompression->deleteStored($order->payment_proof_path);

        $order->update([
            'payment_proof_path' => $metrics['path'],
            'status' => $order->status === 'pending' ? 'paid' : $order->status,
            'paid_at' => $order->paid_at ?? now(),
        ]);

        return back()->with(
            'success',
            "Bukti bayar diunggah & dikompresi ({$metrics['driver']}, hemat {$metrics['savings_percent']}%). Status kini Sudah Dibayar!"
        );
    }

    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $this->orderService->updateStatus($order, 'cancelled');

        return back()->with('success', "Pesanan {$order->order_number} berhasil dibatalkan dan stok produk telah dikembalikan.");
    }

    public function invoice(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['items', 'user']);

        return view('orders.invoice', compact('order'));
    }
}
