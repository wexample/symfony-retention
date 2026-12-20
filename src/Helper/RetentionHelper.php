<?php

namespace Wexample\SymfonyRetention\Helper;

use DateInterval;

/**
 * A retention as it is written in configuration and read in a report.
 */
final class RetentionHelper
{
    /** What the settings say for what is kept for good. */
    public const string FOREVER = 'forever';

    /**
     * @param string $duration an ISO 8601 duration — `P30D`, `P13M` —, or `forever`
     *
     * @return DateInterval|null null: for good
     */
    public static function parse(string $duration): ?DateInterval
    {
        return self::FOREVER === $duration ? null : new DateInterval($duration);
    }

    /**
     * `30 days`, `1 year 1 month`, `forever`.
     */
    public static function describe(?DateInterval $retention): string
    {
        if (null === $retention) {
            return self::FOREVER;
        }

        $parts = [];

        foreach (['y' => 'year', 'm' => 'month', 'd' => 'day', 'h' => 'hour', 'i' => 'minute'] as $property => $unit) {
            if ($retention->{$property} > 0) {
                $parts[] = $retention->{$property}.' '.$unit.(1 === $retention->{$property} ? '' : 's');
            }
        }

        return [] === $parts ? 'no time' : implode(' ', $parts);
    }
}
