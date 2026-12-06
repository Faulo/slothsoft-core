<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use Closure;

final class StringSanitizer implements SanitizerInterface {
    
    private string $default;
    
    private ?string $sanitizedDefault = null;
    
    /** @var (Closure(string): string)|null */
    private ?Closure $sanitize;
    
    /**
     * @param string $default
     * @param (Closure(string): string)|null $sanitize Optional transformation for inputs and the configured default.
     */
    public function __construct(string $default = '', ?Closure $sanitize = null) {
        $this->default = $default;
        $this->sanitize = $sanitize;
    }
    
    /**
     * @param mixed $value
     * @return string
     */
    public function apply($value): string {
        if ($value === null || is_array($value) || (is_object($value) && ! method_exists($value, '__toString'))) {
            return $this->getDefault();
        }
        
        $value = $this->sanitizeString((string) $value);
        return $value === '' ? $this->getDefault() : $value;
    }
    
    /**
     * @return string
     */
    public function getDefault(): string {
        return $this->sanitizedDefault ??= $this->sanitizeString($this->default);
    }
    
    private function sanitizeString(string $value): string {
        return isset($this->sanitize) ? ($this->sanitize)($value) : $value;
    }
}
