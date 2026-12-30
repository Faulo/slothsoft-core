<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use Slothsoft\Core\IO\Writable\StreamWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;

final class StringWriterFromStreamWriter implements StringWriterInterface {
    
    public function __construct(private readonly StreamWriterInterface $source) {
    }
    
    public function toString(): string {
        return (string) $this->source->toStream();
    }
}

