<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;

class AuthorizeAdminMenu
{
    public function handle(Request $request, Closure $next, ?string $menu = null)
    {
        $user = $request->user();
        abort_unless($user instanceof AdminUser
            && ($menu === null ? $user->isFullAdmin() : $user->canAccessAdminMenu($menu)), 403);

        return $next($request);
    }
}
