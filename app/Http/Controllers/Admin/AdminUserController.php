<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class AdminUserController extends Controller
{
    public function index()
    {
        $admins = User::whereIn('user_type', ['admin', User::STAFF_ADMIN_TYPE])
            ->with('permissions')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id')
            ->paginate(25);

        return view('admin.users.index', compact('admins'));
    }

    public function create()
    {
        return view('admin.users.form', ['admin' => null, 'menus' => User::ADMIN_MENUS]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || strpos($value, "\0") !== false) {
                    $fail('Use a password up to 72 bytes with no null characters.');
                }
            }],
        ] + $this->menuRules());

        $menus = $data['menus'] ?? [];
        try {
            DB::transaction(function () use ($data, $menus) {
                $admin = User::create([
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'user_type' => User::STAFF_ADMIN_TYPE,
                ]);

                if ($menus) {
                    $this->syncMenus($admin, $menus);
                }
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput($request->only(['first_name', 'last_name', 'email', 'menus']))
                ->with('error', 'The database could not save the admin account. Please try again.');
        }

        if ($menus) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return redirect()->route('admin-users.index')->with('success', 'Admin account created.');
    }

    public function edit($id)
    {
        $admin = User::where('user_type', User::STAFF_ADMIN_TYPE)->findOrFail($id);
        $menus = User::ADMIN_MENUS;

        return view('admin.users.form', compact('admin', 'menus'));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate($this->menuRules());

        try {
            DB::transaction(function () use ($id, $data) {
                $admin = User::where('user_type', User::STAFF_ADMIN_TYPE)->lockForUpdate()->findOrFail($id);
                $this->syncMenus($admin, $data['menus'] ?? []);
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput($request->only('menus'))
                ->with('error', 'The database could not save the menu access. Please try again.');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin-users.index')->with('success', 'Menu access updated.');
    }

    private function menuRules(): array
    {
        return [
            'menus' => ['nullable', 'array'],
            'menus.*' => ['string', 'distinct', Rule::in(array_keys(User::ADMIN_MENUS))],
        ];
    }

    private function syncMenus(User $admin, array $menus): void
    {
        $names = array_intersect(array_keys(User::ADMIN_MENUS), $menus);
        $rows = array_map(fn ($name) => ['name' => $name, 'guard_name' => 'web'], $names);
        Permission::query()->upsert($rows, ['name', 'guard_name'], ['name']);

        $permissions = Permission::where('guard_name', 'web')->whereIn('name', $names)->get();
        $admin->syncPermissions($permissions->all());
    }
}
