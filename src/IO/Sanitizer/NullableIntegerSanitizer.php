<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class NullableIntegerSanitizer implements SanitizerInterface {
    
    public function __construct(private readonly ?int $default = null) {
    }
    
    /**
     * Converts a complete numeric value to an integer, truncating toward zero.
     */
    public function apply(mixed $value): ?int {
        return NumericSanitizerInput::toInteger($value) ?? $this->getDefault();
    }
    
    public function getDefault(): ?int {
        return $this->default;
    }
}
