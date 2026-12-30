<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Generator;
use Slothsoft\Core\IO\Memory;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\StreamWriterInterface;

final class ChunkWriterFromStreamWriter implements ChunkWriterInterface {
    
    public function __construct(
        private readonly StreamWriterInterface $source,
        private readonly int $chunkSize = Memory::ONE_KILOBYTE
    ) {
    }
    
    /**
     * @return Generator<int, string>
     */
    public function toChunks(): Generator {
        $handle = $this->source->toStream();
        while (! $handle->eof()) {
            yield $handle->read($this->chunkSize);
        }
        $handle->close();
    }
}

