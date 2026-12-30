<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\StringWriterFromStringDelegate;

/**
 * ChunkWriterFromStringWriterTest
 *
 * @see ChunkWriterFromStringWriter
 */
final class ChunkWriterFromStringWriterTest extends TestCase {
    
    public function testYieldsTheEntireStringAsOneChunk(): void {
        $source = new StringWriterFromStringDelegate(static fn(): string => "a\0b");
        $writer = new ChunkWriterFromStringWriter($source);
        $this->assertSame(["a\0b"], iterator_to_array($writer->toChunks()));
    }
}