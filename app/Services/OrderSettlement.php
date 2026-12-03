<?php

namespace App\Services;

use App\Jobs\SendAdminOrderNotification;
use App\Models\Order;
use App\Models\Setting;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderSettlement
{
    public const ONLINE_METHODS = ['stripe', 'sslcommerz', 'portpos', 'bkash'];

    public function __construct(private CheckoutInventory $inventory) {}

    public function settle(
        int $orderId,
        string $method,
        int $cents,
        string $currency,
        ?string $providerReference = null,
        ?CarbonInterface $receivedAt = null,
    ): bool {
        return DB::transaction(function () use ($orderId, $method, $cents, $currency, $providerReference, $receivedAt) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $payment = $order->payment()->first();
            $online = in_array($method, self::ONLINE_METHODS, true);

            if ($order->payment_method !== $method || $order->currency_code !== strtoupper($currency)
                || Money::cents($order->total) !== $cents || ($online && $cents > 0 && ! $providerReference)) {
                return false;
            }

            if ($payment && in_array($payment->status, ['paid', 'partially_refunded', 'refunded'], true)) {
                return $payment->transaction_id === $providerReference;
            }

            if ($order->status === 'cancelled' || ($payment && $payment->status !== 'pending')
                || ($online && $cents > 0 && $payment?->method !== $method)) {
                return false;
            }

            $payment = $order->payment()->updateOrCreate([], [
                'method' => $method,
                'amount' => $order->total,
                'currency_code' => $order->currency_code,
                'status' => 'paid',
                'transaction_id' => $providerReference,
            ]);

            if ($cents > 0) {
                $date = $receivedAt ?? now();
                $order->transactions()->make([
                    'payment_id' => $payment->id,
                    'type' => 'credit',
                    'reference' => 'receipt',
                    'amount' => $payment->amount,
                ])->forceFill(['created_at' => $date])->save();
            }

            $order->update([
                'payment_status' => 'paid',
                'status' => $order->status === 'pending' ? 'processing' : $order->status,
            ]);

            if ($online && $cents > 0 && Setting::whereIn('key', ['admin_notify_email_enabled', 'admin_notify_telegram_enabled'])
                ->pluck('value')->contains(fn ($enabled) => filter_var($enabled, FILTER_VALIDATE_BOOLEAN))) {
                SendAdminOrderNotification::dispatch($order->id)->afterCommit();
            }

            return true;
        }, 3);
    }

    public function refund(int $orderId, int $cents, string $reference, ?CarbonInterface $refundedAt = null): bool
    {
        return DB::transaction(function () use ($orderId, $cents, $reference, $refundedAt) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $payment = $order->payment()->first();

            if (! $payment || ! in_array($payment->status, ['paid', 'partially_refunded', 'refunded'], true)
                || $cents <= 0 || trim($reference) === '') {
                return false;
            }

            $refunds = $order->transactions()->where('type', 'debit');
            $previous = (clone $refunds)->where('reference', $reference)->first();
            if ($previous) {
                return Money::cents($previous->amount) === $cents;
            }

            $remaining = Money::cents($payment->amount) - Money::cents($refunds->sum('amount'));
            if ($cents > $remaining) {
                return false;
            }

            $date = $refundedAt ?? now();
            $credit = $order->transactions()->where('type', 'credit')->firstOrFail();
            if ($date->lt($credit->created_at->copy()->startOfDay())) {
                return false;
            }

            $order->transactions()->make([
                'payment_id' => $payment->id,
                'type' => 'debit',
                'amount' => Money::decimal($cents),
                'reference' => $reference,
            ])->forceFill(['created_at' => $date])->save();
            $status = $cents === $remaining ? 'refunded' : 'partially_refunded';
            $payment->update(['status' => $status]);
            $order->update(['payment_status' => $status]);

            return true;
        }, 3);
    }

    public function cancel(int $orderId, bool $gatewayClosed = false, string $reason = 'cancelled'): bool
    {
        return DB::transaction(function () use ($orderId, $gatewayClosed, $reason) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            if ($order->status === 'cancelled') {
                return false;
            }

            $payment = $order->payment()->first();
            if ($order->status === 'delivered' || (in_array($order->payment_status, ['paid', 'partially_refunded'], true) && Money::cents($order->total) > 0)) {
                throw ValidationException::withMessages(['statusSelection' => 'Record the refund before cancelling a paid order. Delivered orders cannot be cancelled here.']);
            }

            if ($payment?->checkout_reference && $payment->status === 'pending' && ! $gatewayClosed) {
                throw ValidationException::withMessages(['statusSelection' => 'Confirm at the gateway that the payment can no longer complete before cancelling.']);
            }

            $this->inventory->release($order);
            if ($payment?->status === 'pending') {
                $payment->update(['status' => $reason]);
            }
            $order->update([
                'status' => 'cancelled',
                'payment_status' => $order->payment_status === 'refunded' ? 'refunded' : $reason,
            ]);

            return true;
        }, 3);
    }

    public function expireUnpaid(int $orderId, string $method, string $reason = 'expired', bool $gatewayClosed = false): bool
    {
        return DB::transaction(function () use ($orderId, $method, $reason, $gatewayClosed) {
            $order = Order::lockForUpdate()->findOrFail($orderId);

            if ($order->payment_method !== $method || $order->payment_status !== 'pending'
                || ! in_array($order->status, ['pending', 'processing'], true)
                || (! $gatewayClosed && $order->payment()->whereNotNull('checkout_reference')->exists())) {
                return false;
            }

            return $this->cancel($orderId, $gatewayClosed, $reason);
        }, 3);
    }

    public function reviewOffline(int $orderId, int $proofId, ?int $adminId, bool $approve): bool
    {
        return DB::transaction(function () use ($orderId, $proofId, $adminId, $approve) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            $proof = $order->offlinePayments()->where('status', 'pending')->find($proofId);

            if (! $proof || $order->payment_status !== 'pending_verification' || $order->status === 'cancelled') {
                return false;
            }

            if ($approve && ! $this->settle($orderId, 'offline', Money::cents($proof->amount), $order->currency_code)) {
                return false;
            }

            $proof->update([
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);

            if (! $approve) {
                $order->update(['payment_status' => 'failed']);
            }

            return true;
        }, 3);
    }
}
