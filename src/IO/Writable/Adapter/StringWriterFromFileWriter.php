<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;

final class StringWriterFromFileWriter implements StringWriterInterface {
    
    public function __construct(private readonly FileWriterInterface $source) {
    }
    
    /**
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public function toString(): string {
        return FileInfo::readContents($this->source->toFile());
    }
}

