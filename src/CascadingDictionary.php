<?php
declare(strict_types = 1);

namespace Slothsoft\Core;

use ArrayAccess;
use ArrayIterator;
use Closure;
use IteratorAggregate;
use Traversable;

/**
 * @implements ArrayAccess<string, mixed>
 * @implements IteratorAggregate<int|string, mixed>
 */
final class CascadingDictionary implements ArrayAccess, IteratorAggregate {
    
    /** @var array<mixed> */
    private array $values = [];
    
    /** @var Closure(string, string): int */
    private readonly Closure $comparer;
    
    public function __construct() {
        $this->comparer = static fn(string $a, string $b): int => strlen($b) <=> strlen($a);
    }
    
    public function offsetExists(mixed $offset): bool {
        foreach (array_keys($this->values) as $key) {
            if (str_starts_with($offset, (string) $key)) {
                return true;
            }
        }
        return false;
    }
    
    public function &offsetGet(mixed $offset): mixed {
        foreach (array_keys($this->values) as $key) {
            if (str_starts_with($offset, (string) $key)) {
                return $this->values[$key];
            }
        }
        return $this->values[$offset];
    }
    
    public function offsetSet(mixed $offset, mixed $value): void {
        if (! is_string($offset)) {
            trigger_error('CascadingDictionary requires keys to be strings!', E_USER_WARNING);
            return;
        }
        $this->values[$offset] = $value;
        
        uksort($this->values, $this->comparer);
    }
    
    public function offsetUnset(mixed $offset): void {
        unset($this->values[$offset]);
    }
    
    /**
     * @return Traversable<int|string, mixed>
     */
    public function getIterator(): Traversable {
        return new ArrayIterator($this->values);
    }
}
