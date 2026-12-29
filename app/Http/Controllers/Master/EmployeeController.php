<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['user.roles', 'outlet', 'position'])
            ->when($request->outlet_id, fn ($q, $v) => $q->where('outlet_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('nik')
            ->get();

        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();
        $positions = Position::orderBy('name')->get();

        return view('master.employees.index', compact('employees', 'outlets', 'positions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:owner,manager,finance,employee'],
            'outlet_id' => ['required', 'exists:outlets,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'nik' => ['required', 'string', 'max:30', 'unique:employees,nik'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'join_date' => ['required', 'date'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'bank_holder' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->syncRoles([$data['role']]);

            Employee::create([
                'user_id' => $user->id,
                'outlet_id' => $data['outlet_id'],
                'position_id' => $data['position_id'],
                'nik' => $data['nik'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'join_date' => $data['join_date'],
                'status' => 'aktif',
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account' => $data['bank_account'] ?? null,
                'bank_holder' => $data['bank_holder'] ?? null,
            ]);
        });

        return back()->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email,'.$employee->user_id],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', 'in:owner,manager,finance,employee'],
            'outlet_id' => ['required', 'exists:outlets,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'nik' => ['required', 'string', 'max:30', 'unique:employees,nik,'.$employee->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'join_date' => ['required', 'date'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'bank_holder' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data, $employee) {
            $userUpdate = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];
            if (! empty($data['password'])) {
                $userUpdate['password'] = Hash::make($data['password']);
            }
            $employee->user->update($userUpdate);
            $employee->user->syncRoles([$data['role']]);

            $employee->update([
                'outlet_id' => $data['outlet_id'],
                'position_id' => $data['position_id'],
                'nik' => $data['nik'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'join_date' => $data['join_date'],
                'status' => $data['status'],
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account' => $data['bank_account'] ?? null,
                'bank_holder' => $data['bank_holder'] ?? null,
            ]);
        });

        return back()->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->update(['status' => 'nonaktif']);

        return back()->with('success', 'Status karyawan diubah menjadi nonaktif.');
    }
}
