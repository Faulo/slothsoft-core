<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use Slothsoft\Core\IO\Writable\StringWriterInterface;

final class StringWriterFromStringDelegate implements StringWriterInterface {
    
    private readonly Closure $delegate;
    
    private ?string $result = null;
    
    /**
     * @param callable(): string $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    public function toString(): string {
        return $this->result ??= ($this->delegate)();
    }
}
