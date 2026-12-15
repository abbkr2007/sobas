<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class AdminUserController extends Controller
{
    public function index()
    {
        $admins = AdminUser::whereIn('user_type', [AdminUser::FULL_ADMIN_TYPE, AdminUser::STAFF_ADMIN_TYPE])
            ->with('permissions')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id')
            ->paginate(25);

        return view('admin.users.index', compact('admins'));
    }

    public function create()
    {
        return view('admin.users.form', ['admin' => null, 'menus' => AdminUser::ADMIN_MENUS]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->accountRules() + $this->menuRules());

        $menus = $data['menus'] ?? [];
        try {
            DB::transaction(function () use ($data, $menus) {
                $admin = AdminUser::create([
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                    'user_type' => AdminUser::STAFF_ADMIN_TYPE,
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
        $admin = AdminUser::where('user_type', AdminUser::STAFF_ADMIN_TYPE)->findOrFail($id);
        $menus = AdminUser::ADMIN_MENUS;

        return view('admin.users.form', compact('admin', 'menus'));
    }

    public function update(Request $request, $id)
    {
        try {
            DB::transaction(function () use ($request, $id) {
                $admin = AdminUser::where('user_type', AdminUser::STAFF_ADMIN_TYPE)->lockForUpdate()->findOrFail($id);
                $data = $request->validate($this->accountRules($admin) + $this->menuRules());
                $emailChanged = isset($data['email']) && $data['email'] !== $admin->email;

                if ($emailChanged || isset($data['password'])) {
                    Password::broker('admins')->deleteToken($admin);
                    $admin->setRememberToken(null);
                }

                if ($emailChanged) {
                    $admin->email_verified_at = null;
                }
                if (isset($data['password'])) {
                    $admin->password = Hash::make($data['password']);
                }

                $admin->fill(Arr::only($data, ['first_name', 'last_name', 'email']))->save();
                $this->syncMenus($admin, $data['menus'] ?? []);
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput($request->only(['first_name', 'last_name', 'email', 'menus']))
                ->with('error', 'The database could not save the admin account. Please try again.');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin-users.index')->with('success', 'Admin account updated.');
    }

    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $admin = AdminUser::where('user_type', AdminUser::STAFF_ADMIN_TYPE)->lockForUpdate()->findOrFail($id);
                Password::broker('admins')->deleteToken($admin);
                $admin->delete();
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('admin-users.index')
                ->with('error', 'The database could not delete the admin account. Please try again.');
        }

        return redirect()->route('admin-users.index')->with('success', 'Admin account deleted.');
    }

    private function accountRules(?AdminUser $admin = null): array
    {
        $required = $admin ? ['sometimes', 'required'] : ['required'];
        $adminEmail = Rule::unique('admin_users', 'email');
        $applicantEmail = Rule::unique('users', 'email');

        if ($admin) {
            $adminEmail->ignore($admin);
            // A migrated staff account can still have an archived record in users.
            $applicantEmail->where(function ($query) use ($admin) {
                $query->where('id', '<>', $admin->id)
                    ->orWhere('user_type', '<>', AdminUser::STAFF_ADMIN_TYPE)
                    ->orWhereNull('user_type');
            });
        }

        $passwordRules = $admin ? ['nullable', 'required_with:password_confirmation'] : ['required'];

        return [
            'first_name' => [...$required, 'string', 'max:255'],
            'last_name' => [...$required, 'string', 'max:255'],
            'email' => ['bail', ...$required, 'string', 'email', 'max:255', $adminEmail, $applicantEmail],
            'password' => ['bail', ...$passwordRules, 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || strpos($value, "\0") !== false) {
                    $fail('Use a password up to 72 bytes with no null characters.');
                }
            }],
        ];
    }

    private function menuRules(): array
    {
        return [
            'menus' => ['nullable', 'array'],
            'menus.*' => ['string', 'distinct', Rule::in(array_keys(AdminUser::ADMIN_MENUS))],
        ];
    }

    private function syncMenus(AdminUser $admin, array $menus): void
    {
        $names = array_intersect(array_keys(AdminUser::ADMIN_MENUS), $menus);
        $rows = array_map(fn ($name) => ['name' => $name, 'guard_name' => 'web'], $names);
        Permission::query()->upsert($rows, ['name', 'guard_name'], ['name']);

        $permissions = Permission::where('guard_name', 'web')->whereIn('name', $names)->get();
        $admin->syncPermissions($permissions->all());
    }
}
