<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Generator;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;

final class ChunkWriterFromStringWriter implements ChunkWriterInterface {
    
    public function __construct(private readonly StringWriterInterface $source) {
    }
    
    /**
     * @return Generator<int, string>
     */
    public function toChunks(): Generator {
        yield $this->source->toString();
    }
}

