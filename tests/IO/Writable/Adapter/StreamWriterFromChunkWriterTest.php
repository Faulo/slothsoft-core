<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use BadMethodCallException;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\StringWriterFromStringDelegate;

/**
 * StreamWriterFromChunkWriterTest
 *
 * @see StreamWriterFromChunkWriter
 */
final class StreamWriterFromChunkWriterTest extends TestCase {
    
    public function testOnlyBufferedStreamsCanBeRewound(): void {
        $source = new ChunkWriterFromStringWriter(new StringWriterFromStringDelegate(static fn(): string => 'hello'));
        $buffered = (new StreamWriterFromChunkWriter($source))->toStream();
        $this->assertSame('he', $buffered->read(2));
        $buffered->rewind();
        $this->assertSame('hello', $buffered->getContents());
        
        $singlePass = (new StreamWriterFromChunkWriter($source, canLoadAllChunks: false))->toStream();
        $this->assertSame('hello', $singlePass->read(5));
        $this->expectException(BadMethodCallException::class);
        $singlePass->rewind();
    }
}