<?php

namespace App\Support;

class Sizes
{
    /** @var list<string> */
    public const SUGGESTED = ['2', '4', '6', '8', '10', '12', '14'];

    public static function isNumeric(string $value): bool
    {
        return preg_match('/^[1-9]\d*$/', trim($value)) === 1;
    }

    /**
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function sort(array $values): array
    {
        $values = array_values(array_unique($values));
        usort($values, function (string $left, string $right): int {
            $leftRank = self::rank($left);
            $rightRank = self::rank($right);

            return $leftRank === $rightRank ? strnatcasecmp($left, $right) : $leftRank <=> $rightRank;
        });

        return $values;
    }

    public static function rank(?string $value): int
    {
        $value = trim((string) $value);

        return self::isNumeric($value) ? (int) $value : 100000;
    }

    /**
     * @param  list<string>  $existing
     * @return list<string>
     */
    public static function suggestions(array $existing = []): array
    {
        $numeric = array_values(array_filter($existing, fn (string $value) => self::isNumeric($value)));

        return self::sort(array_merge(self::SUGGESTED, $numeric));
    }
}
