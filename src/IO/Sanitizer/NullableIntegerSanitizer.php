<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class NullableIntegerSanitizer implements SanitizerInterface {
    
    private ?int $default;
    
    public function __construct(?int $default = null) {
        $this->default = $default;
    }
    
    /**
     * Converts a complete numeric value to an integer, truncating toward zero.
     *
     * @param mixed $value
     */
    public function apply($value): ?int {
        return NumericSanitizerInput::toInteger($value) ?? $this->getDefault();
    }
    
    public function getDefault(): ?int {
        return $this->default;
    }
}
