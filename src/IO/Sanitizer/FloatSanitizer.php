<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class FloatSanitizer implements SanitizerInterface {
    
    public function __construct(private readonly float $default = 0.0) {
    }
    
    /**
     * Validates a complete floating-point value.
     */
    public function apply(mixed $value): float {
        return NumericSanitizerInput::toFloat($value) ?? $this->getDefault();
    }
    
    public function getDefault(): float {
        return $this->default;
    }
}
