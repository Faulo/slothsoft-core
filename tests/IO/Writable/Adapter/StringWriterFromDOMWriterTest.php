<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Adapter;

use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\StringWriterFromStringDelegate;

/**
 * StringWriterFromDOMWriterTest
 *
 * @see StringWriterFromDOMWriter
 */
final class StringWriterFromDOMWriterTest extends TestCase {
    
    public function testSerializesTheDocument(): void {
        $source = new StringWriterFromStringDelegate(static fn(): string => '<root>one &amp; two</root>');
        $writer = new StringWriterFromDOMWriter(new DOMWriterFromStringWriter($source));
        $this->assertXmlStringEqualsXmlString('<root>one &amp; two</root>', $writer->toString());
    }
}