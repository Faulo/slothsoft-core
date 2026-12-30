<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Closure;
use Generator;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;

final class ChunkWriterFromChunkWriterDelegate implements ChunkWriterInterface {
    
    private readonly Closure $delegate;
    
    private ?ChunkWriterInterface $result = null;
    
    /**
     * @param callable(): ChunkWriterInterface $delegate
     */
    public function __construct(callable $delegate) {
        $this->delegate = $delegate(...);
    }
    
    /**
     * @return Generator<mixed, mixed>
     */
    public function toChunks(): Generator {
        return $this->getWriter()->toChunks();
    }
    
    private function getWriter(): ChunkWriterInterface {
        return $this->result ??= ($this->delegate)();
    }
}
