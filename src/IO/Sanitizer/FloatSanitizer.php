<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class FloatSanitizer implements SanitizerInterface {
    
    private float $default;
    
    public function __construct(float $default = 0.0) {
        $this->default = $default;
    }
    
    /**
     * Validates a complete floating-point value.
     *
     * @param mixed $value
     */
    public function apply($value): float {
        return NumericSanitizerInput::toFloat($value) ?? $this->getDefault();
    }
    
    public function getDefault(): float {
        return $this->default;
    }
}
