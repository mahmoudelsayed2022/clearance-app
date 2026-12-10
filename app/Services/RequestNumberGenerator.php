<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Hands out request numbers such as CLR-2026-00001.
 *
 * The counter row for the year is locked (SELECT ... FOR UPDATE) for the
 * rest of the caller's transaction, so two HR users saving at the same
 * moment can never receive the same number. Must be called inside a
 * database transaction.
 */
class RequestNumberGenerator
{
    public const PREFIX = 'CLR';

    public function next(?Carbon $date = null): string
    {
        $year = ($date ?? now())->year;

        // Create the year's row if this is its first request; ignore the race.
        DB::table('request_number_sequences')->insertOrIgnore([
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $current = DB::table('request_number_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->value('last_number');

        $next = ((int) $current) + 1;

        DB::table('request_number_sequences')
            ->where('year', $year)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        return sprintf('%s-%d-%05d', self::PREFIX, $year, $next);
    }
}
