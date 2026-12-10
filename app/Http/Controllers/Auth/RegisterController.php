<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterShopRequest;
use App\Services\ShopRegistrar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterShopRequest $request, ShopRegistrar $registrar): RedirectResponse
    {
        $owner = $registrar->register($request->validated());

        Auth::login($owner);
        $request->session()->regenerate();
        Cookie::queue('shop_code', $owner->shop->code, 60 * 24 * 365);

        return redirect()->route('welcome');
    }
}
