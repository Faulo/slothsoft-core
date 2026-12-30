<?php
declare(strict_types = 1);

namespace Slothsoft\Core\XSLT\Adapters;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SaxonProcessorAdapterTest
 *
 * @see SaxonProcessorAdapter
 */
final class SaxonProcessorAdapterTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SaxonProcessorAdapter::class), "Failed to load class 'Slothsoft\Core\XSLT\Adapters\SaxonProcessorAdapter'!");
    }
    
    #[Test]
    public function classImplementsAdapterInterface(): void {
        $this->assertContains(AdapterInterface::class, class_implements(SaxonProcessorAdapter::class));
    }
}
