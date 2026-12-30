<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use Psr\Http\Message\StreamInterface;
use Slothsoft\Core\IO\Writable\StreamWriterInterface;

final class StreamWriterFromStreamDelegate implements StreamWriterInterface {
    
    private readonly Closure $delegate;
    
    private ?StreamInterface $result = null;
    
    /**
     * @param callable(): StreamInterface $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    public function toStream(): StreamInterface {
        return $this->result ??= ($this->delegate)();
    }
}
