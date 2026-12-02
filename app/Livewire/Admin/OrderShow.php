<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\OrderEmailLog;
use App\Models\Setting;
use App\Services\SendcloudService;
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
    public string $paymentStatusSelection = '';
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
        ])->findOrFail($id);

        if ($this->order->user_id) {
            $this->customerOrderCount = Order::where('user_id', $this->order->user_id)->count();
            $this->customerTotalSpend = (float) Order::where('user_id', $this->order->user_id)->sum('total');
        }

        $this->paymentStatusSelection = (string) ($this->order->payment_status ?? 'pending');

        $sendcloudService = app(SendcloudService::class);
        $this->sendcloudEnabled = $sendcloudService->isEnabled();
        $this->sendcloudMode = $sendcloudService->getConfig()['mode'];
    }

    public function updateStatus(string $status): void
    {
        if (! in_array($status, ['pending', 'processing', 'delivered', 'cancelled'], true)) {
            return;
        }

        $this->order->update([
            'status' => $status,
        ]);

        $this->order->refresh();
        session()->flash('message', 'Order status updated.');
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

        $this->order->update([
            'status' => $this->statusSelection,
        ]);

        if ($this->notifyCustomer) {
            $subject = "Order #{$this->order->order_number} status updated";
            $message = "Hello,\n\nYour order status is now: ".ucfirst($this->statusSelection).".\n\nThank you.";
            $this->sendCustomerEmailInternal($subject, $message);
        }

        $this->order->refresh();
        $this->statusSelection = '';
        $this->notifyCustomer = false;
        session()->flash('message', 'Order action saved.');
    }

    public function updatePaymentStatus(): void
    {
        if (! in_array($this->paymentStatusSelection, ['pending', 'pending_verification', 'paid', 'failed', 'refunded'], true)) {
            $this->addError('paymentStatusSelection', 'Invalid payment status selected.');
            return;
        }

        $this->order->update([
            'payment_status' => $this->paymentStatusSelection,
        ]);

        $this->order->refresh();
        $this->paymentStatusSelection = (string) ($this->order->payment_status ?? 'pending');
        session()->flash('message', 'Payment status updated.');
    }

    public function approveOfflinePayment(int $paymentId): void
    {
        $payment = $this->order->offlinePayments()->where('id', $paymentId)->first();
        if (! $payment) {
            return;
        }

        $payment->update([
            'status' => 'approved',
            'reviewed_by' => auth('admin')->id(),
            'reviewed_at' => now(),
        ]);

        $this->order->update([
            'payment_status' => 'paid',
        ]);

        $this->order->refresh();
        session()->flash('message', 'Offline payment approved.');
    }

    public function rejectOfflinePayment(int $paymentId): void
    {
        $payment = $this->order->offlinePayments()->where('id', $paymentId)->first();
        if (! $payment) {
            return;
        }

        $payment->update([
            'status' => 'rejected',
            'reviewed_by' => auth('admin')->id(),
            'reviewed_at' => now(),
        ]);

        $this->order->refresh();
        session()->flash('message', 'Offline payment rejected.');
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
