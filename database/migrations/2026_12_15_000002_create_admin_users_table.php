<?php

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function (Blueprint $table) {
                $table->id();
                $table->string('first_name')->nullable();
                $table->string('last_name')->nullable();
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('phone_number')->nullable();
                $table->string('password');
                $table->string('user_type');
                $table->string('login_name')->nullable()->unique();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admin_password_resets')) {
            Schema::create('admin_password_resets', function (Blueprint $table) {
                $table->string('email')->index();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        DB::transaction(function () {
            DB::table('users')->whereIn('user_type', AdminUser::ACCOUNT_TYPES)->chunkById(100, function ($admins) {
                $ids = $admins->pluck('id')->all();
                $imported = DB::table('admin_users')->whereIn('id', $ids)->pluck('email', 'id');
                $rows = [];
                foreach ($admins as $admin) {
                    if ($imported->has($admin->id)) {
                        if (strcasecmp($imported->get($admin->id), $admin->email) !== 0) {
                            throw new RuntimeException('An existing admin account conflicts with the imported account ID.');
                        }

                        continue;
                    }

                    $rows[] = [
                        'id' => $admin->id,
                        'first_name' => $admin->first_name,
                        'last_name' => $admin->last_name,
                        'email' => $admin->email,
                        'email_verified_at' => $admin->email_verified_at,
                        'phone_number' => $admin->phone_number,
                        'password' => $admin->password,
                        'user_type' => $admin->user_type,
                        'login_name' => filled($admin->mat_id) ? $admin->mat_id : null,
                        'created_at' => $admin->created_at,
                        'updated_at' => $admin->updated_at,
                    ];
                }

                if ($rows) {
                    DB::table('admin_users')->insert($rows);
                    $this->copyAssignments(array_column($rows, 'id'));
                }
            });
        });
    }

    public function down(): void
    {
        // Preserve account data and assignments for administrators created after the migration.
    }

    private function copyAssignments(array $ids): void
    {
        $oldType = (new User())->getMorphClass();
        $newType = (new AdminUser())->getMorphClass();
        $modelKey = config('permission.column_names.model_morph_key', 'model_id');

        foreach (['model_has_permissions', 'model_has_roles'] as $name) {
            $table = config('permission.table_names.' . $name);
            $rows = DB::table($table)->where('model_type', $oldType)->whereIn($modelKey, $ids)->get()
                ->map(fn ($row) => array_replace((array) $row, ['model_type' => $newType]))->all();

            if ($rows) {
                DB::table($table)->insertOrIgnore($rows);
            }
        }
    }
};
