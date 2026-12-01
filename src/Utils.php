<?php

declare(strict_types=1);

namespace ConfigCat;

use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

/**
 * Contains helper utility operations.
 *
 * @internal
 */
final class Utils
{
    private function __construct() {}

    /**
     * Returns the string representation of a value.
     *
     * @param mixed $value the value
     *
     * @return string the result string
     */
    public static function getStringRepresentation(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        try {
            return (string) $value;
        } catch (Throwable) { // @phpstan-ignore-line
            try {
                return str_replace(["\r\n", "\r", "\n"], ' ', var_export($value, true));
            } catch (Throwable) {
                return '<inconvertible value>';
            }
        }
    }

    /**
     * Converts the numeric value to the canonical, cross-platform string representation specified for
     * automatic conversions in feature flag evaluation (namely, the format defined by JavaScript's
     * <c>Number.prototype.toString()</c>).
     *
     * @param float|int $number the value to convert
     *
     * @return string the result string
     */
    public static function numberToCanonicalString(float|int $number): string
    {
        $number = (float) $number;

        if (0.0 === $number) {
            return '0';
        }
        if (is_nan($number)) {
            return 'NaN';
        }
        if (is_infinite($number)) {
            return $number > 0 ? 'Infinity' : '-Infinity';
        }

        $abs = abs($number);

        if ('-1' === ini_get('serialize_precision') && ($s = json_encode($abs)) !== false) {
            // Fast path: with serialize_precision = -1, PHP already produces the shortest round-trip representation.
            $expPos = strpos($s, 'e');
            if (false === $expPos) {
                $mantissa = $s;
                $scale = 0;
            } else {
                $mantissa = substr($s, 0, $expPos);
                $scale = (int) substr($s, $expPos + 1);
            }
            $decPointPos = strpos($mantissa, '.');
            if (false === $decPointPos) {
                $digits = $mantissa;
                $scale += strlen($mantissa);
            } else {
                $digits = substr($mantissa, 0, $decPointPos).substr($mantissa, $decPointPos + 1);
                $scale += $decPointPos;
            }
            $trimmed = ltrim($digits, '0');
            $scale -= strlen($digits) - strlen($trimmed);
            $digits = rtrim($trimmed, '0');
        } else {
            // Fallback: searches for the shortest representation that round-trips.
            $s = '';
            for ($precision = 0; $precision <= 16; ++$precision) {
                $s = sprintf('%.'.$precision.'e', $abs);
                if ((float) $s === $abs) {
                    break;
                }
            }
            [$mantissa, $exponent] = explode('e', $s);
            $digits = rtrim(str_replace('.', '', $mantissa), '0');
            $scale = (int) $exponent + 1;
        }

        // Build the result using the thresholds from JS's `Number.prototype.toString()`.
        $sign = $number < 0 ? '-' : '';
        $numDigits = strlen($digits);
        if (-6 >= $scale || 21 < $scale) {
            $exp = $scale - 1;

            return $sign.$digits[0].(1 === $numDigits ? '' : '.'.substr($digits, 1))
                .'e'.($exp < 0 ? '-' : '+').abs($exp);
        }
        if ($numDigits <= $scale) {
            return $sign.$digits.str_repeat('0', $scale - $numDigits);
        }
        if (0 >= $scale) {
            return $sign.'0.'.str_repeat('0', -$scale).$digits;
        }

        return $sign.substr($digits, 0, $scale).'.'.substr($digits, $scale);
    }

    public static function numberFromString(string $str): false|float
    {
        $str = trim($str);

        switch ($str) {
            case 'Infinity':
            case '+Infinity':
                return INF;

            case '-Infinity':
                return -INF;

            case 'NaN':
                return NAN;

            default:
                return filter_var($str, FILTER_VALIDATE_FLOAT);
        }
    }

    /**
     * Returns the Unix timestamp in milliseconds.
     *
     * @return float milliseconds since epoch
     */
    public static function getUnixMilliseconds(): float
    {
        return floor(microtime(true) * 1000);
    }

    public static function dateTimeToUnixTimeSeconds(DateTimeInterface $dateTime): ?float
    {
        $timestamp = (float) $dateTime->format('U\.v');

        // Allow values only between 0001-01-01T00:00:00.000Z and 9999-12-31T23:59:59.999
        return $timestamp < -62135596800 || 253402300800 <= $timestamp ? null : $timestamp;
    }

    public static function dateTimeFromUnixTimeSeconds(float $timestamp): ?DateTimeInterface
    {
        // Allow values only between 0001-01-01T00:00:00.000Z and 9999-12-31T23:59:59.999
        if ($timestamp < -62135596800 || 253402300800 <= $timestamp) {
            return null;
        }

        $dateTime = DateTimeImmutable::createFromFormat('U\.v', sprintf('%1.3F', $timestamp));
        if (!$dateTime) {
            return null;
        }

        return $dateTime;
    }

    public static function formatDateTimeISO(DateTimeInterface $dateTime): string
    {
        $timeOffset = $dateTime->getOffset();

        return $dateTime->format($timeOffset ? 'Y-m-d\TH:i:s.vP' : 'Y-m-d\TH:i:s.v\Z');
    }

    public static function isStringList(mixed $value): bool
    {
        return is_array($value) && !self::array_some($value, function ($value, $key, $i) {
            return $key !== $i || !is_string($value);
        });
    }

    /**
     * @param list<string>           $items
     * @param ?callable(int): string $getOmittedItemsText
     */
    public static function formatStringList(array $items, int $maxCount = 0, ?callable $getOmittedItemsText = null, string $separator = ', '): string
    {
        $count = count($items);
        if (!$count) {
            return '';
        }

        $appendix = '';

        if ($maxCount > 0 && $count > $maxCount) {
            $items = array_slice($items, 0, $maxCount);
            if ($getOmittedItemsText) {
                $appendix = $getOmittedItemsText($count - $maxCount);
            }
        }

        return "'".join("'".$separator."'", $items)."'".$appendix;
    }

    /**
     * @param mixed[]                                         $array   the array to check
     * @param callable(mixed, int|string, int, mixed[]): bool $isMatch a function to execute for each element in the array; it should return a truthy value to indicate the element passes the test, and a falsy value otherwise
     *
     * @return bool `false` unless `$isMatch` returns a truthy value for an array element, in which case true is immediately returned
     */
    private static function array_some(array $array, callable $isMatch): bool
    {
        $i = 0;
        foreach ($array as $key => $value) {
            if ($isMatch($value, $key, $i, $array)) {
                return true;
            }
            ++$i;
        }

        return false;
    }
}
