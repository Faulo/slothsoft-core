<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use Closure;
use Stringable;

final class StringSanitizer implements SanitizerInterface {
    
    private ?string $sanitizedDefault = null;
    
    /**
     * @param (Closure(string): string)|null $sanitize Optional transformation for inputs and the configured default.
     */
    public function __construct(
        private readonly string $default = '',
        private readonly ?Closure $sanitize = null
    ) {
    }
    
    public function apply(mixed $value): string {
        if ($value === null || is_array($value) || (is_object($value) && ! $value instanceof Stringable)) {
            return $this->getDefault();
        }
        
        $value = $this->sanitizeString((string) $value);
        return $value === ''
            ? $this->getDefault()
            : $value;
    }
    
    public function getDefault(): string {
        return $this->sanitizedDefault ??= $this->sanitizeString($this->default);
    }
    
    private function sanitizeString(string $value): string {
        return isset($this->sanitize)
            ? ($this->sanitize)($value)
            : $value;
    }
}
