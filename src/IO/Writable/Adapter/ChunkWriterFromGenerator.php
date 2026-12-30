<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Generator;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;

final class ChunkWriterFromGenerator implements ChunkWriterInterface {
    
    public function __construct(private readonly Generator $generator) {
    }
    
    /**
     * @return Generator<mixed, mixed>
     */
    public function toChunks(): Generator {
        return $this->generator;
    }
}

