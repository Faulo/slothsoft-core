<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * ChunkWriterFromProcessTest
 *
 * @see ChunkWriterFromProcess
 */
final class ChunkWriterFromProcessTest extends TestCase {
    
    public function testYieldsProcessOutput(): void {
        $process = new Process([PHP_BINARY, '-r', 'echo "hello";']);
        $writer = new ChunkWriterFromProcess($process);
        $this->assertSame('hello', implode('', iterator_to_array($writer->toChunks(), false)));
    }
}