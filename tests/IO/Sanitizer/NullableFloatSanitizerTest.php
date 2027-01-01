<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NullableFloatSanitizerTest
 *
 * @see NullableFloatSanitizer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NullableFloatSanitizerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullableFloatSanitizer::class), 'Failed to load class ' . NullableFloatSanitizer::class . '.');
    }
}