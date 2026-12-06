<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class NullableFloatSanitizer implements SanitizerInterface {
    
    private ?float $default;
    
    public function __construct(?float $default = null) {
        $this->default = $default;
    }
    
    /**
     * Validates a complete floating-point value.
     *
     * @param mixed $value
     */
    public function apply($value): ?float {
        return NumericSanitizerInput::toFloat($value) ?? $this->getDefault();
    }
    
    public function getDefault(): ?float {
        return $this->default;
    }
}
