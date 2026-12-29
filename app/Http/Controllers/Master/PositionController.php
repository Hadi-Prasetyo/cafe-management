<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(): View
    {
        $positions = Position::withCount('employees')->orderBy('name')->get();

        return view('master.positions.index', compact('positions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:positions,name'],
            'code' => ['required', 'string', 'max:20', 'unique:positions,code'],
            'description' => ['nullable', 'string'],
        ]);

        Position::create($data);

        return back()->with('success', 'Jabatan berhasil ditambahkan.');
    }

    public function update(Request $request, Position $position): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:positions,name,'.$position->id],
            'code' => ['required', 'string', 'max:20', 'unique:positions,code,'.$position->id],
            'description' => ['nullable', 'string'],
        ]);

        $position->update($data);

        return back()->with('success', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Position $position): RedirectResponse
    {
        if ($position->employees()->exists()) {
            return back()->with('error', 'Jabatan masih digunakan oleh karyawan.');
        }

        $position->delete();

        return back()->with('success', 'Jabatan berhasil dihapus.');
    }
}
