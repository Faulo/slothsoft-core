<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use PHPUnit\Framework\TestCase;

/**
 * DOMWriterFromDocumentDelegateTest
 *
 * @see DOMWriterFromDocumentDelegate
 */
final class DOMWriterFromDocumentDelegateTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DOMWriterFromDocumentDelegate::class), "Failed to load class 'Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate'!");
    }
}