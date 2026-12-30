<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\StringWriterFromStringDelegate;

/**
 * FileWriterFromStringWriterTest
 *
 * @see FileWriterFromStringWriter
 */
final class FileWriterFromStringWriterTest extends TestCase {
    
    public function testWritesBinaryContents(): void {
        $source = new StringWriterFromStringDelegate(static fn(): string => "a\0b");
        $file = (new FileWriterFromStringWriter($source))->toFile();
        try {
            $this->assertSame("a\0b", file_get_contents($file->getPathname()));
        } finally {
            unlink($file->getPathname());
        }
    }
}