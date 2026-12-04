<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CustomerAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login()
    {
        return view('store.login');
    }

    public function register()
    {
        return view('store.register');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->forget([
            CustomerAuthService::INTENDED_URL,
            'cart',
            'checkout_token',
            'checkout_cart_signature',
            'guest_checkout',
            'auth_checkout',
            'guest_coupon',
            'auth_coupon',
            'last_completed_order_number',
            'live_chat_token',
        ]);
        $request->session()->regenerate(true);

        return redirect()->route('store.index');
    }
}
