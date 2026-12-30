<?php
declare(strict_types = 1);

namespace Slothsoft\Core\XSLT;

use DomainException;
use DOMDocument;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * XsltFactoryTest
 *
 * @see XsltFactory
 */
final class XsltFactoryTest extends TestCase {
    
    public function testPreservesDocumentIdentityAndRejectsUnsupportedInputs(): void {
        $document = new DOMDocument();
        $this->assertSame($document, XsltFactory::createInput($document)->toDocument());
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('input class not supported: stdClass');
        XsltFactory::createInput(new stdClass());
    }
}