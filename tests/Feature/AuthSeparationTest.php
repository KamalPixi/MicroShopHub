<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAppInstalled;
use App\Livewire\Admin\Login as AdminLogin;
use App\Livewire\Store\Auth\Login as CustomerLogin;
use App\Models\Admin;
use App\Models\User;
use App\Services\CustomerAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class AuthSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_for_the_requested_area(): void
    {
        $this->withoutMiddleware(EnsureAppInstalled::class);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'))
            ->assertSessionMissing(CustomerAuthService::INTENDED_URL);
        $this->get(route('customer.dashboard', ['tab' => 'orders']))->assertRedirect(route('login'))
            ->assertSessionHas(CustomerAuthService::INTENDED_URL, '/dashboard?tab=orders');
        $this->get(route('admin.reports'))->assertRedirect(route('admin.login'))
            ->assertSessionHas(CustomerAuthService::INTENDED_URL, '/dashboard?tab=orders');
    }

    public function test_customer_login_uses_only_the_customer_account_and_destination(): void
    {
        [, $customer] = $this->accounts();
        $this->withSession([
            'url.intended' => route('admin.dashboard'),
            CustomerAuthService::INTENDED_URL => '/dashboard?tab=orders',
        ]);

        Livewire::test(CustomerLogin::class)
            ->set('email', $customer->email)
            ->set('password', 'customer-password')
            ->call('loginWithPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.dashboard', ['tab' => 'orders']));

        $this->assertAuthenticatedAs($customer, 'web');
        $this->assertGuest('admin');
        $this->withoutMiddleware(EnsureAppInstalled::class);
        $this->get(route('login'))->assertRedirect(route('customer.dashboard'));
        $this->get(route('admin.login'))->assertOk();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_login_uses_only_the_admin_account_and_destination(): void
    {
        [$admin, $customer] = $this->accounts();

        Livewire::test(AdminLogin::class)
            ->set('email', $admin->email)
            ->set('password', 'customer-password')
            ->call('login')
            ->assertHasErrors('email');
        $this->assertGuest('admin');

        Livewire::test(AdminLogin::class)
            ->set('email', $admin->email)
            ->set('password', 'admin-password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->withoutMiddleware(EnsureAppInstalled::class);
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('login'))->assertOk();
        $this->get(route('customer.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_logout_preserves_the_customer_login_and_cart(): void
    {
        [$admin, $customer] = $this->accounts();
        $this->withoutMiddleware(EnsureAppInstalled::class);
        $adminSessionKey = Auth::guard('admin')->getName();
        $customerSessionKey = Auth::guard('web')->getName();

        $this->withSession([
            $adminSessionKey => $admin->id,
            $customerSessionKey => $customer->id,
            'cart' => ['sample' => 1],
        ])->post(route('admin.logout'))->assertRedirect(route('admin.login'))
            ->assertSessionMissing($adminSessionKey)
            ->assertSessionHas($customerSessionKey, $customer->id)
            ->assertSessionHas('cart');
    }

    public function test_customer_logout_preserves_the_admin_login_and_clears_customer_checkout_data(): void
    {
        [$admin, $customer] = $this->accounts();
        $this->withoutMiddleware(EnsureAppInstalled::class);
        $adminSessionKey = Auth::guard('admin')->getName();
        $customerSessionKey = Auth::guard('web')->getName();

        $this->withSession([
            $adminSessionKey => $admin->id,
            $customerSessionKey => $customer->id,
            'cart' => ['sample' => 1],
            'last_completed_order_number' => 'ORD-123',
        ])->post(route('logout'))->assertRedirect(route('store.index'))
            ->assertSessionMissing($customerSessionKey)
            ->assertSessionHas($adminSessionKey, $admin->id)
            ->assertSessionMissing('cart')
            ->assertSessionMissing('last_completed_order_number');
    }

    private function accounts(): array
    {
        $email = 'same-address@example.test';

        return [
            Admin::create(['name' => 'Admin', 'email' => $email, 'password' => 'admin-password']),
            User::factory()->create(['email' => $email, 'password' => 'customer-password']),
        ];
    }
}
