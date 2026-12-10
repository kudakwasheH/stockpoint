<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        return view('branches.index', ['branches' => Branch::query()->orderBy('name')->paginate(25)]);
    }

    public function store(Request $request): RedirectResponse
    {
        Branch::create($request->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('branches', 'name')],
            'address' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('status', 'Branch added.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', TenantRule::unique('branches', 'name')->ignore($branch)],
            'address' => ['nullable', 'string', 'max:255'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        if (! $data['is_active'] && ! Branch::query()->where('is_active', true)->whereKeyNot($branch->id)->exists()) {
            return back()->withErrors(['is_active' => 'At least one branch must stay active.']);
        }

        $branch->update($data);

        return back()->with('status', 'Branch updated.');
    }
}
