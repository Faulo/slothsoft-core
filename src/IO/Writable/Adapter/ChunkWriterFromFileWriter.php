<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Generator;
use Slothsoft\Core\IO\Memory;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\StreamWrapper\StreamWrapperInterface;

final class ChunkWriterFromFileWriter implements ChunkWriterInterface {
    
    public function __construct(
        private readonly FileWriterInterface $source,
        private readonly int $chunkSize = Memory::ONE_KILOBYTE
    ) {
    }
    
    /**
     * @return Generator<int, string|false>
     */
    public function toChunks(): Generator {
        $handle = $this->source->toFile()->openFile(StreamWrapperInterface::MODE_OPEN_READONLY);
        while (! $handle->eof()) {
            yield $handle->fread($this->chunkSize);
        }
        unset($handle);
    }
}

