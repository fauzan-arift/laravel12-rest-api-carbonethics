<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::with('items.product')->paginate(15);

        return OrderResource::collection($orders)->response();
    }

    public function show(Order $order): JsonResponse
    {
        $order->load('items.product');

        return response()->json([
            'data' => new OrderResource($order),
        ]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $productIds = collect($validated['items'])->pluck('product_id');
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        foreach ($validated['items'] as $item) {
            $product = $products->get($item['product_id']);

            if (!$product || $product->status !== 'active') {
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => [
                        'items' => ["Product ID {$item['product_id']} is not available or inactive."],
                    ],
                ], 422);
            }
        }

        $order = DB::transaction(function () use ($validated, $products) {
            $order = Order::create([
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'status' => 'pending',
                'total_price' => 0,
            ]);

            $totalPrice = 0;

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);
                $price = $product->price;
                $subtotal = $price * $item['qty'];

                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'price' => $price,
                    'subtotal' => $subtotal,
                ]);

                $totalPrice += $subtotal;
            }

            $order->update(['total_price' => $totalPrice]);

            return $order;
        });

        $order->load('items.product');

        return response()->json([
            'data' => new OrderResource($order),
        ], 201);
    }
}
