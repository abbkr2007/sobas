<?php

namespace App\Auth;

use App\Models\AdminUser;
use Illuminate\Auth\EloquentUserProvider;

class ApplicantUserProvider extends EloquentUserProvider
{
    protected function newModelQuery($model = null)
    {
        $query = parent::newModelQuery($model);
        $column = $query->getModel()->qualifyColumn('user_type');

        return $query->where(function ($query) use ($column) {
            $query->whereNull($column)->orWhereNotIn($column, AdminUser::ACCOUNT_TYPES);
        });
    }
}
