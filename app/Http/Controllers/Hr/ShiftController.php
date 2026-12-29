<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $shifts = Shift::with('outlet')->orderBy('outlet_id')->orderBy('start_time')->get();
        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();

        return view('hr.shifts.index', compact('shifts', 'outlets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        Shift::create($data);

        return back()->with('success', 'Shift berhasil ditambahkan.');
    }

    public function destroy(Shift $shift): RedirectResponse
    {
        $shift->delete();

        return back()->with('success', 'Shift berhasil dihapus.');
    }
}
