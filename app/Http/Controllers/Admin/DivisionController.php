<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DivisionRequest;
use App\Models\Division;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(): View
    {
        return view('admin.divisions.index', [
            'divisions' => Division::query()->withCount('employees')->orderBy('name')->get(),
        ]);
    }

    public function store(DivisionRequest $request): RedirectResponse
    {
        Division::query()->create($request->validated());

        return back()->with('success', 'Bidang berhasil ditambahkan.');
    }

    public function update(DivisionRequest $request, Division $division): RedirectResponse
    {
        $division->update($request->validated());

        return back()->with('success', 'Bidang berhasil diperbarui.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        $division->delete();

        return back()->with('success', 'Bidang berhasil dihapus.');
    }
}
