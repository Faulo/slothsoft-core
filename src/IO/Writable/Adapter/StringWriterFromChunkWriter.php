<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;

final class StringWriterFromChunkWriter implements StringWriterInterface {
    
    public function __construct(private readonly ChunkWriterInterface $source) {
    }
    
    public function toString(): string {
        $result = '';
        /** @noinspection PhpLoopCanBeReplacedWithImplodeInspection */
        foreach ($this->source->toChunks() as $data) {
            $result .= $data;
        }
        
        return $result;
    }
}

