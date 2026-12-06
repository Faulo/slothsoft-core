<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class IntegerSanitizer implements SanitizerInterface {
    
    private int $default;
    
    /**
     * @param int $default
     */
    public function __construct(int $default = 0) {
        $this->default = $default;
    }
    
    /**
     * Converts a complete numeric value to an integer, truncating toward zero.
     *
     * @param mixed $value
     * @return int
     */
    public function apply($value): int {
        return NumericSanitizerInput::toInteger($value) ?? $this->getDefault();
    }
    
    /**
     * @return int
     */
    public function getDefault(): int {
        return $this->default;
    }
}
