<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hands out sequential references such as ZMC-AP3-2026-0042 without duplicates.
 *
 * The old pattern ("read the highest reference, add one") let two applicants who
 * submitted at the same moment receive the same number, and the second insert
 * then failed on the unique index with a 500. Here the number is claimed by
 * incrementing a row in `reference_sequences` under a row lock, so each caller
 * gets a different number even if it saves its record later.
 *
 * The counter is never allowed to fall behind the data: on every call it is
 * raised to the highest number already present in the target table, and any
 * number that is somehow already taken is skipped.
 */
class ReferenceSequence
{
    /** In-process counters used when the reference_sequences table is absent. */
    private static array $fallbackCounters = [];

    public static function next(string $prefix, string $table = 'applications', string $column = 'reference', int $pad = 4): string
    {
        if (!Schema::hasTable('reference_sequences')) {
            // Migration not run yet: fall back to the highest reference in the
            // data, but remember what this process already handed out so two
            // submissions before either row is saved still get different numbers.
            $next = max(
                self::highestInUse($prefix, $table, $column),
                self::$fallbackCounters[$prefix] ?? 0
            ) + 1;
            self::$fallbackCounters[$prefix] = $next;

            return self::format($prefix, $next, $pad);
        }

        return DB::transaction(function () use ($prefix, $table, $column, $pad) {
            DB::table('reference_sequences')->insertOrIgnore([
                'prefix' => $prefix,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('reference_sequences')->where('prefix', $prefix)->lockForUpdate()->first();

            $next = max((int) ($row->last_number ?? 0), self::highestInUse($prefix, $table, $column)) + 1;
            while (DB::table($table)->where($column, self::format($prefix, $next, $pad))->exists()) {
                $next++;
            }

            DB::table('reference_sequences')->where('prefix', $prefix)->update([
                'last_number' => $next,
                'updated_at' => now(),
            ]);

            return self::format($prefix, $next, $pad);
        });
    }

    private static function format(string $prefix, int $number, int $pad): string
    {
        return $prefix . str_pad((string) $number, $pad, '0', STR_PAD_LEFT);
    }

    /**
     * Highest numeric suffix among existing references that start with $prefix.
     * Parsed in PHP so it sorts numerically (string sorting puts 0999 after 10000)
     * and works on any database driver.
     */
    private static function highestInUse(string $prefix, string $table, string $column): int
    {
        $max = 0;
        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/';

        DB::table($table)
            ->where($column, 'like', str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix) . '%')
            ->pluck($column)
            ->each(function ($ref) use ($pattern, &$max) {
                if (preg_match($pattern, (string) $ref, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            });

        return $max;
    }
}
