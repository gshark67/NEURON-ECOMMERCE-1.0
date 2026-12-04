<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $items = $this->cartService->getItems();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong. Pilih produk terlebih dahulu!');
        }

        $subtotal = $this->cartService->getSubtotal();
        $user = $request->user();

        $shippingOptions = [
            'regular' => [
                'label' => 'Reguler Ink Courier (2-4 Hari)',
                'cost' => $this->orderService->resolveShippingCost('regular', $subtotal),
            ],
            'express' => [
                'label' => 'Turbo Express (1-2 Hari)',
                'cost' => (int) StoreSetting::getValue('shipping_express_cost', '40000'),
            ],
            'instant' => [
                'label' => 'Volt Instant Same-Day',
                'cost' => (int) StoreSetting::getValue('shipping_instant_cost', '65000'),
            ],
        ];

        return view('store.checkout', compact('items', 'subtotal', 'user', 'shippingOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'min:2', 'max:120'],
            'recipient_phone' => ['required', 'string', 'min:8', 'max:30'],
            'shipping_address' => ['required', 'string', 'min:8', 'max:500'],
            'shipping_city' => ['required', 'string', 'min:2', 'max:100'],
            'shipping_postal_code' => ['required', 'string', 'min:4', 'max:20'],
            'shipping_method' => ['required', 'in:regular,express,instant'],
            'payment_method' => ['required', 'in:bank_transfer,qris,cod'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_phone.required' => 'Nomor telepon penerima wajib diisi.',
            'shipping_address.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'shipping_city.required' => 'Kota tujuan wajib diisi.',
            'shipping_postal_code.required' => 'Kode pos wajib diisi.',
        ]);

        $order = $this->orderService->placeOrder($request->user(), $validated);

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat! Silakan selesaikan pembayaran.");
    }
}
