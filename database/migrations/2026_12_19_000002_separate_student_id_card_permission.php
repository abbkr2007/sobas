<?php

use App\Models\AdminUser;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $permission = Permission::findOrCreate('admin.student-id-cards', 'web');
            $previousId = Permission::where('name', 'admin.confirmations')->where('guard_name', 'web')->value('id');
            if ($previousId === null) {
                return;
            }

            $table = config('permission.table_names.model_has_permissions');
            $modelKey = config('permission.column_names.model_morph_key', 'model_id');
            $permissionKey = config('permission.column_names.permission_pivot_key') ?: 'permission_id';
            $modelType = (new AdminUser())->getMorphClass();
            $ids = DB::table($table)
                ->join('admin_users', 'admin_users.id', '=', $table . '.' . $modelKey)
                ->where($table . '.model_type', $modelType)
                ->where($table . '.' . $permissionKey, $previousId)
                ->where('admin_users.user_type', AdminUser::STAFF_ADMIN_TYPE)
                ->pluck('admin_users.id');

            $rows = $ids->map(function ($id) use ($permission, $permissionKey, $modelKey, $modelType) {
                return [$permissionKey => $permission->id, $modelKey => $id, 'model_type' => $modelType];
            })->all();
            if ($rows) {
                DB::table($table)->insertOrIgnore($rows);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Preserve menu assignments made after this migration.
    }
};
