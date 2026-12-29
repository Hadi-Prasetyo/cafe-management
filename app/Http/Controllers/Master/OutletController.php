<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutletController extends Controller
{
    public function index(): View
    {
        $outlets = Outlet::withCount('employees')->orderBy('name')->get();

        return view('master.outlets.index', compact('outlets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', 'unique:outlets,code'],
            'address' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'timezone' => ['required', 'string', 'max:50'],
            'strict_geofence' => ['nullable', 'boolean'],
        ]);

        $data['strict_geofence'] = $request->boolean('strict_geofence');
        Outlet::create($data);

        return back()->with('success', 'Outlet berhasil ditambahkan.');
    }

    public function update(Request $request, Outlet $outlet): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', 'unique:outlets,code,'.$outlet->id],
            'address' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'timezone' => ['required', 'string', 'max:50'],
            'strict_geofence' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['strict_geofence'] = $request->boolean('strict_geofence');
        $data['is_active'] = $request->boolean('is_active', true);
        $outlet->update($data);

        return back()->with('success', 'Data outlet berhasil diperbarui.');
    }

    public function destroy(Outlet $outlet): RedirectResponse
    {
        if ($outlet->employees()->exists()) {
            return back()->with('error', 'Outlet masih memiliki karyawan aktif dan tidak bisa dihapus.');
        }

        $outlet->delete();

        return back()->with('success', 'Outlet berhasil dihapus.');
    }
}
