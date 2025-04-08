<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmed;
use App\Mail\OrderFailed;
use App\Models\Coupon;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use App\Http\Requests\StoreOrderRequest;
use App\Mail\OrderStatusUpdated;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\UserAddress;
use Mollie\Laravel\Facades\Mollie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    use ApiResponseTrait;
    public function verifyCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string|exists:coupons,code',
            'cart_total' => 'required|numeric|min:0',
        ]);

        $coupon = Coupon::where('code', $request->code)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->first();

        if (!$coupon) {
            return $this->errorResponse('coupon_invalid', 'coupons', 400);
        }


        $discountAmount = 0;

        if ($coupon->discount_type === 'percentage') {
            $discountAmount = ($request->cart_total * $coupon->discount_value) / 100;
        } elseif ($coupon->discount_type === 'amount') {

            $discountAmount = min($coupon->discount_value, $request->cart_total);
        }

        $newTotal = max(0, $request->cart_total - $discountAmount);

        return $this->successResponse([
            'original_price' => $request->cart_total,
            'discount_amount' => $discountAmount,
            'price_after_discount' => $newTotal,
            'coupon_id' => $coupon->id,
        ], 'coupons', 'coupon_verified_successfully');
    }

    public function store(StoreOrderRequest $request)
    {
        DB::beginTransaction();

        try {
            $user = Auth::guard('api')->user();
            $address = UserAddress::where('id', $request->address_id)->first();
            $orderData = $request->validated();
            $cartTotal = 0;

            foreach ($orderData['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $attributeValues = !empty($item['product_value_ids'])
                    ? ProductAttributeValue::whereIn('id', $item['product_value_ids'])->get()
                    : collect();


                $price = $product->price_after_discount + $attributeValues->sum('price');

                $cartTotal += $price * $item['quantity'];
            }


            $discountAmount = 0;
            if (!empty($orderData['coupon_id'])) {
                $coupon = Coupon::where('id', $orderData['coupon_id'])
                    ->where('is_active', true)
                    ->whereDate('start_date', '<=', now())
                    ->whereDate('end_date', '>=', now())
                    ->first();

                if ($coupon) {
                    $discountAmount = $coupon->discount_type === 'percentage'
                        ? ($cartTotal * $coupon->discount_value) / 100
                        : min($coupon->discount_value, $cartTotal);
                }
            }

            $finalTotal = max(0, $cartTotal - $discountAmount);


            $order = Order::create([
                'user_id' => $user->id,
                'address_id' => $orderData['address_id'],
                'coupon_id' => $orderData['coupon_id'] ?? null,
                'total_price' => $cartTotal,
                'discount_amount' => $discountAmount,
                'final_price' => $finalTotal,
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            foreach ($orderData['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $attributeValues = !empty($item['product_value_ids'])
                    ? ProductAttributeValue::whereIn('id', $item['product_value_ids'])->get()
                    : collect();


                $price = $product->price_after_discount + $attributeValues->sum('price');


                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $price,
                ]);


                if ($attributeValues->isNotEmpty()) {
                    $orderItem->productValues()->attach($attributeValues->pluck('id')->toArray()); // ✅ FIX: Use attach() instead of sync()
                }
            }



            // $payment = Mollie::api()->payments->create([
            //     "amount" => [
            //         "currency" => "EUR",
            //         "value" => number_format($finalTotal, 2, '.', ''),
            //     ],
            //     "description" => "Order #{$order->id}",
            //     "redirectUrl" => "https://phpstack-1239567-5311521.cloudwaysapps.com/#/orders/$order->id",
            //     "webhookUrl" => url("/api/payment/success"),
            //     "metadata" => [
            //         "order_id" => $order->id,
            //     ],
            // ]);
            $payment = Mollie::api()->payments->create([

                "amount" => [
                    "currency" => "EUR",
                    "value" => number_format($finalTotal, 2, '.', ''),
                ],
                "description" => "Order #{$order->id}",
                "redirectUrl" => "https://amigoshome.nl/#/orders/$order->id",
                "webhookUrl" => url("/api/payment/success"),
                "metadata" => [
                    "order_id" => $order->id,
                ],
                // "billingAddress" => [
                //     "givenName" => $user->first_name ?? 'John',
                //     "familyName" => $user->last_name ?? 'Doe',
                //     "email" => $user->email ?? 'test@example.com',
                //     "streetAndNumber" => $address->street . ' ' . $address->house_number,
                //     "city" => $address->city ?? '',
                //     "region" => $address->address_line ?? '',
                //     "postalCode" => $address->postal_code ?? '',
                //     "country" =>  'NL',
                // ],
                "locale" => "nl_NL",
                "lines" => [
                    [
                        "type" => "physical",
                        "sku" => "order-{$order->id}",
                        "quantity" => 1,
                        "unitPrice" => [
                            "currency" => "EUR",
                            "value" => number_format($finalTotal, 2, '.', ''),
                        ],
                        "totalAmount" => [
                            "currency" => "EUR",
                            "value" => number_format($finalTotal, 2, '.', ''),
                        ],
                        "vatRate" => "0.00",
                        "vatAmount" => [
                            "currency" => "EUR",
                            "value" => "0.00",
                        ],
                        "description" => "Order #{$order->id} from Amigos Home"
                    ]
                ]
            ]);



            $order->update(['payment_id' => $payment->id]);

            DB::commit();

            return $this->successResponse([
                'order_id' => $order->id,
                'payment_url' => $payment->getCheckoutUrl(),
            ], 'orders', 'order_created_successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse(
                'transaction_failed',
                'orders',
                500,
                ['errors' => $e->getMessage()]
            );
        }
    }

    public function paymentSuccess(Request $request)
    {
        $paymentId = $request->input('id');
        $payment = Mollie::api()->payments->get($paymentId);

        if (!$payment) {
            return $this->errorResponse('orders', 'payment_not_found', 404);
        }

        $order = Order::where('payment_id', $payment->id)->first();
        if (!$order) {
            return $this->errorResponse('orders', 'order_not_found', 404);
        }

        $statusUpdated = false;

        if ($payment->isPaid()) {
            $order->update([
                'order_status' => 'processing',
                'payment_status' => 'paid',
            ]);
            foreach ($order->items as $item) {
                $item->product->decrement('quantity', $item->quantity);
            }
            $this->createOrderNotification($order, 'Order Processing', "Your order #{$order->id} is now being processed.");
            Mail::to($order->user->email)->send(new OrderConfirmed($order));
            $statusUpdated = true;
        } elseif ($payment->isCanceled() || $payment->isExpired() || $payment->isFailed()) {
            $order->update([
                'order_status' => 'canceled',
                'payment_status' => 'failed',
            ]);
            $this->createOrderNotification($order, 'Order Canceled', "Your order #{$order->id} has been canceled.");
            Mail::to($order->user->email)->send(new OrderFailed($order, 'failed'));
            $statusUpdated = true;
        } elseif ($payment->refunds()->count() > 0) {
            $order->update([
                'order_status' => 'canceled',
                'payment_status' => 'refunded',
            ]);
            $this->createOrderNotification($order, 'Order Refunded', "Your order #{$order->id} has been refunded.");
            Mail::to($order->user->email)->send(new OrderFailed($order, 'refunded'));
            $statusUpdated = true;
        }

        if (!$statusUpdated) {
            return $this->errorResponse('orders', 'payment_status_not_changed', 400);
        }

        return $this->successResponse([
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
        ], 'orders', 'payment_status_updated_successfully');
    }

    private function createOrderNotification(Order $order, string $title, string $message)
    {
        Notification::create([
            'user_id' => $order->user_id,
            'title' => $title,
            'message' => $message,
            'type' => 'order',
        ]);
    }

    public function index(Request $request)
    {
        $query = Order::with([
            'user:id,name,email',
            'address',
            'coupon',
            'items.product:id,title,price',

        ])
            ->orderBy('created_at', 'desc');


        if ($request->has('id')) {
            $order = $query->find($request->id);

            if (!$order) {
                return $this->errorResponse('order_not_found', 'orders', 404);
            }

            return $this->successResponse([
                'order' => $this->formatOrderResponse($order)
            ], 'orders', 'order_retrieved_successfully');
        }

        $query->where(function ($q) {
            $q->where('order_status', 'completed')
                ->orWhere('payment_status', 'paid');
        });

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $orders = $query->paginate($request->get('per_page', 10));

        return $this->successResponse([
            'orders' => $orders->map(fn($order) => $this->formatOrderResponse($order))
        ], 'orders', 'completed_orders_retrieved_successfully');
    }

    private function formatOrderResponse($order)
    {
        return [
            'id' => $order->id,
            'user' =>  $order->user ? [
                'id' => $order->user->id,
                'name' => $order->user->name,
                'email' => $order->user->email,
            ] : null,
            'address' => $order->address ? [
                'country' => $order->address->country,
                'city' => $order->address->city,
                'street' => $order->address->street,
                'postal_code' => $order->address->postal_code,
                'address_line' => $order->address->address_line,
            ] : null,
            'coupon' =>  $order->coupon ? [
                'code' => $order->coupon->code,
                'discount_type' => $order->coupon->discount_type,
                'discount_value' => $order->coupon->discount_value,
            ] : null,
            'total_price' => $order->total_price,
            'discount_amount' => $order->discount_amount,
            'final_price' => $order->final_price,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'created_at' => $order->created_at,
            'items' => $order->items->map(function ($item) {
                $attributeValues = DB::table('order_item_values')
                    ->where('order_item_id', $item->id)
                    ->pluck('product_value_id');

                $attributeDetails = ProductAttributeValue::whereIn('id', $attributeValues)
                    ->with('attribute:id,name_en,name_nl')
                    ->get();

                return [
                    'product' => $item->product ? [

                        'id' => $item->product->id,
                        'title' => $item->product->title,
                        'price' => $item->product->price,
                    ] : null,
                    'attributes' => $attributeDetails->map(function ($value) {
                        return [
                            'id' => $value?->id,
                            'attribute_name_en' => optional($value->attribute)->name_en,
                            'attribute_name_nl' => optional($value->attribute)->name_nl,
                            'text' => $value->text_value,
                            'image' => $value->image_path ? asset('storage/' . $value->image_path) : null,
                            'price' => $value->price,
                        ];
                    }),
                    'quantity' => $item->quantity,
                ];
            }),
        ];
    }

    public function myOrders(Request $request)
    {
        $user = Auth::guard('api')->user();

        if (!$user) {
            return $this->errorResponse('user_not_authenticated', 'orders', 401);
        }

        $query = Order::with([
            'items.product:id,title,price',
            'coupon'
        ])->where('user_id', $user->id);


        if ($request->has('id')) {
            $order = $query->find($request->id);

            if (!$order) {
                return $this->errorResponse('order_not_found', 'orders', 404);
            }

            return $this->successResponse([
                'order' => $this->formatOrderResponse($order)
            ], 'orders', 'order_retrieved_successfully');
        }

        if ($request->has('status')) {
            $query->where('order_status', $request->status);
        }

        $orders = $query->paginate($request->get('per_page', 10));

        return $this->successResponse([
            'orders' => $orders->map(fn($order) => $this->formatOrderResponse($order))
        ], 'orders', 'user_orders_retrieved_successfully');
    }

    public function updateStatus(Request $request, Order $order)
    {

        $request->validate([
            'status' => 'required|in:pending,processing,shipped,completed,canceled',
            'shipped_at' => 'nullable|string|in:08:00 - 12:00,12:00 - 16:00,16:00 - 20:00'
        ]);
        $newStatus = $request->status;
        $currentStatus = $order->order_status;
        $transitions = [
            'pending' => ['processing', 'canceled'],
            'processing' => ['shipped', 'canceled'],
            'shipped' => ['completed'],
        ];
        if (!isset($transitions[$currentStatus]) || !in_array($newStatus, $transitions[$currentStatus])) {

            return $this->errorResponse('orders', 'invalid_status_transition', 422);
        }

        $updateData = [
            'order_status' => $newStatus,
        ];
        if ($newStatus === 'shipped') {
            if (!$request->filled('shipped_at')) {
                return $this->errorResponse('orders', 'shipped_at_required', 422);
            }
            $updateData['shipped_at'] = $request->shipped_at;
        }
        $order->update($updateData);



        Notification::create([
            'user_id' => $order->user_id,
            'title' => 'Order Status Update',
            'message' => __('orders.order_status_updated', ['id' => $order->id, 'status' => $newStatus]),
            'type' => 'order',
        ]);

        Mail::to($order->user->email)->send(new OrderStatusUpdated($order, $newStatus));
        return $this->successResponse([
            'order_id' => $order->id,
            'new_status' => $newStatus,
        ], 'orders', 'order_status_updated');
    }
}
