<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use Generator;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;

final class ChunkWriterFromChunksDelegate implements ChunkWriterInterface {
    
    private readonly Closure $delegate;
    
    private ?Generator $result = null;
    
    /**
     * @param callable(): Generator<mixed, mixed> $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    /**
     * @return Generator<mixed, mixed>
     */
    public function toChunks(): Generator {
        if ($this->result === null or ! $this->result->valid()) {
            $this->result = ($this->delegate)();
        }
        return $this->result;
    }
}

