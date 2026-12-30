<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\StringWriterFromStringDelegate;

/**
 * ChunkWriterFromStreamWriterTest
 *
 * @see ChunkWriterFromStreamWriter
 */
final class ChunkWriterFromStreamWriterTest extends TestCase {
    
    public function testReadsTheLastPartialChunk(): void {
        $source = new StringWriterFromStringDelegate(static fn(): string => 'abcde');
        $writer = new ChunkWriterFromStreamWriter(new StreamWriterFromStringWriter($source), chunkSize: 2);
        $this->assertSame(['ab', 'cd', 'e'], iterator_to_array($writer->toChunks()));
    }
}