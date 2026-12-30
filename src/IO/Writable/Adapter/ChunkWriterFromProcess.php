<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Generator;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Symfony\Component\Process\Process;

final class ChunkWriterFromProcess implements ChunkWriterInterface {
    
    public function __construct(private readonly Process $process) {
    }
    
    /**
     * @return Generator<int, string>
     */
    public function toChunks(): Generator {
        $this->process->start();
        foreach ($this->process as $data) {
            yield $data;
        }
    }
}

