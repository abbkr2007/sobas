<?php

namespace App\Services;

use App\Models\AdminUser;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

class PortalPasswords
{
    public function brokerFor(string $email): PasswordBroker
    {
        $isAdmin = Schema::hasTable('admin_users') && AdminUser::where('email', $email)->exists();

        return Password::broker($isAdmin ? 'admins' : 'users');
    }
}
