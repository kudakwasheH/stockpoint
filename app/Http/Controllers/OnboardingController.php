<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RegisterSession;
use App\Models\Sale;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('onboarding', [
            'shop' => $request->user()->shop,
            'staffCount' => User::query()->whereKeyNot($request->user()->id)->count(),
            'productCount' => Product::query()->count(),
            'stockedCount' => StockLevel::query()->where('quantity', '>', 0)->distinct()->count('product_id'),
            'tillCount' => RegisterSession::query()->count(),
            'saleCount' => Sale::query()->count(),
        ]);
    }
}
