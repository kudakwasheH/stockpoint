<?php

namespace App\Http\Controllers;

use App\Rules\InternationalPhone;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings', ['shop' => $request->user()->shop]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['phone' => PhoneNumber::normalize($request->input('phone'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', new InternationalPhone],
            'currency' => ['required', Rule::in(config('pos.currencies'))],
        ]);
        $data['tax_inclusive'] = $request->boolean('tax_inclusive');

        $request->user()->shop->update($data);

        return back()->with('status', 'Settings saved.');
    }
}
