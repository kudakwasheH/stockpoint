<?php

namespace App\Http\Controllers;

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
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'currency' => ['required', Rule::in(config('pos.currencies'))],
        ]);
        $data['tax_inclusive'] = $request->boolean('tax_inclusive');

        $request->user()->shop->update($data);

        return back()->with('status', 'Settings saved.');
    }
}
