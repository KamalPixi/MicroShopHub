<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CustomerOrderService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function dashboard()
    {
        return view('store.customer.dashboard');
    }

    public function showOrder(Request $request, Order $order, CustomerOrderService $orderService)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        return view('store.customer.order-show', $orderService->getOrderDetails($order));
    }
}