<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\StringWriterInterface;

/**
 * StreamWriterFromStringWriterTest
 *
 * @see StreamWriterFromStringWriter
 */
final class StreamWriterFromStringWriterTest extends TestCase {
    
    public function testReadsStringOnceAcrossPartialReads(): void {
        $source = $this->createMock(StringWriterInterface::class);
        $source->expects($this->once())->method('toString')->willReturn('hello');
        $writer = new StreamWriterFromStringWriter($source);
        $stream = $writer->toStream();
        $this->assertSame('he', $stream->read(2));
        $this->assertSame('llo', $stream->getContents());
    }
}