<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\FileInfoFactory;

/**
 * StreamWriterFromFileWriterTest
 *
 * @see StreamWriterFromFileWriter
 */
final class StreamWriterFromFileWriterTest extends TestCase {
    
    public function testCreatesIndependentStreams(): void {
        $file = FileInfoFactory::createFromString('hello');
        try {
            $writer = new StreamWriterFromFileWriter($file);
            $this->assertSame('he', $writer->toStream()->read(2));
            $this->assertSame('hello', $writer->toStream()->getContents());
        } finally {
            unlink($file->getPathname());
        }
    }
}