<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Traits;

use PHPUnit\Framework\TestCase;

/**
 * DOMWriterElementFromDocumentTraitTest
 *
 * @see DOMWriterElementFromDocumentTrait
 */
final class DOMWriterElementFromDocumentTraitTest extends TestCase {
    
    public function testTraitExists(): void {
        $this->assertTrue(trait_exists(DOMWriterElementFromDocumentTrait::class), "Failed to load trait 'Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait'!");
    }
}