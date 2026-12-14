<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ProgrammeTuitionFee extends Model
{
    public const MAX_NAIRA = 1000000;
    public const MIN_NAIRA_FOR_INSTALMENTS = 100;

    protected $casts = ['amount' => 'integer'];

    public static function amountFor(?string $programme): ?int
    {
        return self::where('programme', $programme)->value('amount');
    }

    /** The configured programmes and their tuition amounts in kobo. */
    public static function schedule(): Collection
    {
        $amounts = self::pluck('amount', 'programme');

        return collect(config('programmes'))->mapWithKeys(function ($programme) use ($amounts) {
            return [$programme => $amounts->get($programme)];
        });
    }
}
