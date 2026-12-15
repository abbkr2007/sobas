<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserTableSeeder extends Seeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        $admins = [
            [
                'first_name' => 'System',
                'last_name' => 'Admin',
                'email' => 'admin@example.com',
                'password' => bcrypt('password'),
                'phone_number' => '+12398190255',
                'email_verified_at' => now(),
                'user_type' => AdminUser::FULL_ADMIN_TYPE,
                'login_name' => 'MAT2500001',
            ],
            [
                'first_name' => 'Demo',
                'last_name' => 'Admin',
                'email' => 'demo@example.com',
                'password' => bcrypt('password'),
                'phone_number' => '+12398190255',
                'email_verified_at' => now(),
                'user_type' => AdminUser::DEMO_ADMIN_TYPE,
                'login_name' => 'MAT2500002',
            ],
        ];

        foreach ($admins as $data) {
            AdminUser::create($data)->assignRole($data['user_type']);
        }

        User::create([
            'first_name' => 'John',
            'last_name' => 'User',
            'email' => 'user@example.com',
            'password' => bcrypt('password'),
            'plain_password' => 'password',
            'phone_number' => '+12398190255',
            'email_verified_at' => now(),
            'user_type' => 'user',
            'mat_id' => 'MAT2500003',
        ])->assignRole('user');
    }
}
