<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAppInstalled;
use App\Models\Admin;
use App\Models\AdminRole;
use App\Models\Currency;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OfflinePaymentProofTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_payment_proof_requires_order_permission_and_belongs_to_the_order(): void
    {
        $this->withoutMiddleware(EnsureAppInstalled::class);
        $disk = Storage::fake('local');
        $path = 'offline-payments/proof.pdf';
        $disk->put($path, 'test receipt');

        Currency::create(['code' => 'BDT', 'name' => 'Taka', 'symbol' => 'Tk', 'exchange_rate' => 1]);
        $order = $this->createOrder('receipt-1');
        $payment = $order->offlinePayments()->create([
            'method_name' => 'Bank transfer',
            'amount' => 10,
            'attachment_path' => $path,
            'status' => 'pending',
        ]);
        $url = route('admin.orders.payment-proof', [$order, $payment->id]);

        $this->get($url)->assertRedirect();
        $role = AdminRole::create(['name' => 'Catalog only', 'slug' => 'catalog-only', 'permissions' => ['catalog.manage']]);
        $admin = Admin::create([
            'name' => 'Test admin',
            'email' => 'test-admin@example.test',
            'password' => 'test-password',
            'role_id' => $role->id,
        ]);
        $this->actingAs($admin, 'admin')->get($url)->assertRedirect(route('admin.profile'));

        $role->update(['permissions' => ['orders.manage']]);
        $this->actingAs($admin->fresh(), 'admin')->get($url)->assertDownload('proof.pdf');

        $otherOrder = $this->createOrder('receipt-2');
        $this->get(route('admin.orders.payment-proof', [$otherOrder, $payment->id]))->assertNotFound();
    }

    private function createOrder(string $number): Order
    {
        return Order::create([
            'order_number' => $number,
            'currency_code' => 'BDT',
            'payment_method' => 'offline',
            'subtotal' => 10,
            'total' => 10,
        ]);
    }
}
