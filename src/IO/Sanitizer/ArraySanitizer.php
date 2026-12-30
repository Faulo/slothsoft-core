<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class ArraySanitizer implements SanitizerInterface {
    
    /** @var array<array-key, mixed>|null */
    private ?array $sanitizedDefault = null;
    
    /**
     * Missing declared fields are passed to their sanitizer as null, recursively.
     * Unknown fields are discarded when a field map is configured.
     *
     * @param array<mixed> $default
     * @param array<string, SanitizerInterface>|null $fields Sanitizers for declared fields. Null accepts the entire array.
     */
    public function __construct(
        private readonly array $default = [],
        private readonly ?array $fields = null
    ) {
    }
    
    /**
     * @return array<mixed>
     */
    public function apply(mixed $value): array {
        return is_array($value)
            ? $this->sanitizeFields($value)
            : $this->getDefault();
    }
    
    /**
     * @return array<mixed>
     */
    public function getDefault(): array {
        return $this->sanitizedDefault ??= $this->sanitizeFields($this->default);
    }
    
    /**
     * @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    private function sanitizeFields(array $values): array {
        if (! isset($this->fields)) {
            return $values;
        }
        
        $result = [];
        foreach ($this->fields as $name => $sanitizer) {
            $result[$name] = $sanitizer->apply($values[$name] ?? null);
        }
        return $result;
    }
}
