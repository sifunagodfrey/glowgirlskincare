<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Frontend\Cart;
use App\Models\Frontend\Order;
use App\Models\Frontend\OrderItem;
use App\Models\Manage\Ecommerce\AbandonedCart;
use App\Models\Manage\Ecommerce\AbandonedCartLog;
use App\Models\Manage\Shipping\LocationPricing;
use App\Models\Manage\Shipping\ShippingSetting;
use App\Models\Manage\Payments\PaymentMethod;
use App\Models\Payment\PaymentTransaction;
use App\Services\LoyaltyService;
use App\Services\OrderEmailService;
use App\Services\Payment\MpesaService;
use App\Services\Payment\PaystackService;
use App\Services\Payment\PesapalService;
use App\Models\Payment\PendingPesapal;
use App\Services\WalletEmailService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    // ---------------
    // Generate incrementing order code - NAW + 8-digit sequence starting at 111000.
    // ---------------
    private function generateOrderCode(): string
    {
        $last   = DB::table('su_orders')
            ->where('order_code', 'like', 'MSK%')
            ->orderByDesc('id')
            ->value('order_code');
        $suffix = $last ? substr($last, 3) : null;
        $next   = ($suffix && ctype_digit($suffix)) ? ((int) $suffix + 1) : 111000;

        return 'MSK' . str_pad($next, 8, '0', STR_PAD_LEFT);
    }

    // ---------------
    // Shipping cost calculation
    // ---------------
    private function calcShipping(Collection $items, ?LocationPricing $location, float $subtotal): float
    {
        $s = ShippingSetting::first();

        $totalWeight = $items->sum(
            fn($item) => ((float) ($item->product?->weight ?? 0)) * $item->quantity
        );
        $totalVolume = $items->sum(
            fn($item) => ((float) ($item->product?->length ?? 0))
                * ((float) ($item->product?->width  ?? 0))
                * ((float) ($item->product?->height ?? 0))
                * $item->quantity
        );

        $baseRate      = (float) ($s?->base_rate               ?? 130);
        $threshold     = (float) ($s?->weight_threshold        ?? 0);
        $weightRate    = (float) ($s?->weight_rate             ?? 0);
        $volumeDiv     = (float) ($s?->volume_divisor          ?? 5000);
        $volumeMult    = (float) ($s?->volume_multiplier       ?? 0);
        $distRate      = (float) ($s?->distance_rate           ?? 0);
        $freeThold     = (float) ($s?->free_shipping_threshold ?? 0);
        $distKm        = (float) ($location?->distance         ?? 0);

        $weightCharge   = $totalWeight > $threshold ? ($totalWeight - $threshold) * $weightRate : 0;
        $volumeCharge   = $volumeDiv > 0 ? ($totalVolume / $volumeDiv) * $volumeMult : 0;
        $distCharge     = $distKm > 10  ? ($distKm - 10) * $distRate : 0;

        $shipping = $baseRate + $weightCharge + $volumeCharge + $distCharge;

        if ($freeThold > 0 && $subtotal >= $freeThold) {
            $shipping = 0;
        }

        return round($shipping, 2);
    }

    // ---------------
    // Default shipping selection: the Nairobi county and its "CBD" delivery
    // location. Returns [county_id, location_pricing_id] (either can be null
    // when the data does not exist yet).
    // ---------------
    private function defaultShippingSelection(): array
    {
        $countyId = DB::table('su_counties')->where('name', 'Nairobi')->value('id')
            ?? DB::table('su_counties')->where('name', 'like', 'Nairobi%')->value('id');

        if (! $countyId) {
            return [null, null];
        }

        $locationId = DB::table('su_location_pricing')
            ->join('su_towns', 'su_towns.id', '=', 'su_location_pricing.town_id')
            ->where('su_towns.county_id', $countyId)
            ->whereIn('su_towns.name', ['CBD', 'Nairobi CBD', 'Nairobi, CBD'])
            ->orderByRaw("su_towns.name = 'CBD' DESC")
            ->value('su_location_pricing.id');

        return [(int) $countyId, $locationId ? (int) $locationId : null];
    }

    // ---------------
    // Build the wa.me link that forwards a placed order to the WhatsApp
    // number configured in Settings > Contact. Returns null when no number
    // is configured.
    // ---------------
    private function whatsappOrderUrl(Order $order): ?string
    {
        // Number comes from Admin > Settings > Contact (see Setting::whatsappLink).
        if (! \App\Models\Core\Setting::whatsappLink()) {
            return null;
        }

        $order->loadMissing(['items.product']);
        $user = auth()->user();

        $countyName = $order->shipping_county_id
            ? DB::table('su_counties')->where('id', $order->shipping_county_id)->value('name')
            : null;
        $townName = $order->shipping_town_id
            ? DB::table('su_towns')->where('id', $order->shipping_town_id)->value('name')
            : null;

        $money = fn ($v) => 'KSh ' . number_format((float) $v);

        $lines = ["Hello, I'd like to place an order.", '', "*Order {$order->order_code}*", ''];

        foreach ($order->items as $i => $item) {
            $label   = $item->variant_label ? " ({$item->variant_label})" : '';
            $lines[] = ($i + 1) . ". {$item->product_name}{$label}";
            $lines[] = "   {$item->quantity} x " . $money($item->price) . ' = ' . $money($item->price * $item->quantity);

            // Link to the exact product (and variant) so staff can open it straight away.
            if ($item->product?->slug) {
                $lines[] = '   Link: ' . route('frontend.products.show', array_filter([
                    'slug'    => $item->product->slug,
                    'variant' => $item->variant_id,
                ]));
            }
        }

        $subtotal = $order->total - $order->shipping_cost + ($order->discount ?? 0);
        $lines[]  = '';
        $lines[]  = 'Subtotal: ' . $money($subtotal);
        $lines[]  = 'Shipping: ' . $money($order->shipping_cost);
        $lines[]  = '*Total: ' . $money($order->total) . '*';
        $lines[]  = '';
        $lines[]  = 'Name: ' . trim(($user?->first_name ?? '') . ' ' . ($user?->last_name ?? ''));
        if ($order->phone) {
            $lines[] = 'Phone: ' . $order->phone;
        }
        $place = trim(implode(', ', array_filter([$townName, $countyName])));
        if ($place !== '') {
            $lines[] = 'Deliver to: ' . $place;
        }
        if ($order->shipping_street_address) {
            $lines[] = 'Street Address: ' . $order->shipping_street_address;
        }
        if ($order->notes) {
            $lines[] = 'Notes: ' . $order->notes;
        }

        return \App\Models\Core\Setting::whatsappLink(implode("\n", $lines));
    }

    private function cartAvailabilityError(Cart $cart): ?string
    {
        if ($cart->items->contains(fn ($item) => $item->product?->is_backorder)) {
            return 'Remove preorder products from your cart before checking out.';
        }

        if ($cart->items->contains(fn ($item) => $item->product && ! $item->product->is_active)) {
            return 'Remove unavailable products from your cart before checking out.';
        }

        return null;
    }

    // ---------------
    // Show checkout form
    // ---------------
    public function index()
    {
        $cart = Cart::where('user_id', auth()->id())
            ->with([
                'items.product',
                'items.variant.variantAttributes.attribute',
                'items.variant.variantAttributes.attributeValue',
            ])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('frontend.cart')->with('error', 'Your cart is empty.');
        }

        if ($message = $this->cartAvailabilityError($cart)) {
            return redirect()->route('frontend.cart')->with('error', $message);
        }

        $items    = $cart->items;
        $subtotal = $items->sum(fn($item) => $item->price_at_time * $item->quantity);
        $counties = DB::table('su_counties')
        ->whereExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('su_towns')
                ->join('su_location_pricing', 'su_location_pricing.town_id', '=', 'su_towns.id')
                ->whereColumn('su_towns.county_id', 'su_counties.id');
        })
        ->orderBy('name')
        ->get();

        // ---------------
        // Prefill from the user's saved delivery address (su_user_profiles),
        // if they've set one. The profile stores a town_id; checkout needs the
        // matching su_location_pricing.id, so resolve it via the town.
        // ---------------
        $savedAddress = DB::table('su_user_profiles')
            ->where('user_id', auth()->id())
            ->first(['county_id', 'town_id']);

        $prefillCountyId   = $savedAddress?->county_id;
        $prefillLocationId = $savedAddress?->town_id
            ? DB::table('su_location_pricing')->where('town_id', $savedAddress->town_id)->value('id')
            : null;

        // ---------------
        // No saved address: default the shipping details to Nairobi, CBD.
        // Still fully editable - this only sets the initial selection.
        // ---------------
        if (! $prefillCountyId || ! $prefillLocationId) {
            [$defaultCountyId, $defaultLocationId] = $this->defaultShippingSelection();

            if (! $prefillCountyId && $defaultCountyId) {
                $prefillCountyId   = $defaultCountyId;
                $prefillLocationId = $defaultLocationId;
            }
        }

        $s = ShippingSetting::first();
        $shippingSettings = [
            'base_rate'               => (float) ($s?->base_rate               ?? 130),
            'weight_threshold'        => (float) ($s?->weight_threshold        ?? 0),
            'weight_rate'             => (float) ($s?->weight_rate             ?? 0),
            'volume_divisor'          => (float) ($s?->volume_divisor          ?? 5000),
            'volume_multiplier'       => (float) ($s?->volume_multiplier       ?? 0),
            'distance_rate'           => (float) ($s?->distance_rate           ?? 0),
            'free_shipping_threshold' => (float) ($s?->free_shipping_threshold ?? 0),
        ];

        $cartDimensions = $items->map(fn($item) => [
            'weight' => ((float) ($item->product?->weight ?? 0)) * $item->quantity,
            'volume' => ((float) ($item->product?->length ?? 0))
                * ((float) ($item->product?->width  ?? 0))
                * ((float) ($item->product?->height ?? 0))
                * $item->quantity,
        ])->values();

        $paymentMethods = PaymentMethod::active()->orderBy('id')->get();

        return view('frontend.checkout.index', compact(
            'items', 'subtotal', 'counties', 'shippingSettings', 'cartDimensions',
            'paymentMethods', 'prefillCountyId', 'prefillLocationId'
        ));
    }

    // ---------------
    // AJAX - fetch delivery locations
    // su_location_pricing has no county_id/location_name/distance columns of
    // its own - it's keyed by town_id, and the town belongs to a county - so
    // this joins through su_towns and aliases the columns back to what the
    // checkout JS expects.
    // ---------------
    public function locations(Request $request)
    {
        $request->validate(['county_id' => 'required|integer|exists:su_counties,id']);

        $locations = LocationPricing::query()
            ->join('su_towns', 'su_towns.id', '=', 'su_location_pricing.town_id')
            ->where('su_towns.county_id', $request->query('county_id'))
            ->orderBy('su_towns.name')
            ->get([
                'su_location_pricing.id',
                'su_towns.name as location_name',
                'su_location_pricing.price',
                'su_location_pricing.distance_km as distance',
                'su_location_pricing.estimated_delivery_days as estimated_delivery',
            ]);

        return response()->json($locations);
    }

    // ---------------
    // Validate shipping details and store in session
    // ---------------
    public function store(Request $request)
    {
        $request->validate([
            'county_id'   => 'required|integer|exists:su_counties,id',
            'location_id' => 'required|integer|exists:su_location_pricing,id',
            'shipping_street_address' => 'nullable|string|max:2000',
            'notes'       => 'nullable|string|max:500',
        ]);

        $cart = Cart::where('user_id', auth()->id())
            ->with(['items.product'])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('frontend.cart')->with('error', 'Your cart is empty.');
        }

        if ($message = $this->cartAvailabilityError($cart)) {
            return redirect()->route('frontend.cart')->with('error', $message);
        }

        // Ensure the selected delivery location belongs to the selected county.
        $locationMatchesCounty = DB::table('su_location_pricing as lp')
            ->join('su_towns as t', 't.id', '=', 'lp.town_id')
            ->where('lp.id', $request->location_id)
            ->where('t.county_id', $request->county_id)
            ->exists();

        if (! $locationMatchesCounty) {
            return back()->withInput()->withErrors([
                'location_id' => 'Please select a delivery location within the selected county.',
            ]);
        }

        $location     = LocationPricing::find($request->location_id);
        $items        = $cart->items;
        $subtotal     = $items->sum(fn($item) => $item->price_at_time * $item->quantity);
        $shippingCost = $this->calcShipping($items, $location, $subtotal);

        session(['checkout' => [
            'county_id'    => (int) $request->county_id,
            'location_id'  => (int) $request->location_id,
            'shipping_street_address' => trim((string) $request->input('shipping_street_address', '')) ?: null,
            'notes'        => $request->notes,
            'subtotal'     => $subtotal,
            'shipping'     => $shippingCost,
            'total'        => $subtotal + $shippingCost,
        ]]);

        return redirect()->route('frontend.checkout.payment');
    }

    // ---------------
    // Payment page - includes virtual wallet method
    // ---------------
    public function payment(Request $request)
    {
        $orderCode = $request->query('order');

        if ($orderCode) {
            $order = Order::where('order_code', $orderCode)
                ->where('user_id', auth()->id())
                ->with([
                    'items.product',
                    'items.variant.variantAttributes.attribute',
                    'items.variant.variantAttributes.attributeValue',
                ])
                ->firstOrFail();

            // ---------------
            // WhatsApp orders: keep the "Send order on WhatsApp" button on the
            // page after a refresh (the flashed link only lives for one request).
            // ---------------
            $isWhatsappOrder = PaymentTransaction::where('order_id', $order->id)
                ->whereHas('method', fn ($q) => $q->where('slug', 'whatsapp'))
                ->exists();

            $whatsappUrl = session('whatsapp_url')
                ?: ($isWhatsappOrder ? $this->whatsappOrderUrl($order) : null);

            return view('frontend.checkout.payment', [
                'mode'             => 'confirmation',
                'order'            => $order,
                'whatsappUrl'      => $whatsappUrl,
                'whatsappAutoOpen' => session()->has('whatsapp_url'),
            ]);
        }

        $checkout = session('checkout');
        if (! $checkout) {
            return redirect()->route('frontend.checkout')
                ->with('error', 'Your session expired. Please fill in your shipping details again.');
        }

        $cart = Cart::where('user_id', auth()->id())
            ->with([
                'items.product',
                'items.variant.variantAttributes.attribute',
                'items.variant.variantAttributes.attributeValue',
            ])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('frontend.cart')->with('error', 'Your cart is empty.');
        }

        if ($message = $this->cartAvailabilityError($cart)) {
            return redirect()->route('frontend.cart')->with('error', $message);
        }

        // ---------------
        // Only configured, active payment methods are offered. COD is limited
        // to Nairobi County, and manual Till is shown only when its details exist.
        // ---------------
        $countyName = DB::table('su_counties')->where('id', $checkout['county_id'])->value('name');
        $isNairobiCounty = strcasecmp(trim((string) $countyName), 'Nairobi') === 0;

        $paymentMethods = PaymentMethod::active()->orderBy('id')->get()
            ->reject(function ($method) use ($isNairobiCounty) {
                if ($method->slug === 'cash_on_delivery' && ! $isNairobiCounty) {
                    return true;
                }

                if ($method->slug === 'mpesa_till') {
                    $config = (array) ($method->config ?? []);
                    return trim((string) ($config['till_number'] ?? '')) === ''
                        || trim((string) ($config['till_name'] ?? '')) === '';
                }

                // Order on WhatsApp needs the admin-configured number to work.
                if ($method->slug === 'whatsapp' && ! \App\Models\Core\Setting::whatsappLink()) {
                    return true;
                }

                return false;
            })
            ->values();

        return view('frontend.checkout.payment', [
            'mode'           => 'payment',
            'items'          => $cart->items,
            'subtotal'       => $checkout['subtotal'],
            'shipping'       => $checkout['shipping'],
            'total'          => $checkout['total'],
            'shippingStreetAddress' => $checkout['shipping_street_address'],
            'paymentMethods' => $paymentMethods,
        ]);
    }

    // ---------------
    // Process payment - includes virtual wallet
    // ---------------
    public function processPayment(Request $request)
    {
        $paymentMethodId = $request->input('payment_method_id');

        $request->validate([
            'payment_method_id' => 'required|integer|exists:su_payment_methods,id',
            'phone'             => 'nullable|string|max:15',
        ]);

        $checkout = session('checkout');
        if (! $checkout) {
            return redirect()->route('frontend.checkout')
                ->with('error', 'Your session expired. Please restart checkout.');
        }

        $cart = Cart::where('user_id', auth()->id())
            ->with([
                'items.product',
                'items.variant.variantAttributes.attribute',
                'items.variant.variantAttributes.attributeValue',
            ])
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('frontend.cart')->with('error', 'Your cart is empty.');
        }

        if ($message = $this->cartAvailabilityError($cart)) {
            return redirect()->route('frontend.cart')->with('error', $message);
        }

        $paymentMethod = PaymentMethod::findOrFail($paymentMethodId);

        // Order on WhatsApp cannot work without the admin-configured number.
        if ($paymentMethod->slug === 'whatsapp' && ! \App\Models\Core\Setting::whatsappLink()) {
            return redirect()->route('frontend.checkout.payment')
                ->with('error', 'Ordering on WhatsApp is not available right now. Please choose another payment method.');
        }

        // Enforce the Nairobi-only COD rule on the server, regardless of UI state.
        $countyName = DB::table('su_counties')->where('id', $checkout['county_id'])->value('name');
        if ($paymentMethod->slug === 'cash_on_delivery'
            && strcasecmp(trim((string) $countyName), 'Nairobi') !== 0) {
            return redirect()->route('frontend.checkout.payment')
                ->with('error', 'Pay on Delivery is only available for deliveries within Nairobi County. Please choose another payment method.');
        }

        // Do not allow a mismatched or stale county/location pair into an order.
        $locationMatchesCounty = DB::table('su_location_pricing as lp')
            ->join('su_towns as t', 't.id', '=', 'lp.town_id')
            ->where('lp.id', $checkout['location_id'])
            ->where('t.county_id', $checkout['county_id'])
            ->exists();
        if (! $locationMatchesCounty) {
            return redirect()->route('frontend.checkout')
                ->with('error', 'Your delivery location is no longer valid. Please select your county and location again.');
        }

        if ($paymentMethod->slug === 'mpesa_till') {
            $request->validate([
                'mpesa_receipt_code' => 'nullable|string|max:64|unique:su_payments,reference',
            ]);

            $tillConfig = (array) ($paymentMethod->config ?? []);
            if (trim((string) ($tillConfig['till_number'] ?? '')) === ''
                || trim((string) ($tillConfig['till_name'] ?? '')) === '') {
                return redirect()->route('frontend.checkout.payment')
                    ->with('error', 'M-Pesa Till payment is not fully configured. Please choose another payment method.');
            }
        }

        if ($paymentMethod->slug === 'mpesa') {
            $request->validate(['phone' => 'required|string|max:15']);
        }

        $location      = LocationPricing::find($checkout['location_id']);
        $items         = $cart->items;
        $subtotal      = $items->sum(fn($item) => $item->price_at_time * $item->quantity);
        $shippingCost  = $this->calcShipping($items, $location, $subtotal);

        $grossTotal = $subtotal + $shippingCost;

        $loyaltyDiscount = 0.0;
        $orderTotal      = $grossTotal;
        $orderCode       = $this->generateOrderCode();

        $order = Order::create([
            'user_id'              => auth()->id(),
            'order_code'           => $orderCode,
            'status'               => 'pending',
            'payment_status'       => 'pending',
            'shipping_status'      => 'pending',
            'total'                => $orderTotal,
            'shipping_cost'        => $shippingCost,
            'discount'             => $loyaltyDiscount,
            'shipping_county_id'   => $checkout['county_id'],
            'shipping_town_id' => $location?->town_id,
            'shipping_street_address' => $checkout['shipping_street_address'],
            'notes'                => $checkout['notes'],
            'currency'             => 'KES',
            'stock_deducted'       => 0,
            'customer_confirmed'   => false,
            'admin_confirmed'      => false,
            'phone'                => $request->phone ?? auth()->user()->phone,
        ]);

        \App\Models\Manage\Ecommerce\OrderStatusHistory::record(
            $order->id, 'status:pending', 'Order placed', auth()->id()
        );

        foreach ($items as $cartItem) {
            $variantLabel = $cartItem->variant?->storefront_variant_label;

            OrderItem::create([
                'order_id'      => $order->id,
                'product_id'    => $cartItem->product_id,
                'variant_id'    => $cartItem->variant_id,
                'variant_label' => $variantLabel === null ? null : mb_substr($variantLabel, 0, 255),
                'product_name'  => $cartItem->product?->name ?? 'Unknown Product',
                'quantity'      => $cartItem->quantity,
                'price'         => $cartItem->price_at_time,
            ]);
        }

        $cart->items()->delete();
        session()->forget('checkout');

        AbandonedCart::where('user_id', auth()->id())->delete();
        AbandonedCartLog::where('user_id', auth()->id())->delete();

        // Order placement email to the customer
        $orderEmailService = app(OrderEmailService::class);
        $order->loadMissing(['user', 'items']);

        try {
            $orderEmailService->sendNewOrderToClient($order);
        } catch (\Throwable $e) {
            Log::warning('Customer order placement email failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }

        // Admin email and dashboard notification are handled independently.
        try {
            $orderEmailService->sendNewOrderToAdmins($order);
        } catch (\Throwable $e) {
            Log::warning('Admin order placement notification failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }

        // ---------------
        // Manual M-Pesa Till payment: store the customer's receipt for admin verification.
        // The order remains pending and stock is not deducted until an admin confirms payment.
        // ---------------
        if ($paymentMethod && $paymentMethod->slug === 'mpesa_till') {
            PaymentTransaction::create([
                'user_id'   => auth()->id(),
                'order_id'  => $order->id,
                'amount'    => $orderTotal,
                'method_id' => $paymentMethod->id,
                'status'    => 'pending',
                'reference' => $request->filled('mpesa_receipt_code')
                    ? strtoupper(trim($request->mpesa_receipt_code))
                    : null,
            ]);

            \App\Models\Manage\Ecommerce\OrderStatusHistory::record(
                $order->id, 'status:pending', $request->filled('mpesa_receipt_code')
                    ? 'M-Pesa Till receipt submitted for verification'
                    : 'M-Pesa Till payment awaiting receipt details and verification'
            );

            return redirect()->route('frontend.checkout.payment', ['order' => $orderCode])
                ->with('success', 'Your M-Pesa receipt has been submitted. Your order will be processed after payment is verified.');
        }

        // ---------------
        // Mpesa STK Push handling
        // ---------------
        if ($paymentMethod && $paymentMethod->slug === 'mpesa') {
            try {
                $mpesaService  = app(MpesaService::class);
                $mpesaResponse = $mpesaService->initiateStkPush(
                    $request->phone,
                    $orderTotal,
                    $orderCode,
                    $order->id
                );

                $checkoutRequestId = $mpesaResponse['CheckoutRequestID'] ?? null;

                PaymentTransaction::create([
                    'user_id'   => auth()->id(),
                    'order_id'  => $order->id,
                    'amount'    => $orderTotal,
                    'method_id' => $paymentMethod->id,
                    'status'    => 'pending',
                    'reference' => $checkoutRequestId,
                ]);

                $order->update(['mpesa_checkout_request_id' => $checkoutRequestId]);

                if ($request->wantsJson()) {
                    return response()->json([
                        'success'    => true,
                        'order_code' => $orderCode,
                        'cid'        => $checkoutRequestId,
                    ]);
                }

                return redirect()->route('frontend.checkout.mpesa.polling', [
                    'order' => $orderCode,
                    'cid'   => $checkoutRequestId,
                ]);
            } catch (\Exception $e) {
                Log::error('Mpesa STK push failed at checkout', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage(),
                    ], 500);
                }

                return redirect()->route('client.orders.index')
                    ->with('error', 'Your order was placed but M-Pesa could not be initiated: ' . $e->getMessage() . ' Please contact support or try again.');
            }
        }

// ---------------
        // Paystack handling - hosted checkout redirect
        // ---------------
        if ($paymentMethod && $paymentMethod->slug === 'paystack') {
            $email = trim((string) $request->input('payment_input')) ?: auth()->user()->email;

            try {
                $paystack  = app(PaystackService::class);
                $reference = 'PSK-' . $order->id . '-' . strtoupper(substr(uniqid(), -6));

                $init = $paystack->initializeTransaction(
                    $email,
                    (float) $orderTotal,
                    $reference,
                    route('frontend.checkout.paystack.callback'),
                    ['order_id' => $order->id, 'order_code' => $orderCode]
                );

                PaymentTransaction::create([
                    'user_id'   => auth()->id(),
                    'order_id'  => $order->id,
                    'amount'    => $orderTotal,
                    'method_id' => $paymentMethod->id,
                    'status'    => 'pending',
                    'reference' => $init['reference'],
                ]);

                $order->update(['paystack_reference' => $init['reference']]);

                return redirect()->away($init['authorization_url']);
            } catch (\Exception $e) {
                Log::error('Paystack initialization failed at checkout', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);

                return redirect()->route('client.orders.index')
                    ->with('error', 'Your order was placed but Paystack could not be initiated: ' . $e->getMessage() . ' Please contact support or try again.');
            }
        }

        // ---------------
        // Pesapal handling - hosted checkout redirect
        // ---------------
        if ($paymentMethod && $paymentMethod->slug === 'pesapal') {
            $email = trim((string) $request->input('payment_input')) ?: auth()->user()->email;

            try {
                $pesapal   = app(PesapalService::class);
                $reference = 'PSP-' . $order->id . '-' . strtoupper(substr(uniqid(), -6));

                $submission = $pesapal->submitOrder(
                    $reference,
                    (float) $orderTotal,
                    'Order ' . $orderCode,
                    route('frontend.checkout.pesapal.callback'),
                    $email,
                    $order->phone,
                    auth()->user()->first_name,
                    auth()->user()->last_name
                );

                PendingPesapal::create([
                    'order_tracking_id'  => $submission['order_tracking_id'],
                    'merchant_reference' => $reference,
                    'phone'              => $order->phone,
                    'amount'             => $orderTotal,
                    'currency'           => 'KES',
                    'user_id'            => auth()->id(),
                    'order_id'           => $order->id,
                    'status'             => 'pending',
                    'created_at'         => now(),
                ]);

                PaymentTransaction::create([
                    'user_id'   => auth()->id(),
                    'order_id'  => $order->id,
                    'amount'    => $orderTotal,
                    'method_id' => $paymentMethod->id,
                    'status'    => 'pending',
                    'reference' => $submission['order_tracking_id'],
                ]);

                $order->update(['pesapal_tracking_id' => $submission['order_tracking_id']]);

                return redirect()->away($submission['redirect_url']);
            } catch (\Exception $e) {
                Log::error('Pesapal initialization failed at checkout', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);

                return redirect()->route('client.orders.index')
                    ->with('error', 'Your order was placed but Pesapal could not be initiated: ' . $e->getMessage() . ' Please contact support or try again.');
            }
        }

        // ---------------
        // Order on WhatsApp - the order is saved as pending, then the customer
        // is sent to WhatsApp with the order details pre-filled for the
        // configured number. Staff confirm and arrange payment there.
        // ---------------
        if ($paymentMethod && $paymentMethod->slug === 'whatsapp') {
            PaymentTransaction::create([
                'user_id'   => auth()->id(),
                'order_id'  => $order->id,
                'amount'    => $orderTotal,
                'method_id' => $paymentMethod->id,
                'status'    => 'pending',
                'reference' => 'WA-' . $order->id,
            ]);

            \App\Models\Manage\Ecommerce\OrderStatusHistory::record(
                $order->id, 'status:pending', 'Order sent via WhatsApp'
            );

            $whatsappUrl = $this->whatsappOrderUrl($order);

            if ($request->wantsJson()) {
                return response()->json([
                    'success'      => true,
                    'order_code'   => $orderCode,
                    'whatsapp_url' => $whatsappUrl,
                ]);
            }

            return redirect()->route('frontend.checkout.payment', ['order' => $orderCode])
                ->with('success', $whatsappUrl
                    ? 'Your order has been placed! Send it to us on WhatsApp to confirm it.'
                    : 'Your order has been placed! We will contact you shortly to confirm it.')
                ->with('whatsapp_url', $whatsappUrl);
        }

        // ---------------
        // Cash on delivery - reserve stock immediately
        // ---------------
        if ($paymentMethod && $paymentMethod->slug === 'cash_on_delivery') {
            PaymentTransaction::create([
                'user_id'   => auth()->id(),
                'order_id'  => $order->id,
                'amount'    => $orderTotal,
                'method_id' => $paymentMethod->id,
                'status'    => 'pending',
                'reference' => 'COD-' . $order->id,
            ]);

            $order->update(['status' => 'processing']);

            app(\App\Services\StockService::class)->deductForOrder($order);
            \App\Models\Manage\Ecommerce\OrderStatusHistory::record(
                $order->id, 'status:processing', 'Cash on delivery order confirmed'
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success'    => true,
                    'order_code' => $orderCode,
                ]);
            }

            return redirect()->route('frontend.checkout.payment', ['order' => $orderCode])
                ->with('success', 'Your order has been placed! You will pay in cash on delivery.');
        }

        // ---------------
        // All other real payment methods (fallback)
        // ---------------
        PaymentTransaction::create([
            'user_id'   => auth()->id(),
            'order_id'  => $order->id,
            'amount'    => $orderTotal,
            'method_id' => $paymentMethod->id,
            'status'    => 'pending',
            'reference' => null,
        ]);

        return redirect()->route('frontend.checkout.payment', ['order' => $orderCode])
            ->with('success', 'Your order has been placed successfully!');
    }
}
