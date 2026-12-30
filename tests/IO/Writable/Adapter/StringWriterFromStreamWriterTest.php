<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\StreamWriterFromStreamDelegate;

/**
 * StringWriterFromStreamWriterTest
 *
 * @see StringWriterFromStreamWriter
 */
final class StringWriterFromStreamWriterTest extends TestCase {
    
    public function testReturnsWholeStreamAfterPartialRead(): void {
        $stream = Utils::streamFor('hello');
        $stream->read(2);
        $source = new StreamWriterFromStreamDelegate(static fn() => $stream);
        $this->assertSame('hello', (new StringWriterFromStreamWriter($source))->toString());
    }
}