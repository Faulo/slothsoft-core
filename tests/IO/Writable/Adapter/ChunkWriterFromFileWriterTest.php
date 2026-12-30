<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\FileInfoFactory;

/**
 * ChunkWriterFromFileWriterTest
 *
 * @see ChunkWriterFromFileWriter
 */
final class ChunkWriterFromFileWriterTest extends TestCase {
    
    public function testReadsTheLastPartialChunk(): void {
        $file = FileInfoFactory::createFromString('abcde');
        try {
            $writer = new ChunkWriterFromFileWriter($file, chunkSize: 2);
            $this->assertSame(['ab', 'cd', 'e'], iterator_to_array($writer->toChunks()));
        } finally {
            unlink($file->getPathname());
        }
    }
}