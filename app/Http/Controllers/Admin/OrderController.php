<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index()
    {
        return view('admin.orders.orders');
    }

    public function show(Order $order)
    {
        return view('admin.orders.show', ['order' => $order]);
    }

    public function downloadPaymentProof(Order $order, int $payment): StreamedResponse
    {
        $path = $order->offlinePayments()->findOrFail($payment)->attachment_path;
        abort_unless(is_string($path) && preg_match('~\Aoffline-payments/[A-Za-z0-9._-]+\z~', $path), 404);

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            // Preserve access to proofs uploaded before private storage was enforced.
            $disk = Storage::disk('public');
        }
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, null, ['Cache-Control' => 'private, no-store']);
    }
}
