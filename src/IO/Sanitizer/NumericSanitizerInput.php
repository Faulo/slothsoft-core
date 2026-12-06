<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

/** @internal */
final class NumericSanitizerInput {
    
    /**
     * Converts hexadecimal literals and leaves decimal strings for validation.
     *
     * @param mixed $value
     * @return int|float|string|null
     */
    private static function normalize($value) {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        if (is_bool($value) || (is_object($value) && method_exists($value, '__toString'))) {
            $value = (string) $value;
        }
        if (! is_string($value)) {
            return null;
        }
        
        $value = trim($value, " \t\n\r\v\f");
        if (preg_match('/\A([+-]?)0[xX]([0-9a-fA-F]+)\z/', $value, $matches)) {
            $number = hexdec($matches[2]);
            return $matches[1] === '-' ? -$number : $number;
        }
        return $value;
    }
    
    /** @param mixed $value */
    public static function toInteger($value): ?int {
        $value = self::normalize($value);
        if (is_string($value)) {
            if (! is_numeric($value)) {
                return null;
            }
            
            // PHP keeps numeric strings that represent native integers exact.
            $value = +$value;
        }
        if (is_int($value)) {
            return $value;
        }
        if (is_float($value)) {
            $value = $value < 0.0 ? ceil($value) : floor($value);
            if ($value >= PHP_INT_MIN && $value < -(float) PHP_INT_MIN) {
                return (int) $value;
            }
        }
        return null;
    }
    
    /** @param mixed $value */
    public static function toFloat($value): ?float {
        $value = self::normalize($value);
        if (is_float($value)) {
            return is_finite($value) ? $value : null;
        }
        if (is_int($value)) {
            return (float) $value;
        }
        if ($value === null) {
            return null;
        }
        
        $parsed = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($parsed !== false) {
            return $parsed;
        }
        // The validator rejects underflow even when the input is a valid number.
        if (is_numeric($value)) {
            $number = (float) $value;
            if ($number === 0.0) {
                return $number;
            }
        }
        return null;
    }
}
