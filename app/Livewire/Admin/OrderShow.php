<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\OrderEmailLog;
use App\Models\Setting;
use App\Services\SendcloudService;
use App\Services\OrderSettlement;
use App\Services\OrderLedger;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use App\Jobs\SendRawEmail;

class OrderShow extends Component
{
    public Order $order;
    public int $customerOrderCount = 0;
    public float $customerTotalSpend = 0.0;
    public string $emailSubject = '';
    public string $emailMessage = '';
    public string $statusSelection = '';
    public string $paymentDate = '';
    public string $refundDate = '';
    public string $refundAmount = '';
    public string $refundReference = '';
    public bool $gatewayClosed = false;
    public bool $notifyCustomer = false;
    public bool $sendcloudEnabled = false;
    public string $sendcloudMode = 'test';
    public string $sendcloudMethodOverride = '';

    public function mount(int $id): void
    {
        $this->order = Order::query()->with([
            'user',
            'items.product',
            'items.productVariation',
            'currency',
            'shippingMethod',
            'billingAddress',
            'shippingAddress',
            'discounts',
            'emailLogs',
            'offlinePayments',
            'payment',
            'transactions',
        ])->findOrFail($id);

        if ($this->order->user_id) {
            $this->customerOrderCount = Order::where('user_id', $this->order->user_id)->count();
            $this->customerTotalSpend = app(OrderLedger::class)->totals($this->order->currency_code, customerId: $this->order->user_id)['net'];
        }

        $this->paymentDate = today()->toDateString();
        $this->refundDate = today()->toDateString();

        $sendcloudService = app(SendcloudService::class);
        $this->sendcloudEnabled = $sendcloudService->isEnabled();
        $this->sendcloudMode = $sendcloudService->getConfig()['mode'];
    }

    public function updateStatus(string $status): void
    {
        $this->statusSelection = $status;
        $this->saveOrderAction();
    }

    public function saveOrderAction(): void
    {
        if (! $this->statusSelection) {
            $this->addError('statusSelection', 'Please select a status.');
            return;
        }

        if (! in_array($this->statusSelection, ['pending', 'processing', 'delivered', 'cancelled'], true)) {
            $this->addError('statusSelection', 'Invalid status selected.');
            return;
        }

        DB::transaction(function () {
            $order = Order::lockForUpdate()->findOrFail($this->order->id);
            if ($order->status === $this->statusSelection) {
                return;
            }

            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages(['statusSelection' => 'A cancelled order cannot be reopened.']);
            }

            if ($this->statusSelection === 'cancelled') {
                app(OrderSettlement::class)->cancel($order->id, $this->gatewayClosed);
                return;
            }

            $order->update(['status' => $this->statusSelection]);
        });

        if ($this->notifyCustomer) {
            $subject = "Order #{$this->order->order_number} status updated";
            $message = "Hello,\n\nYour order status is now: ".ucfirst($this->statusSelection).".\n\nThank you.";
            $this->sendCustomerEmailInternal($subject, $message);
        }

        $this->order->refresh();
        $this->statusSelection = '';
        $this->notifyCustomer = false;
        $this->gatewayClosed = false;
        session()->flash('message', 'Order action saved.');
    }

    public function recordManualPayment(OrderSettlement $settlement): void
    {
        $this->validate(['paymentDate' => 'required|date_format:Y-m-d|before_or_equal:today']);
        $order = $this->order->fresh();

        if (! in_array($order->payment_method, ['cod', 'pay_at_shop'], true)
            || $order->payment_status !== 'pending'
            || $this->paymentDate < $order->created_at->toDateString()
            || ! $settlement->settle($order->id, $order->payment_method, Money::cents($order->total),
                $order->currency_code, null, $this->accountingDate($this->paymentDate))) {
            $this->addError('paymentDate', 'This order cannot be recorded as paid for that date.');
            return;
        }

        $this->order->refresh();
        session()->flash('message', 'Payment recorded.');
    }

    public function recordRefund(OrderSettlement $settlement): void
    {
        $this->validate([
            'refundAmount' => ['required', 'numeric', 'regex:/^\d{1,10}(\.\d{1,2})?$/D', 'gt:0'],
            'refundReference' => 'required|string|max:128',
            'refundDate' => 'required|date_format:Y-m-d|before_or_equal:today',
        ]);

        if (! $settlement->refund($this->order->id, Money::cents($this->refundAmount),
            trim($this->refundReference), $this->accountingDate($this->refundDate))) {
            $this->addError('refundAmount', 'Check the remaining refundable amount, refund date, and reference.');
            return;
        }

        $this->order->refresh();
        $this->reset('refundAmount', 'refundReference');
        session()->flash('message', 'Refund recorded.');
    }

    public function approveOfflinePayment(int $paymentId, OrderSettlement $settlement): void
    {
        $this->reviewOfflinePayment($paymentId, $settlement, true);
    }

    public function rejectOfflinePayment(int $paymentId, OrderSettlement $settlement): void
    {
        $this->reviewOfflinePayment($paymentId, $settlement, false);
    }

    protected function reviewOfflinePayment(int $paymentId, OrderSettlement $settlement, bool $approve): void
    {
        if (! $settlement->reviewOffline($this->order->id, $paymentId, auth('admin')->id(), $approve)) {
            $this->addError('offlinePayment', 'This payment is no longer eligible for review or the amount does not match.');
            return;
        }

        $this->order->refresh();
        session()->flash('message', $approve ? 'Offline payment approved.' : 'Offline payment rejected.');
    }

    protected function accountingDate(string $date): CarbonImmutable
    {
        return $date === today()->toDateString() ? CarbonImmutable::now() : CarbonImmutable::parse($date)->startOfDay();
    }

    public function sendCustomerEmail(): void
    {
        $validated = $this->validate([
            'emailSubject' => 'required|string|max:150',
            'emailMessage' => 'required|string|max:2000',
        ]);

        $toEmail = $this->order->user?->email ?? $this->order->billingAddress?->email;
        if (! $toEmail) {
            $this->addError('emailSubject', 'Customer email is not available for this order.');
            return;
        }

        $this->sendCustomerEmailInternal($validated['emailSubject'], $validated['emailMessage']);

        $this->emailSubject = '';
        $this->emailMessage = '';
        session()->flash('message', 'Email sent to customer.');
    }

    protected function sendCustomerEmailInternal(string $subject, string $messageBody): void
    {
        $toEmail = $this->order->user?->email ?? $this->order->billingAddress?->email;
        if (! $toEmail) {
            return;
        }

        SendRawEmail::dispatch(
            $toEmail,
            $subject,
            $messageBody
        );

        OrderEmailLog::create([
            'order_id' => $this->order->id,
            'admin_id' => auth('admin')->id(),
            'to_email' => $toEmail,
            'subject' => $subject,
            'message' => $messageBody,
            'sent_at' => now(),
        ]);
    }

    public function createSendcloudParcel(SendcloudService $sendcloud): void
    {
        try {
            $methodOverride = trim($this->sendcloudMethodOverride) !== '' ? (int) $this->sendcloudMethodOverride : null;
            $sendcloud->createParcel($this->order, $methodOverride);
            $this->order->refresh();
            session()->flash('message', 'Sendcloud parcel created successfully.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function refreshSendcloudParcel(SendcloudService $sendcloud): void
    {
        try {
            $sendcloud->refreshParcel($this->order);
            $this->order->refresh();
            session()->flash('message', 'Sendcloud tracking status refreshed.');
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.admin.order-show');
    }
}
